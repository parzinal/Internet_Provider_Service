<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use DateTimeImmutable;
use PDO;
use RuntimeException;

final class PaymentService
{
    private PDO $db;
    private AuditService $audit;
    private PlanService $plans;

    public function __construct()
    {
        $this->db = Database::connection();
        $this->audit = new AuditService();
        $this->plans = new PlanService();
    }

    public function postPayment(array $payload, int $actorUserId): int
    {
        $billId = (int) ($payload['bill_id'] ?? 0);
        $amount = (float) ($payload['amount_paid'] ?? 0);
        $orNumber = trim((string) ($payload['or_number'] ?? ''));

        if ($billId <= 0 || $amount <= 0 || $orNumber === '') {
            throw new RuntimeException('Invalid payment details.');
        }

        $orExistsStmt = $this->db->prepare('SELECT id FROM payments WHERE or_number = :or_number LIMIT 1');
        $orExistsStmt->execute(['or_number' => $orNumber]);
        if ($orExistsStmt->fetch()) {
            throw new RuntimeException('OR number already used.');
        }

        $billStmt = $this->db->prepare('SELECT id, subscriber_id, billing_month, status, total_amount, penalty_amount FROM bills WHERE id = :bill_id LIMIT 1');
        $billStmt->execute(['bill_id' => $billId]);
        $bill = $billStmt->fetch();
        if (!is_array($bill)) {
            throw new RuntimeException('Bill not found.');
        }

        if ((string) $bill['status'] === 'paid') {
            throw new RuntimeException('Bill is already paid.');
        }

        $this->db->beginTransaction();
        try {
            $paymentStmt = $this->db->prepare(
                'INSERT INTO payments (bill_id, subscriber_id, amount_paid, paid_at, or_number, received_by, status, notes, created_at) VALUES (:bill_id, :subscriber_id, :amount_paid, NOW(), :or_number, :received_by, :status, :notes, NOW())'
            );
            $paymentStmt->execute([
                'bill_id' => $billId,
                'subscriber_id' => (int) $bill['subscriber_id'],
                'amount_paid' => $amount,
                'or_number' => $orNumber,
                'received_by' => $actorUserId,
                'status' => 'posted',
                'notes' => (string) ($payload['notes'] ?? ''),
            ]);

            $paymentId = (int) $this->db->lastInsertId();

            $sumStmt = $this->db->prepare('SELECT COALESCE(SUM(amount_paid), 0) AS total_paid FROM payments WHERE bill_id = :bill_id AND status = :status');
            $sumStmt->execute(['bill_id' => $billId, 'status' => 'posted']);
            $sumRow = $sumStmt->fetch();
            $totalPaid = (float) (($sumRow['total_paid'] ?? 0));

            $requiredTotal = (float) $bill['total_amount'] + (float) $bill['penalty_amount'];
            $nextStatus = $totalPaid >= $requiredTotal ? 'paid' : 'partial';

            $updateBillStmt = $this->db->prepare(
                'UPDATE bills SET status = :status, paid_at = CASE WHEN :status_paid = 1 THEN NOW() ELSE paid_at END, updated_at = NOW() WHERE id = :bill_id'
            );
            $updateBillStmt->execute([
                'status' => $nextStatus,
                'status_paid' => $nextStatus === 'paid' ? 1 : 0,
                'bill_id' => $billId,
            ]);

            if ($nextStatus === 'paid') {
                $this->promoteSubscriberTypeIfEligible(
                    (int) $bill['subscriber_id'],
                    (string) ($bill['billing_month'] ?? ''),
                    $actorUserId
                );
            }

            $this->audit->log(
                'payment.posted',
                'payment',
                $paymentId,
                [
                    'bill_id' => $billId,
                    'subscriber_id' => (int) $bill['subscriber_id'],
                    'amount_paid' => $amount,
                    'or_number' => $orNumber,
                    'bill_status_after' => $nextStatus,
                ],
                $actorUserId
            );

            $this->db->commit();

            return $paymentId;
        } catch (\Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }
    }

