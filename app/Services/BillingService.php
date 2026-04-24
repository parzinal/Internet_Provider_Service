<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use DateTimeImmutable;
use PDO;

final class BillingService
{
    private PDO $db;
    private AuditService $audit;

    public function __construct()
    {
        $this->db = Database::connection();
        $this->audit = new AuditService();
    }

    public function generateForMonth(string $billingMonth, int $actorUserId): int
    {
        $subscribers = $this->db->query(
            "SELECT s.id, s.status, s.activated_at, sub.cable_fee, sub.internet_fee, sub.modem_cost, sub.misc_fee, sub.due_day_override
             FROM subscribers s
             INNER JOIN subscriptions sub ON sub.subscriber_id = s.id
             WHERE s.status = 'active'"
        )->fetchAll();

        if (!is_array($subscribers)) {
            return 0;
        }

        $created = 0;
        foreach ($subscribers as $subscriber) {
            if (!is_array($subscriber)) {
                continue;
            }

            $created += $this->createBillForSubscriberMonth($subscriber, $billingMonth, $actorUserId);
        }

        return $created;
    }

    public function generateMissingForSubscriberUntilCurrentMonth(int $subscriberId, int $actorUserId): int
    {
        $subscriber = $this->findSubscriberWithSubscription($subscriberId);
        if (!is_array($subscriber)) {
            return 0;
        }

        $firstBillingMonth = $this->firstBillableMonth((string) ($subscriber['activated_at'] ?? ''));
        $currentMonth = date('Y-m');

        if ($firstBillingMonth > $currentMonth) {
            return 0;
        }

        $created = 0;
        $cursorMonth = $firstBillingMonth;

        while ($cursorMonth <= $currentMonth) {
            $created += $this->createBillForSubscriberMonth($subscriber, $cursorMonth, $actorUserId);
            $cursorMonth = $this->nextMonth($cursorMonth);
        }

        return $created;
    }

