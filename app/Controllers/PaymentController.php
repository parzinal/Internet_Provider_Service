<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Services\BillingService;
use App\Services\CryptoService;
use App\Services\PaymentService;
use App\Services\PlanService;

final class PaymentController extends Controller
{
    private PaymentService $payments;
    private BillingService $billing;
    private PlanService $plans;

    public function __construct()
    {
        $this->payments = new PaymentService();
        $this->billing = new BillingService();
        $this->plans = new PlanService();
    }

    public function index(Request $request)
    {
        try {
            $this->billing->generateForMonth(date('Y-m'), $this->actorUserId());
        } catch (\Throwable) {
            // Keep Payments page available even if auto-billing sync fails.
        }

        $recordTab = trim((string) $request->query('record_tab', 'unpaid'));
        if (!in_array($recordTab, ['unpaid', 'partial', 'paid', 'reactivation', 'termination'], true)) {
            $recordTab = 'unpaid';
        }

        $filters = [
            'date_from' => trim((string) $request->query('date_from', '')),
            'date_to' => trim((string) $request->query('date_to', '')),
            'record_tab' => $recordTab,
        ];

        $openPaymentModal = trim((string) $request->query('open_payment_modal', ''));
        if (!in_array($openPaymentModal, ['unpaid', 'reactivation'], true)) {
            $openPaymentModal = '';
        }

        $prefillSubscriberId = max(0, (int) $request->query('subscriber_id', 0));

        return $this->view('payments.index', [
            'rows' => $this->payments->listOutstandingBalances($filters),
            'open_bills' => $this->payments->listOpenBillsForPosting(),
            'filters' => $filters,
            'payment_modal' => [
                'open_mode' => $openPaymentModal,
                'subscriber_id' => $prefillSubscriberId,
            ],
            'reactivation_plans' => $this->plans->listActive(),
            'success' => Session::pullFlash('success'),
            'error' => Session::pullFlash('error'),
        ]);
    }

    public function store(Request $request)
    {
        $paymentMode = trim((string) $request->input('payment_mode', 'unpaid'));

        if ($paymentMode === 'reactivation') {
            $input = [
                'subscriber_id' => (string) $request->input('reactivation_subscriber_id', ''),
                'amount_paid' => (string) $request->input('reactivation_amount_paid', ''),
                'or_number' => trim((string) $request->input('reactivation_or_number', '')),
                'notes' => trim((string) $request->input('reactivation_notes', '')),
                'new_plan_name' => trim((string) $request->input('reactivation_new_plan_name', '')),
            ];

            $validation = Validator::validate($input, [
                'subscriber_id' => 'required|numeric',
                'amount_paid' => 'required|numeric',
                'or_number' => 'required|max:40',
                'new_plan_name' => 'max:80',
            ]);

            if (!$validation['valid']) {
                Session::flash('error', 'Reactivation validation failed.');
                return $this->redirect('/payments?record_tab=reactivation');
            }

            try {
                $result = $this->payments->postReactivationPayment($input, $this->actorUserId());
                $appliedPlan = trim((string) ($result['applied_plan_name'] ?? ''));
                $dueDay = (int) ($result['due_day_override'] ?? 0);
                $reactivatedOn = trim((string) ($result['reactivated_on'] ?? ''));
                $planMessage = $appliedPlan !== '' ? ' Plan updated to ' . $appliedPlan . '.' : '';
                $dueMessage = $dueDay > 0
                    ? ' New due day is day ' . $dueDay . ($reactivatedOn !== '' ? ' (reactivated on ' . $reactivatedOn . ').' : '.')
                    : '';
                Session::flash(
                    'success',
                    'Reactivation posted. Required total ' . money((float) ($result['required_total'] ?? 0))
                    . ' (including additional fee ' . money((float) ($result['reactivation_fee'] ?? 0)) . ').'
                    . ' Subscriber status is now active.'
                    . $planMessage
                    . $dueMessage
                );
            } catch (\Throwable $exception) {
                Session::flash('error', 'Reactivation posting failed: ' . $exception->getMessage());
            }

            return $this->redirect('/payments?record_tab=reactivation');
        }

        $input = [
            'bill_id' => (string) $request->input('bill_id', ''),
            'amount_paid' => (string) $request->input('amount_paid', ''),
            'or_number' => trim((string) $request->input('or_number', '')),
            'notes' => trim((string) $request->input('notes', '')),
        ];

        $validation = Validator::validate($input, [
            'bill_id' => 'required|numeric',
            'amount_paid' => 'required|numeric',
            'or_number' => 'required|max:40',
        ]);

        if (!$validation['valid']) {
            Session::flash('error', 'Payment validation failed.');
            return $this->redirect('/payments');
        }

        try {
            $paymentId = $this->payments->postPayment($input, $this->actorUserId());
            Session::flash('success', 'Payment posted. ID: ' . $paymentId);
        } catch (\Throwable $exception) {
            Session::flash('error', 'Payment posting failed: ' . $exception->getMessage());
        }

        return $this->redirect('/payments');
    }