    /** @return array{required_total: float, outstanding_total: float, reactivation_fee: float, payment_ids: array<int>, applied_plan_name: string, due_day_override: int, reactivated_on: string} */
    public function postReactivationPayment(array $payload, int $actorUserId): array
    {
        $subscriberId = (int) ($payload['subscriber_id'] ?? 0);
        $amount = (float) ($payload['amount_paid'] ?? 0);
        $orNumberBase = trim((string) ($payload['or_number'] ?? ''));
        $notes = trim((string) ($payload['notes'] ?? ''));
        $newPlanName = trim((string) ($payload['new_plan_name'] ?? ''));

        if ($subscriberId <= 0 || $amount <= 0 || $orNumberBase === '') {
            throw new RuntimeException('Invalid reactivation payment details.');
        }

        $subscriberStmt = $this->db->prepare(
            'SELECT id, status FROM subscribers WHERE id = :subscriber_id LIMIT 1'
        );
        $subscriberStmt->execute(['subscriber_id' => $subscriberId]);
        $subscriber = $subscriberStmt->fetch();

        if (!is_array($subscriber)) {
            throw new RuntimeException('Subscriber not found.');
        }

        $subscriberStatus = strtolower((string) ($subscriber['status'] ?? ''));

        $openBills = $this->listOpenBillsBySubscriber($subscriberId);
        if ($openBills === []) {
            throw new RuntimeException('Subscriber has no unpaid balances to settle.');
        }

        $markedForReactivation = $subscriberStatus === 'for_reactivation';
        $eligibleForReactivation = $markedForReactivation;

        if (!$eligibleForReactivation) {
            throw new RuntimeException('Subscriber is not eligible for reactivation. Subscriber must be marked as for reactivation.');
        }

        $outstandingTotal = 0.0;
        foreach ($openBills as $bill) {
            $outstandingTotal += (float) ($bill['balance_due'] ?? 0);
        }

        if ($outstandingTotal <= 0) {
            throw new RuntimeException('Subscriber has no remaining balance to settle.');
        }

        $monthlyBillBase = $this->resolveMonthlyBillBase($subscriberId, $openBills);
        $appliedPlanName = '';

        if ($newPlanName !== '') {
            $resolvedPlanAmount = round($this->resolveActivePlanMonthlyFee($newPlanName), 2);

            if ($resolvedPlanAmount <= 0) {
                throw new RuntimeException('Selected reactivation plan is invalid.');
            }

            $monthlyBillBase = $resolvedPlanAmount;
            $appliedPlanName = $newPlanName;
        }

        $reactivationRate = (float) config('billing.default_reactivation_percentage', 10);
        $reactivationFee = round($monthlyBillBase * ($reactivationRate / 100), 2);
        $requiredTotal = round($outstandingTotal + $reactivationFee, 2);
        $providedAmount = round($amount, 2);

        if (abs($providedAmount - $requiredTotal) > 0.009) {
            throw new RuntimeException('Reactivation amount must exactly match required total: ' . number_format($requiredTotal, 2));
        }

        $reactivatedAt = new DateTimeImmutable('now');
        $reactivatedAtSql = $reactivatedAt->format('Y-m-d H:i:s');
        $dueDayOverride = min(30, max(1, (int) $reactivatedAt->format('j')));

        $this->db->beginTransaction();
        try {
            $paymentIds = [];
            $sequence = 1;
            $latestBillId = 0;

            foreach ($openBills as $bill) {
                $billId = (int) ($bill['id'] ?? 0);
                $balanceDue = (float) ($bill['balance_due'] ?? 0);

                if ($billId <= 0 || $balanceDue <= 0) {
                    continue;
                }

                $latestBillId = $billId;
                $preferredOr = $sequence === 1
                    ? $orNumberBase
                    : $orNumberBase . '-' . str_pad((string) $sequence, 2, '0', STR_PAD_LEFT);
                $entryOrNumber = $this->nextUniqueOrNumber($preferredOr);

                $paymentStmt = $this->db->prepare(
                    'INSERT INTO payments (bill_id, subscriber_id, amount_paid, paid_at, or_number, received_by, status, notes, created_at) VALUES (:bill_id, :subscriber_id, :amount_paid, NOW(), :or_number, :received_by, :status, :notes, NOW())'
                );
                $paymentStmt->execute([
                    'bill_id' => $billId,
                    'subscriber_id' => $subscriberId,
                    'amount_paid' => $balanceDue,
                    'or_number' => $entryOrNumber,
                    'received_by' => $actorUserId,
                    'status' => 'posted',
                    'notes' => $notes !== '' ? $notes : 'Reactivation settlement payment',
                ]);

                $paymentId = (int) $this->db->lastInsertId();
                $paymentIds[] = $paymentId;

                $updateBillStmt = $this->db->prepare(
                    'UPDATE bills SET status = :status, paid_at = NOW(), updated_at = NOW() WHERE id = :bill_id'
                );
                $updateBillStmt->execute([
                    'status' => 'paid',
                    'bill_id' => $billId,
                ]);

                $this->audit->log(
                    'payment.posted',
                    'payment',
                    $paymentId,
                    [
                        'bill_id' => $billId,
                        'subscriber_id' => $subscriberId,
                        'amount_paid' => $balanceDue,
                        'or_number' => $entryOrNumber,
                        'payment_mode' => 'reactivation',
                        'bill_status_after' => 'paid',
                    ],
                    $actorUserId
                );

                $sequence++;
            }

            if ($reactivationFee > 0 && $latestBillId > 0) {
                $feeOrNumber = $this->nextUniqueOrNumber($orNumberBase . '-RF');
                $feeNotes = trim($notes . ' Reactivation fee (' . number_format($reactivationRate, 2) . '% of monthly bill)');

                $feeStmt = $this->db->prepare(
                    'INSERT INTO payments (bill_id, subscriber_id, amount_paid, paid_at, or_number, received_by, status, notes, created_at) VALUES (:bill_id, :subscriber_id, :amount_paid, NOW(), :or_number, :received_by, :status, :notes, NOW())'
                );
                $feeStmt->execute([
                    'bill_id' => $latestBillId,
                    'subscriber_id' => $subscriberId,
                    'amount_paid' => $reactivationFee,
                    'or_number' => $feeOrNumber,
                    'received_by' => $actorUserId,
                    'status' => 'posted',
                    'notes' => $feeNotes !== '' ? $feeNotes : 'Reactivation fee',
                ]);

                $feePaymentId = (int) $this->db->lastInsertId();
                $paymentIds[] = $feePaymentId;

                $this->audit->log(
                    'payment.posted',
                    'payment',
                    $feePaymentId,
                    [
                        'bill_id' => $latestBillId,
                        'subscriber_id' => $subscriberId,
                        'amount_paid' => $reactivationFee,
                        'or_number' => $feeOrNumber,
                        'payment_mode' => 'reactivation_fee',
                        'bill_status_after' => 'paid',
                    ],
                    $actorUserId
                );
            }

            $this->applyReactivationProfileUpdates(
                $subscriberId,
                $dueDayOverride,
                $appliedPlanName,
                $monthlyBillBase
            );

            $eventStmt = $this->db->prepare(
                'INSERT INTO disconnection_events (subscriber_id, triggered_by, bill_count_overdue, reactivation_fee_rate, reactivation_fee_amount, reactivated_at, reactivated_by, notes, created_at) VALUES (:subscriber_id, NULL, 0, :reactivation_fee_rate, :reactivation_fee_amount, :reactivated_at, :reactivated_by, :notes, NOW())'
            );
            $eventStmt->execute([
                'subscriber_id' => $subscriberId,
                'reactivation_fee_rate' => $reactivationRate,
                'reactivation_fee_amount' => $reactivationFee,
                'reactivated_at' => $reactivatedAtSql,
                'reactivated_by' => $actorUserId,
                'notes' => 'Reactivated via Payments modal after full settlement + fee.',
            ]);

            $eventId = (int) $this->db->lastInsertId();
            $this->audit->log(
                'subscriber.reactivated',
                'disconnection_event',
                $eventId,
                [
                    'subscriber_id' => $subscriberId,
                    'outstanding_total' => $outstandingTotal,
                    'reactivation_fee_rate' => $reactivationRate,
                    'reactivation_fee_amount' => $reactivationFee,
                    'required_total' => $requiredTotal,
                    'applied_plan_name' => $appliedPlanName,
                    'due_day_override' => $dueDayOverride,
                ],
                $actorUserId
            );

            $this->db->commit();

            return [
                'required_total' => $requiredTotal,
                'outstanding_total' => $outstandingTotal,
                'reactivation_fee' => $reactivationFee,
                'payment_ids' => $paymentIds,
                'applied_plan_name' => $appliedPlanName,
                'due_day_override' => $dueDayOverride,
                'reactivated_on' => $reactivatedAt->format('Y-m-d'),
            ];
        } catch (\Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }
    }