    public function listBills(array $filters): array
    {
        $where = [];
        $params = [];

        if (!empty($filters['status'])) {
            $status = strtolower(trim((string) $filters['status']));
            if ($status === 'unpaid') {
                $where[] = "b.status IN ('unpaid', 'partial')";
            } elseif (in_array($status, ['paid', 'partial'], true)) {
                $where[] = 'b.status = :status';
                $params['status'] = $status;
            }
        }

        if (!empty($filters['due_date_from'])) {
            $where[] = 'b.due_date >= :due_date_from';
            $params['due_date_from'] = $filters['due_date_from'];
        }

        if (!empty($filters['due_date_to'])) {
            $where[] = 'b.due_date <= :due_date_to';
            $params['due_date_to'] = $filters['due_date_to'];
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
                COALESCE(paid.total_paid, 0) AS total_paid,
                GREATEST((b.total_amount + b.penalty_amount) - COALESCE(paid.total_paid, 0), 0) AS balance_due,
                s.account_number,
                s.first_name,
                s.last_name
            FROM bills b
            INNER JOIN subscribers s ON s.id = b.subscriber_id
            LEFT JOIN (
                SELECT bill_id, COALESCE(SUM(amount_paid), 0) AS total_paid
                FROM payments
                WHERE status = 'posted'
                GROUP BY bill_id
            ) paid ON paid.bill_id = b.id
        SQL;

        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY b.due_date DESC, b.id DESC LIMIT 300';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        return is_array($rows) ? $rows : [];
    }

    private function buildDueDate(string $billingMonth, int $dueDay): string
    {
        $safeDay = max(1, min(30, $dueDay));

        try {
            $monthStart = new DateTimeImmutable($billingMonth . '-01');
            $lastDay = (int) $monthStart->format('t');
            $day = min($safeDay, $lastDay);

            return sprintf('%s-%02d', $billingMonth, $day);
        } catch (\Throwable) {
            return sprintf('%s-%02d', $billingMonth, $safeDay);
        }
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

    private function createBillForSubscriberMonth(array $subscriber, string $billingMonth, int $actorUserId): int
    {
        $subscriberId = (int) ($subscriber['id'] ?? 0);
        if ($subscriberId <= 0) {
            return 0;
        }

        $firstBillingMonth = $this->firstBillableMonth((string) ($subscriber['activated_at'] ?? ''));
        if ($billingMonth < $firstBillingMonth) {
            return 0;
        }

        $existsStmt = $this->db->prepare(
            'SELECT id FROM bills WHERE subscriber_id = :subscriber_id AND billing_month = :billing_month LIMIT 1'
        );
        $existsStmt->execute([
            'subscriber_id' => $subscriberId,
            'billing_month' => $billingMonth,
        ]);

        if ($existsStmt->fetch()) {
            return 0;
        }

        $dueDay = (int) ($subscriber['due_day_override'] ?? 0);
        if ($dueDay <= 0) {
            $dueDay = (int) config('billing.default_due_day', 15);
        }

        $dueDate = $this->buildDueDate($billingMonth, $dueDay);
        $cableFee = (float) ($subscriber['cable_fee'] ?? 0);
        $internetFee = (float) ($subscriber['internet_fee'] ?? 0);
        $modemCost = (float) ($subscriber['modem_cost'] ?? 0);
        $miscFee = (float) ($subscriber['misc_fee'] ?? 0);
        $isFirstBillingMonth = $billingMonth === $firstBillingMonth;
        $installationTotal = $isFirstBillingMonth ? ($cableFee + $modemCost + $miscFee) : 0.0;
        $total = $internetFee + $installationTotal;

        $startedTransaction = false;
        if (!$this->db->inTransaction()) {
            $this->db->beginTransaction();
            $startedTransaction = true;
        }

        try {
            $billStmt = $this->db->prepare(
                'INSERT INTO bills (subscriber_id, billing_month, due_date, status, total_amount, penalty_amount, generated_at, created_at, updated_at) VALUES (:subscriber_id, :billing_month, :due_date, :status, :total_amount, :penalty_amount, NOW(), NOW(), NOW())'
            );
            $billStmt->execute([
                'subscriber_id' => $subscriberId,
                'billing_month' => $billingMonth,
                'due_date' => $dueDate,
                'status' => 'unpaid',
                'total_amount' => $total,
                'penalty_amount' => 0,
            ]);

            $billId = (int) $this->db->lastInsertId();

            $lineStmt = $this->db->prepare(
                'INSERT INTO bill_items (bill_id, item_type, description, quantity, unit_price, line_total, metadata_json, created_at) VALUES (:bill_id, :item_type, :description, :quantity, :unit_price, :line_total, :metadata_json, NOW())'
            );

            $lineStmt->execute([
                'bill_id' => $billId,
                'item_type' => 'service_package',
                'description' => 'Monthly Package Fee',
                'quantity' => 1,
                'unit_price' => $internetFee,
                'line_total' => $internetFee,
                'metadata_json' => '{}',
            ]);

            if ($isFirstBillingMonth && $cableFee > 0) {
                $lineStmt->execute([
                    'bill_id' => $billId,
                    'item_type' => 'installation_cable',
                    'description' => 'Installation Cable Charge (Excess Meters)',
                    'quantity' => 1,
                    'unit_price' => $cableFee,
                    'line_total' => $cableFee,
                    'metadata_json' => '{}',
                ]);
            }

            if ($isFirstBillingMonth && $modemCost > 0) {
                $lineStmt->execute([
                    'bill_id' => $billId,
                    'item_type' => 'installation_modem',
                    'description' => 'Installation Modem Charge',
                    'quantity' => 1,
                    'unit_price' => $modemCost,
                    'line_total' => $modemCost,
                    'metadata_json' => '{}',
                ]);
            }

            if ($isFirstBillingMonth && $miscFee > 0) {
                $lineStmt->execute([
                    'bill_id' => $billId,
                    'item_type' => 'installation_misc',
                    'description' => 'Installation Misc Charge',
                    'quantity' => 1,
                    'unit_price' => $miscFee,
                    'line_total' => $miscFee,
                    'metadata_json' => '{}',
                ]);
            }

            $this->audit->log(
                'billing.generated',
                'bill',
                $billId,
                [
                    'subscriber_id' => $subscriberId,
                    'billing_month' => $billingMonth,
                    'due_date' => $dueDate,
                    'total_amount' => $total,
                    'is_first_billing_month' => $isFirstBillingMonth,
                    'installation_total' => $installationTotal,
                ],
                $actorUserId
            );

            if ($startedTransaction) {
                $this->db->commit();
            }

            return 1;
        } catch (\Throwable $exception) {
            if ($startedTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $exception;
        }
    }

    private function findSubscriberWithSubscription(int $subscriberId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT s.id, s.status, s.activated_at, sub.cable_fee, sub.internet_fee, sub.modem_cost, sub.misc_fee, sub.due_day_override
             FROM subscribers s
             INNER JOIN subscriptions sub ON sub.subscriber_id = s.id
             WHERE s.id = :subscriber_id
             LIMIT 1"
        );
        $stmt->execute(['subscriber_id' => $subscriberId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $row : null;
    }

    private function nextMonth(string $month): string
    {
        try {
            $date = new DateTimeImmutable($month . '-01');
            return $date->modify('+1 month')->format('Y-m');
        } catch (\Throwable) {
            return $month;
        }
    }
}