    public function soa(Request $request)
    {
        $filters = $this->resolveSoaFilters($request);

        $sql = <<<SQL
            SELECT
                p.id,
                p.subscriber_id,
                p.paid_at,
                p.or_number,
                p.amount_paid,
                s.account_number,
                s.plan_name,
                CONCAT(s.last_name, ', ', s.first_name) AS subscriber_name
            FROM payments p
            INNER JOIN subscribers s ON s.id = p.subscriber_id
            WHERE p.status = 'posted'
              AND DATE(p.paid_at) BETWEEN :date_from AND :date_to
            ORDER BY p.paid_at ASC
        SQL;

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute([
            'date_from' => $filters['date_from'],
            'date_to' => $filters['date_to'],
        ]);

        $rows = $stmt->fetchAll();
        $rows = is_array($rows) ? $rows : [];

        $groupedRows = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $subscriberId = (int) ($row['subscriber_id'] ?? 0);
            $subscriberName = trim((string) ($row['subscriber_name'] ?? ''));
            $subscriberKey = $subscriberId > 0
                ? 'id:' . $subscriberId
                : 'name:' . strtolower($subscriberName);

            $paidAtValue = (string) ($row['paid_at'] ?? '');
            $paidAtTimestamp = strtotime($paidAtValue);
            $paidAtTimestamp = $paidAtTimestamp === false ? 0 : (int) $paidAtTimestamp;

            if (!isset($groupedRows[$subscriberKey])) {
                $groupedRows[$subscriberKey] = [
                    'id' => (int) ($row['id'] ?? 0),
                    'subscriber_id' => $subscriberId,
                    'paid_at' => $paidAtValue,
                    'or_number' => (string) ($row['or_number'] ?? ''),
                    'amount_paid' => 0.0,
                    'account_number' => (string) ($row['account_number'] ?? ''),
                    'plan_name' => (string) ($row['plan_name'] ?? ''),
                    'subscriber_name' => (string) ($row['subscriber_name'] ?? '-'),
                    '_paid_at_ts' => $paidAtTimestamp,
                    '_payment_count' => 0,
                ];
            }

            $groupedRows[$subscriberKey]['amount_paid'] += (float) ($row['amount_paid'] ?? 0);
            $groupedRows[$subscriberKey]['_payment_count'] = (int) $groupedRows[$subscriberKey]['_payment_count'] + 1;

            if ($paidAtTimestamp >= (int) ($groupedRows[$subscriberKey]['_paid_at_ts'] ?? 0)) {
                $groupedRows[$subscriberKey]['paid_at'] = $paidAtValue;
                $groupedRows[$subscriberKey]['or_number'] = (string) ($row['or_number'] ?? '');
                $groupedRows[$subscriberKey]['plan_name'] = (string) ($row['plan_name'] ?? '');
                $groupedRows[$subscriberKey]['_paid_at_ts'] = $paidAtTimestamp;
            }
        }

        $rows = [];
        foreach ($groupedRows as $groupedRow) {
            if (!is_array($groupedRow)) {
                continue;
            }

            if ((int) ($groupedRow['_payment_count'] ?? 0) > 1) {
                $groupedRow['or_number'] = 'Multiple';
            }

            unset($groupedRow['_paid_at_ts'], $groupedRow['_payment_count']);
            $rows[] = $groupedRow;
        }

        $total = 0.0;
        foreach ($rows as $row) {
            $total += (float) $row['amount_paid'];
        }