    private function applyReactivationProfileUpdates(
        int $subscriberId,
        int $dueDayOverride,
        string $appliedPlanName,
        float $monthlyBillBase
    ): void {
        if ($appliedPlanName !== '' && $monthlyBillBase > 0) {
            $updateSubscriberStmt = $this->db->prepare(
                "UPDATE subscribers SET status = 'active', plan_name = :plan_name, updated_at = NOW() WHERE id = :subscriber_id"
            );
            $updateSubscriberStmt->execute([
                'subscriber_id' => $subscriberId,
                'plan_name' => $appliedPlanName,
            ]);

            $updateSubscriptionStmt = $this->db->prepare(
                'UPDATE subscriptions SET internet_fee = :internet_fee, due_day_override = :due_day_override, updated_at = NOW() WHERE subscriber_id = :subscriber_id'
            );
            $updateSubscriptionStmt->execute([
                'subscriber_id' => $subscriberId,
                'internet_fee' => $monthlyBillBase,
                'due_day_override' => $dueDayOverride,
            ]);

            return;
        }

        $updateSubscriberStmt = $this->db->prepare(
            "UPDATE subscribers SET status = 'active', updated_at = NOW() WHERE id = :subscriber_id"
        );
        $updateSubscriberStmt->execute(['subscriber_id' => $subscriberId]);

        $updateSubscriptionStmt = $this->db->prepare(
            'UPDATE subscriptions SET due_day_override = :due_day_override, updated_at = NOW() WHERE subscriber_id = :subscriber_id'
        );
        $updateSubscriptionStmt->execute([
            'subscriber_id' => $subscriberId,
            'due_day_override' => $dueDayOverride,
        ]);
    }

