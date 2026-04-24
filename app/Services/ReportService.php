<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use DateTimeImmutable;
use PDO;

final class ReportService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function dashboardSummary(): array
    {
        $daily = $this->singleValue(
            'SELECT COALESCE(SUM(amount_paid), 0) AS amount FROM payments WHERE status = :status AND DATE(paid_at) = CURDATE()',
            ['status' => 'posted']
        );

        $weekly = $this->singleValue(
            'SELECT COALESCE(SUM(amount_paid), 0) AS amount
             FROM payments
             WHERE status = :status
               AND DATE(paid_at) BETWEEN DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND CURDATE()',
            ['status' => 'posted']
        );

        $monthly = $this->singleValue(
            'SELECT COALESCE(SUM(amount_paid), 0) AS amount FROM payments WHERE status = :status AND DATE_FORMAT(paid_at, "%Y-%m") = DATE_FORMAT(CURDATE(), "%Y-%m")',
            ['status' => 'posted']
        );

        $yearly = $this->singleValue(
            'SELECT COALESCE(SUM(amount_paid), 0) AS amount FROM payments WHERE status = :status AND YEAR(paid_at) = YEAR(CURDATE())',
            ['status' => 'posted']
        );

        $paidBills = $this->singleValue('SELECT COUNT(*) AS amount FROM bills WHERE status = :status', ['status' => 'paid']);
        $unpaidBills = $this->singleValue('SELECT COUNT(*) AS amount FROM bills WHERE status IN ("unpaid", "partial")', []);
        $terminatedSubscribers = $this->singleValue(
            'SELECT COUNT(*) AS amount FROM subscribers WHERE status = :status',
            ['status' => 'terminated']
        );
        $totalSubscribers = $this->singleValue('SELECT COUNT(*) AS amount FROM subscribers', []);
        $newSubscribers = $this->singleValue(
            'SELECT COUNT(*) AS amount FROM subscribers WHERE subscriber_type = :subscriber_type',
            ['subscriber_type' => 'new_subscriber']
        );
        $regularSubscribers = $this->singleValue(
            'SELECT COUNT(*) AS amount FROM subscribers WHERE subscriber_type = :subscriber_type',
            ['subscriber_type' => 'regular']
        );

        return [
            'daily_income' => $daily,
            'weekly_income' => $weekly,
            'monthly_income' => $monthly,
            'yearly_income' => $yearly,
            'total_subscribers' => $totalSubscribers,
            'new_subscribers' => $newSubscribers,
            'regular_subscribers' => $regularSubscribers,
            'paid_bills' => $paidBills,
            'unpaid_bills' => $unpaidBills,
            'terminated_subscribers' => $terminatedSubscribers,
        ];
    }

    public function revenueTrend(int $months = 6): array
    {
        $months = max(3, min(12, $months));
        $startMonth = (new DateTimeImmutable('first day of this month'))->modify('-' . ($months - 1) . ' months');

        $stmt = $this->db->prepare(
            'SELECT DATE_FORMAT(paid_at, "%Y-%m") AS month_key, COALESCE(SUM(amount_paid), 0) AS total
             FROM payments
             WHERE status = :status AND paid_at >= :start_date
             GROUP BY DATE_FORMAT(paid_at, "%Y-%m")
             ORDER BY month_key ASC'
        );
        $stmt->execute([
            'status' => 'posted',
            'start_date' => $startMonth->format('Y-m-01 00:00:00'),
        ]);

        $rows = $stmt->fetchAll() ?: [];
        $indexedTotals = [];

        foreach ($rows as $row) {
            $key = (string) ($row['month_key'] ?? '');
            if ($key === '') {
                continue;
            }

            $indexedTotals[$key] = (float) ($row['total'] ?? 0);
        }

        $trend = [];
        for ($offset = 0; $offset < $months; $offset++) {
            $month = $startMonth->modify('+' . $offset . ' months');
            $key = $month->format('Y-m');

            $trend[] = [
                'key' => $key,
                'label' => $month->format('M'),
                'full_label' => $month->format('M Y'),
                'total' => (float) ($indexedTotals[$key] ?? 0),
            ];
        }

        return $trend;
    }

    public function recentSubscribers(int $limit = 6): array
    {
        $limit = max(1, min(12, $limit));

        $stmt = $this->db->query(
            'SELECT id, account_number, first_name, last_name, status, created_at
             FROM subscribers
             ORDER BY created_at DESC
             LIMIT ' . (int) $limit
        );

        $rows = $stmt->fetchAll() ?: [];
        $recent = [];

        foreach ($rows as $row) {
            $recent[] = [
                'id' => (int) ($row['id'] ?? 0),
                'account_number' => (string) ($row['account_number'] ?? ''),
                'first_name' => (string) ($row['first_name'] ?? ''),
                'last_name' => (string) ($row['last_name'] ?? ''),
                'status' => (string) ($row['status'] ?? 'active'),
                'created_at' => (string) ($row['created_at'] ?? ''),
            ];
        }

        return $recent;
    }

    private function singleValue(string $sql, array $params): float
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();

        return (float) ($row['amount'] ?? 0);
    }
}