        return $this->view('payments.soa', [
            'rows' => $rows,
            'total' => $total,
            'filters' => $filters,
            'generated_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function soaSubscriberSummary(Request $request)
    {
        $subscriberId = (int) $request->query('subscriber_id', 0);
        $billId = (int) $request->query('bill_id', 0);
        $periodType = strtolower(trim((string) $request->query('period_type', 'monthly')));
        if (!in_array($periodType, ['monthly', 'yearly'], true)) {
            $periodType = 'monthly';
        }

        $year = trim((string) $request->query('year', ''));
        if (!preg_match('/^\d{4}$/', $year)) {
            $year = '';
        }

        if ($subscriberId <= 0) {
            return Response::json([
                'success' => false,
                'message' => 'Invalid subscriber request.',
            ], 400);
        }

        $filters = $this->resolveSoaFilters($request);

        $subscriberStmt = Database::connection()->prepare(
            'SELECT id, account_number, contact_number_enc, address_enc, CONCAT(last_name, ", ", first_name) AS subscriber_name FROM subscribers WHERE id = :subscriber_id LIMIT 1'
        );
        $subscriberStmt->execute(['subscriber_id' => $subscriberId]);
        $subscriber = $subscriberStmt->fetch();

        if (!is_array($subscriber)) {
            return Response::json([
                'success' => false,
                'message' => 'Subscriber not found.',
            ], 404);
        }

        $contactNumber = '';
        $address = '';

        try {
            $crypto = new CryptoService();
            $contactNumber = (string) ($crypto->decrypt((string) ($subscriber['contact_number_enc'] ?? '')) ?? '');
            $address = (string) ($crypto->decrypt((string) ($subscriber['address_enc'] ?? '')) ?? '');
        } catch (\Throwable) {
            $contactNumber = '';
            $address = '';
        }

        if ($billId > 0) {
            $billSummaryStmt = Database::connection()->prepare(
                'SELECT billing_month, due_date, COALESCE(total_amount + penalty_amount, 0) AS billed_amount FROM bills WHERE subscriber_id = :subscriber_id AND id = :bill_id LIMIT 1'
            );
            $billSummaryStmt->execute([
                'subscriber_id' => $subscriberId,
                'bill_id' => $billId,
            ]);
        } else {
            $billSummaryStmt = Database::connection()->prepare(
                'SELECT billing_month, MIN(due_date) AS due_date, COALESCE(SUM(total_amount + penalty_amount), 0) AS billed_amount FROM bills WHERE subscriber_id = :subscriber_id AND billing_month BETWEEN :month_from AND :month_to GROUP BY billing_month ORDER BY billing_month DESC'
            );
            $billSummaryStmt->execute([
                'subscriber_id' => $subscriberId,
                'month_from' => $filters['month_from'],
                'month_to' => $filters['month_to'],
            ]);
        }
        $billSummaryRows = $billSummaryStmt->fetchAll();
        $billSummaryRows = is_array($billSummaryRows) ? $billSummaryRows : [];

        if ($billId > 0 && $billSummaryRows === []) {
            return Response::json([
                'success' => false,
                'message' => 'Paid bill not found for this subscriber.',
            ], 404);
        }

        if ($billId > 0) {
            $paymentSummaryStmt = Database::connection()->prepare(
                'SELECT b.billing_month, COALESCE(SUM(p.amount_paid), 0) AS paid_amount FROM payments p INNER JOIN bills b ON b.id = p.bill_id WHERE b.subscriber_id = :subscriber_id AND p.bill_id = :bill_id AND p.status = :payment_status GROUP BY b.billing_month'
            );
            $paymentSummaryStmt->execute([
                'subscriber_id' => $subscriberId,
                'bill_id' => $billId,
                'payment_status' => 'posted',
            ]);
        } else {
            $paymentSummaryStmt = Database::connection()->prepare(
                'SELECT b.billing_month, COALESCE(SUM(p.amount_paid), 0) AS paid_amount FROM payments p INNER JOIN bills b ON b.id = p.bill_id WHERE b.subscriber_id = :subscriber_id AND b.billing_month BETWEEN :month_from AND :month_to AND p.status = :payment_status GROUP BY b.billing_month'
            );
            $paymentSummaryStmt->execute([
                'subscriber_id' => $subscriberId,
                'month_from' => $filters['month_from'],
                'month_to' => $filters['month_to'],
                'payment_status' => 'posted',
            ]);
        }
        $paymentSummaryRows = $paymentSummaryStmt->fetchAll();
        $paymentSummaryRows = is_array($paymentSummaryRows) ? $paymentSummaryRows : [];

        if ($billId > 0) {
            $paymentLinesStmt = Database::connection()->prepare(
                'SELECT p.paid_at, p.or_number, p.amount_paid, p.notes, b.billing_month FROM payments p LEFT JOIN bills b ON b.id = p.bill_id WHERE p.subscriber_id = :subscriber_id AND p.bill_id = :bill_id AND p.status = :payment_status ORDER BY p.paid_at ASC, p.id ASC'
            );
            $paymentLinesStmt->execute([
                'subscriber_id' => $subscriberId,
                'bill_id' => $billId,
                'payment_status' => 'posted',
            ]);
        } else {
            $paymentLinesStmt = Database::connection()->prepare(
                'SELECT p.paid_at, p.or_number, p.amount_paid, p.notes, b.billing_month FROM payments p LEFT JOIN bills b ON b.id = p.bill_id WHERE p.subscriber_id = :subscriber_id AND p.status = :payment_status AND DATE(p.paid_at) BETWEEN :date_from AND :date_to ORDER BY p.paid_at ASC, p.id ASC'
            );
            $paymentLinesStmt->execute([
                'subscriber_id' => $subscriberId,
                'payment_status' => 'posted',
                'date_from' => $filters['date_from'],
                'date_to' => $filters['date_to'],
            ]);
        }
        $paymentLinesRows = $paymentLinesStmt->fetchAll();
        $paymentLinesRows = is_array($paymentLinesRows) ? $paymentLinesRows : [];

        $paidByMonth = [];
        foreach ($paymentSummaryRows as $paymentRow) {
            if (!is_array($paymentRow)) {
                continue;
            }

            $monthKey = (string) ($paymentRow['billing_month'] ?? '');
            if ($monthKey === '') {
                continue;
            }

            $paidByMonth[$monthKey] = (float) ($paymentRow['paid_amount'] ?? 0);
        }

        $summaryRows = [];
        $totalBilled = 0.0;
        $totalPaid = 0.0;

        foreach ($billSummaryRows as $billRow) {
            if (!is_array($billRow)) {
                continue;
            }

            $billingMonth = (string) ($billRow['billing_month'] ?? '');
            if ($billingMonth === '') {
                continue;
            }

            $billedAmount = round((float) ($billRow['billed_amount'] ?? 0), 2);
            $paidAmount = round((float) ($paidByMonth[$billingMonth] ?? 0), 2);
            $balance = round(max($billedAmount - $paidAmount, 0), 2);

            $status = 'unpaid';
            if ($billedAmount > 0 && $paidAmount >= $billedAmount) {
                $status = 'paid';
            } elseif ($paidAmount > 0) {
                $status = 'partial';
            }

            $summaryRows[] = [
                'billing_month' => $billingMonth,
                'due_date' => (string) ($billRow['due_date'] ?? ''),
                'billed_amount' => $billedAmount,
                'paid_amount' => $paidAmount,
                'balance' => $balance,
                'status' => $status,
            ];

            $totalBilled += $billedAmount;
            $totalPaid += $paidAmount;
        }

        $totalBilled = round($totalBilled, 2);
        $totalPaid = round($totalPaid, 2);
        $totalBalance = round(max($totalBilled - $totalPaid, 0), 2);

        $lineItems = [];
        foreach ($paymentLinesRows as $paymentLineRow) {
            if (!is_array($paymentLineRow)) {
                continue;
            }

            $lineDescription = trim((string) ($paymentLineRow['notes'] ?? ''));
            if ($lineDescription === '') {
                $billingMonth = trim((string) ($paymentLineRow['billing_month'] ?? ''));
                $lineDescription = $billingMonth !== '' ? 'Payment for ' . $billingMonth : 'Payment posting';
            }

            $lineItems[] = [
                'description' => $lineDescription,
                'date' => (string) ($paymentLineRow['paid_at'] ?? ''),
                'or_number' => (string) ($paymentLineRow['or_number'] ?? ''),
                'mop' => 'CASH',
                'amount' => round((float) ($paymentLineRow['amount_paid'] ?? 0), 2),
            ];
        }

        $invoiceNumber = 'SOA-' . date('Ymd') . '-' . str_pad((string) $subscriberId, 4, '0', STR_PAD_LEFT);
        if ($periodType === 'yearly' && $year !== '') {
            $invoiceNumber .= '-Y' . $year;
        } elseif ($billId > 0) {
            $invoiceNumber .= '-B' . str_pad((string) $billId, 4, '0', STR_PAD_LEFT);
        }
        $invoiceDate = date('Y-m-d');

        return Response::json([
            'success' => true,
            'data' => [
                'invoice' => [
                    'number' => $invoiceNumber,
                    'date' => $invoiceDate,
                ],
                'subscriber' => [
                    'id' => (int) ($subscriber['id'] ?? 0),
                    'account_number' => (string) ($subscriber['account_number'] ?? ''),
                    'subscriber_name' => (string) ($subscriber['subscriber_name'] ?? 'Subscriber'),
                    'contact_number' => $contactNumber,
                    'address' => $address,
                ],
                'filters' => [
                    'billing_month' => (string) $filters['billing_month'],
                    'date_from' => (string) $filters['date_from'],
                    'date_to' => (string) $filters['date_to'],
                ],
                'summary' => $summaryRows,
                'line_items' => $lineItems,
                'selected_bill_id' => $billId > 0 ? $billId : null,
                'period_type' => $periodType,
                'year' => $year !== '' ? $year : null,
                'totals' => [
                    'billed_amount' => $totalBilled,
                    'paid_amount' => $totalPaid,
                    'balance' => $totalBalance,
                ],
                'generated_at' => date('Y-m-d H:i:s'),
            ],
        ]);
    }

    public function soaSubscriberPaidBills(Request $request)
    {
        $subscriberId = (int) $request->query('subscriber_id', 0);
        if ($subscriberId <= 0) {
            return Response::json([
                'success' => false,
                'message' => 'Invalid subscriber request.',
            ], 400);
        }

        $subscriberStmt = Database::connection()->prepare(
            'SELECT id, account_number, contact_number_enc, address_enc, CONCAT(last_name, ", ", first_name) AS subscriber_name FROM subscribers WHERE id = :subscriber_id LIMIT 1'
        );
        $subscriberStmt->execute(['subscriber_id' => $subscriberId]);
        $subscriber = $subscriberStmt->fetch();

        if (!is_array($subscriber)) {
            return Response::json([
                'success' => false,
                'message' => 'Subscriber not found.',
            ], 404);
        }

        $contactNumber = '';
        $address = '';

        try {
            $crypto = new CryptoService();
            $contactNumber = (string) ($crypto->decrypt((string) ($subscriber['contact_number_enc'] ?? '')) ?? '');
            $address = (string) ($crypto->decrypt((string) ($subscriber['address_enc'] ?? '')) ?? '');
        } catch (\Throwable) {
            $contactNumber = '';
            $address = '';
        }

        $paidBillsStmt = Database::connection()->prepare(
            'SELECT b.id AS bill_id, b.billing_month, b.due_date, (b.total_amount + b.penalty_amount) AS billed_amount, COALESCE(SUM(p.amount_paid), 0) AS total_paid, MAX(p.paid_at) AS paid_at FROM bills b INNER JOIN payments p ON p.bill_id = b.id AND p.status = :payment_status WHERE b.subscriber_id = :subscriber_id AND b.status = :bill_status GROUP BY b.id, b.billing_month, b.due_date, b.total_amount, b.penalty_amount ORDER BY b.billing_month DESC, b.due_date DESC, b.id DESC'
        );
        $paidBillsStmt->execute([
            'subscriber_id' => $subscriberId,
            'payment_status' => 'posted',
            'bill_status' => 'paid',
        ]);
        $paidBillsRows = $paidBillsStmt->fetchAll();
        $paidBillsRows = is_array($paidBillsRows) ? $paidBillsRows : [];

        $paidBills = [];
        foreach ($paidBillsRows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $billedAmount = round((float) ($row['billed_amount'] ?? 0), 2);
            $paidAmount = round((float) ($row['total_paid'] ?? 0), 2);
            $paidBills[] = [
                'bill_id' => (int) ($row['bill_id'] ?? 0),
                'billing_month' => (string) ($row['billing_month'] ?? ''),
                'due_date' => (string) ($row['due_date'] ?? ''),
                'billed_amount' => $billedAmount,
                'paid_amount' => $paidAmount,
                'paid_at' => (string) ($row['paid_at'] ?? ''),
                'balance' => round(max($billedAmount - $paidAmount, 0), 2),
            ];
        }

        $yearlyStmt = Database::connection()->prepare(
            'SELECT LEFT(b.billing_month, 4) AS billing_year, COUNT(DISTINCT b.id) AS bill_count, COALESCE(SUM(b.total_amount + b.penalty_amount), 0) AS billed_amount, COALESCE(SUM(paid.total_paid), 0) AS paid_amount, MAX(paid.last_paid_at) AS last_paid_at FROM bills b INNER JOIN (SELECT bill_id, COALESCE(SUM(amount_paid), 0) AS total_paid, MAX(paid_at) AS last_paid_at FROM payments WHERE status = :payment_status GROUP BY bill_id) paid ON paid.bill_id = b.id WHERE b.subscriber_id = :subscriber_id AND b.status = :bill_status GROUP BY LEFT(b.billing_month, 4) ORDER BY billing_year DESC'
        );
        $yearlyStmt->execute([
            'subscriber_id' => $subscriberId,
            'payment_status' => 'posted',
            'bill_status' => 'paid',
        ]);
        $yearlyRows = $yearlyStmt->fetchAll();
        $yearlyRows = is_array($yearlyRows) ? $yearlyRows : [];

        $yearlySummaries = [];
        foreach ($yearlyRows as $yearlyRow) {
            if (!is_array($yearlyRow)) {
                continue;
            }

            $yearValue = (string) ($yearlyRow['billing_year'] ?? '');
            if (!preg_match('/^\d{4}$/', $yearValue)) {
                continue;
            }

            $billedAmount = round((float) ($yearlyRow['billed_amount'] ?? 0), 2);
            $paidAmount = round((float) ($yearlyRow['paid_amount'] ?? 0), 2);

            $yearlySummaries[] = [
                'year' => $yearValue,
                'bill_count' => (int) ($yearlyRow['bill_count'] ?? 0),
                'billed_amount' => $billedAmount,
                'paid_amount' => $paidAmount,
                'balance' => round(max($billedAmount - $paidAmount, 0), 2),
                'last_paid_at' => (string) ($yearlyRow['last_paid_at'] ?? ''),
            ];
        }

        return Response::json([
            'success' => true,
            'data' => [
                'subscriber' => [
                    'id' => (int) ($subscriber['id'] ?? 0),
                    'account_number' => (string) ($subscriber['account_number'] ?? ''),
                    'subscriber_name' => (string) ($subscriber['subscriber_name'] ?? 'Subscriber'),
                    'contact_number' => $contactNumber,
                    'address' => $address,
                ],
                'paid_bills' => $paidBills,
                'yearly_summaries' => $yearlySummaries,
            ],
        ]);
    }

    /** @return array{billing_month: string, date_from: string, date_to: string, month_from: string, month_to: string} */
    private function resolveSoaFilters(Request $request): array
    {
        $billingMonth = trim((string) $request->query('billing_month', date('Y-m')));
        if (!$this->isValidMonth($billingMonth)) {
            $billingMonth = date('Y-m');
        }

        $monthStartDate = $billingMonth . '-01';
        $monthEndDate = date('Y-m-t', strtotime($monthStartDate));

        $dateFrom = trim((string) $request->query('date_from', $monthStartDate));
        if (!$this->isValidDate($dateFrom)) {
            $dateFrom = $monthStartDate;
        }

        $dateTo = trim((string) $request->query('date_to', $monthEndDate));
        if (!$this->isValidDate($dateTo)) {
            $dateTo = $monthEndDate;
        }

        if (strtotime($dateFrom) > strtotime($dateTo)) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        return [
            'billing_month' => $billingMonth,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'month_from' => substr($dateFrom, 0, 7),
            'month_to' => substr($dateTo, 0, 7),
        ];
    }

    private function isValidMonth(string $value): bool
    {
        if (!preg_match('/^\d{4}-\d{2}$/', $value)) {
            return false;
        }

        $monthStart = $value . '-01';
        return $this->isValidDate($monthStart);
    }

    private function isValidDate(string $value): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return false;
        }

        $parsed = \DateTimeImmutable::createFromFormat('Y-m-d', $value);
        return $parsed instanceof \DateTimeImmutable && $parsed->format('Y-m-d') === $value;
    }
}