    private function resolveActivePlanMonthlyFee(string $planName): float
    {
        $target = trim($planName);
        if ($target === '') {
            return -1;
        }

        foreach ($this->plans->listActive() as $plan) {
            if (!is_array($plan)) {
                continue;
            }

            $candidateName = trim((string) ($plan['name'] ?? ''));
            if ($candidateName === '' || strcasecmp($candidateName, $target) !== 0) {
                continue;
            }

            return (float) ($plan['monthly_fee'] ?? 0);
        }

        return -1;
    }

    private function listOpenBillsBySubscriber(int $subscriberId): array
    {
        $sql = <<<SQL
            SELECT
                b.id,
                b.billing_month,
                b.due_date,
                b.total_amount,
                b.penalty_amount,
                COALESCE(paid.total_paid, 0) AS total_paid,
                GREATEST((b.total_amount + b.penalty_amount) - COALESCE(paid.total_paid, 0), 0) AS balance_due
            FROM bills b
            LEFT JOIN (
                SELECT bill_id, COALESCE(SUM(amount_paid), 0) AS total_paid
                FROM payments
                WHERE status = 'posted'
                GROUP BY bill_id
            ) paid ON paid.bill_id = b.id
            WHERE b.subscriber_id = :subscriber_id
              AND b.status IN ('unpaid', 'partial')
              AND GREATEST((b.total_amount + b.penalty_amount) - COALESCE(paid.total_paid, 0), 0) > 0
            ORDER BY b.due_date ASC, b.id ASC
        SQL;

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['subscriber_id' => $subscriberId]);
        $rows = $stmt->fetchAll();

        return is_array($rows) ? $rows : [];
    }

    private function resolveMonthlyBillBase(int $subscriberId, array $openBills): float
    {
        if ($openBills !== []) {
            $lastOpenBill = $openBills[count($openBills) - 1];
            $monthlyBill = (float) ($lastOpenBill['total_amount'] ?? 0);
            if ($monthlyBill > 0) {
                return $monthlyBill;
            }
        }

        $stmt = $this->db->prepare(
            'SELECT total_amount FROM bills WHERE subscriber_id = :subscriber_id AND status <> :void_status ORDER BY due_date DESC, id DESC LIMIT 1'
        );
        $stmt->execute([
            'subscriber_id' => $subscriberId,
            'void_status' => 'void',
        ]);
        $row = $stmt->fetch();

        return (float) ($row['total_amount'] ?? 0);
    }

    private function nextUniqueOrNumber(string $preferred): string
    {
        $base = trim($preferred);
        if ($base === '') {
            $base = 'OR-' . date('YmdHis');
        }

        $base = substr($base, 0, 40);
        $candidate = $base;
        $counter = 2;

        while ($this->orNumberExists($candidate)) {
            $suffix = '-' . $counter;
            $candidate = substr($base, 0, 40 - strlen($suffix)) . $suffix;
            $counter++;

            if ($counter > 9999) {
                throw new RuntimeException('Unable to generate a unique OR number.');
            }
        }

        return $candidate;
    }

    private function orNumberExists(string $orNumber): bool
    {
        $stmt = $this->db->prepare('SELECT id FROM payments WHERE or_number = :or_number LIMIT 1');
        $stmt->execute(['or_number' => $orNumber]);

        return (bool) $stmt->fetch();
    }

    private function promoteSubscriberTypeIfEligible(int $subscriberId, string $billingMonth, int $actorUserId): void
    {
        if ($billingMonth === '') {
            return;
        }

        $subscriberStmt = $this->db->prepare(
            'SELECT subscriber_type, activated_at FROM subscribers WHERE id = :subscriber_id LIMIT 1'
        );
        $subscriberStmt->execute(['subscriber_id' => $subscriberId]);
        $subscriber = $subscriberStmt->fetch();

        if (!is_array($subscriber)) {
            return;
        }

        if ((string) ($subscriber['subscriber_type'] ?? '') !== 'new_subscriber') {
            return;
        }

        $firstBillableMonth = $this->firstBillableMonth((string) ($subscriber['activated_at'] ?? ''));
        if ($billingMonth < $firstBillableMonth) {
            return;
        }

        $promoteStmt = $this->db->prepare(
            'UPDATE subscribers SET subscriber_type = :subscriber_type, updated_at = NOW() WHERE id = :subscriber_id'
        );
        $promoteStmt->execute([
            'subscriber_type' => 'regular',
            'subscriber_id' => $subscriberId,
        ]);

        $this->audit->log(
            'subscriber.type.promoted',
            'subscriber',
            $subscriberId,
            [
                'subscriber_type_from' => 'new_subscriber',
                'subscriber_type_to' => 'regular',
                'billing_month_paid' => $billingMonth,
                'promotion_rule' => 'first_monthly_bill_paid_after_activation',
            ],
            $actorUserId
        );
    }

    private function firstBillableMonth(string $activatedAt): string
    {
        if ($activatedAt === '') {
            return date('Y-m');
        }

        try {
            $activatedDate = new DateTimeImmutable($activatedAt);
            return $activatedDate->modify('first day of next month')->format('Y-m');
        } catch (\Throwable) {
            return date('Y-m');
        }
    }

    public function listPayments(array $filters): array
    {
        $where = [];
        $params = [];

        if (!empty($filters['date_from'])) {
            $where[] = 'DATE(p.paid_at) >= :date_from';
            $params['date_from'] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $where[] = 'DATE(p.paid_at) <= :date_to';
            $params['date_to'] = $filters['date_to'];
        }

        $sql = <<<SQL
            SELECT
                p.id,
                p.bill_id,
                p.subscriber_id,
                p.amount_paid,
                p.paid_at,
                p.or_number,
                p.status,
                s.account_number,
                s.first_name,
                s.last_name
            FROM payments p
            INNER JOIN subscribers s ON s.id = p.subscriber_id
        SQL;

        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY p.paid_at DESC, p.id DESC LIMIT 300';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        return is_array($rows) ? $rows : [];
    }

    public function listOpenBillsForPosting(): array
    {
        $sql = <<<SQL
            SELECT
                b.id,
                b.subscriber_id,
                b.billing_month,
                b.due_date,
                b.paid_at,
                b.status,
                b.total_amount,
                b.penalty_amount,
                s.account_number,
                s.first_name,
                s.last_name,
                s.status AS subscriber_status,
                COALESCE(paid.total_paid, 0) AS total_paid,
                GREATEST((b.total_amount + b.penalty_amount) - COALESCE(paid.total_paid, 0), 0) AS balance_due
            FROM bills b
            INNER JOIN subscribers s ON s.id = b.subscriber_id
            LEFT JOIN (
                SELECT bill_id, COALESCE(SUM(amount_paid), 0) AS total_paid
                FROM payments
                WHERE status = 'posted'
                GROUP BY bill_id
            ) paid ON paid.bill_id = b.id
            WHERE b.status IN ('unpaid', 'partial')
              AND GREATEST((b.total_amount + b.penalty_amount) - COALESCE(paid.total_paid, 0), 0) > 0
            ORDER BY b.due_date ASC, b.id ASC
            LIMIT 150
        SQL;

        $rows = $this->db->query($sql)->fetchAll();

        return is_array($rows) ? $rows : [];
    }

    public function listOutstandingBalances(array $filters): array
    {
        $recordTab = (string) ($filters['record_tab'] ?? 'unpaid');
        $where = [
            "b.status <> 'void'",
        ];
        $params = [];

        if ($recordTab === 'paid') {
            $where[] = "b.status = 'paid'";
            $where[] = "s.status NOT IN ('for_reactivation', 'reactivated', 'reactivation', 'terminated')";
            $where[] = 'termination_candidates.subscriber_id IS NULL';
        } elseif ($recordTab === 'partial') {
            $where[] = "b.status = 'partial'";
            $where[] = 'GREATEST((b.total_amount + b.penalty_amount) - COALESCE(paid.total_paid, 0), 0) > 0';
            $where[] = "s.status NOT IN ('for_reactivation', 'reactivated', 'reactivation', 'terminated')";
        } elseif ($recordTab === 'reactivation') {
            $where[] = "s.status IN ('for_reactivation', 'reactivated', 'reactivation')";
        } elseif ($recordTab === 'termination') {
            $where[] = "b.status IN ('unpaid', 'partial')";
            $where[] = 'GREATEST((b.total_amount + b.penalty_amount) - COALESCE(paid.total_paid, 0), 0) > 0';
            $where[] = "(termination_candidates.subscriber_id IS NOT NULL OR s.status = 'terminated')";
            $where[] = "s.status NOT IN ('for_reactivation', 'reactivated', 'reactivation')";
        } else {
            $where[] = "b.status IN ('unpaid', 'partial')";
            $where[] = 'GREATEST((b.total_amount + b.penalty_amount) - COALESCE(paid.total_paid, 0), 0) > 0';
            $where[] = "s.status NOT IN ('for_reactivation', 'reactivated', 'reactivation', 'terminated')";
            $where[] = 'termination_candidates.subscriber_id IS NULL';
        }

        if (!empty($filters['date_from'])) {
            $where[] = 'b.due_date >= :date_from';
            $params['date_from'] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $where[] = 'b.due_date <= :date_to';
            $params['date_to'] = $filters['date_to'];
        }

        $sql = <<<SQL
            SELECT
                b.id,
                b.subscriber_id,
                b.billing_month,
                b.due_date,
                b.status,
                b.total_amount,
                b.penalty_amount,
                s.account_number,
                s.first_name,
                s.last_name,
                s.status AS subscriber_status,
                COALESCE(paid.total_paid, 0) AS total_paid,
                GREATEST((b.total_amount + b.penalty_amount) - COALESCE(paid.total_paid, 0), 0) AS balance_due,
                CASE
                    WHEN termination_candidates.subscriber_id IS NOT NULL THEN 1
                    ELSE 0
                END AS is_termination_candidate,
                (
                    SELECT p2.or_number
                    FROM payments p2
                    WHERE p2.bill_id = b.id
                      AND p2.status = 'posted'
                    ORDER BY p2.paid_at DESC, p2.id DESC
                    LIMIT 1
                                ) AS last_or_number,
                                (
                                        SELECT p3.paid_at
                                        FROM payments p3
                                        WHERE p3.bill_id = b.id
                                            AND p3.status = 'posted'
                                        ORDER BY p3.paid_at DESC, p3.id DESC
                                        LIMIT 1
                                ) AS last_payment_at
            FROM bills b
            INNER JOIN subscribers s ON s.id = b.subscriber_id
            LEFT JOIN (
                SELECT bill_id, COALESCE(SUM(amount_paid), 0) AS total_paid
                FROM payments
                WHERE status = 'posted'
                GROUP BY bill_id
            ) paid ON paid.bill_id = b.id
            LEFT JOIN (
                SELECT b2.subscriber_id
                FROM bills b2
                LEFT JOIN (
                    SELECT bill_id, COALESCE(SUM(amount_paid), 0) AS total_paid
                    FROM payments
                    WHERE status = 'posted'
                    GROUP BY bill_id
                ) paid2 ON paid2.bill_id = b2.id
                WHERE b2.status IN ('unpaid', 'partial')
                  AND GREATEST((b2.total_amount + b2.penalty_amount) - COALESCE(paid2.total_paid, 0), 0) > 0
                GROUP BY b2.subscriber_id
                HAVING COUNT(*) >= 2
            ) termination_candidates ON termination_candidates.subscriber_id = b.subscriber_id
            WHERE %s
            ORDER BY b.due_date ASC, b.id ASC
            LIMIT 300
        SQL;

        $stmt = $this->db->prepare(sprintf($sql, implode(' AND ', $where)));
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        return is_array($rows) ? $rows : [];
    }
}
