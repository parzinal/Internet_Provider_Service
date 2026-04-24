<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class SubscriberRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function createSubscriber(array $payload): int
    {
        $sql = <<<SQL
            INSERT INTO subscribers (
                account_number,
                first_name,
                last_name,
                middle_name,
                status,
                subscriber_type,
                plan_name,
                id_type,
                id_photo_path,
                contact_number_enc,
                email_enc,
                address_enc,
                activated_at,
                created_at,
                updated_at
            ) VALUES (
                :account_number,
                :first_name,
                :last_name,
                :middle_name,
                :status,
                :subscriber_type,
                :plan_name,
                :id_type,
                :id_photo_path,
                :contact_number_enc,
                :email_enc,
                :address_enc,
                :activated_at,
                NOW(),
                NOW()
            )
        SQL;

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'account_number' => $payload['account_number'],
            'first_name' => $payload['first_name'],
            'last_name' => $payload['last_name'],
            'middle_name' => $payload['middle_name'],
            'status' => $payload['status'],
            'subscriber_type' => $payload['subscriber_type'],
            'plan_name' => $payload['plan_name'],
            'id_type' => $payload['id_type'],
            'id_photo_path' => $payload['id_photo_path'],
            'contact_number_enc' => $payload['contact_number_enc'],
            'email_enc' => $payload['email_enc'],
            'address_enc' => $payload['address_enc'],
            'activated_at' => $payload['activated_at'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function highestAccountNumberSequence(): int
    {
        $stmt = $this->db->query(
            "SELECT MAX(CAST(SUBSTRING(account_number, 5) AS UNSIGNED)) AS max_seq FROM subscribers WHERE account_number REGEXP '^SUB-[0-9]{4,}$'"
        );
        $row = $stmt->fetch();

        if (!is_array($row)) {
            return 0;
        }

        return max(0, (int) ($row['max_seq'] ?? 0));
    }

    public function accountNumberExists(string $accountNumber): bool
    {
        $stmt = $this->db->prepare('SELECT id FROM subscribers WHERE account_number = :account_number LIMIT 1');
        $stmt->execute(['account_number' => $accountNumber]);

        return (bool) $stmt->fetch();
    }

    public function createSubscription(array $payload): int
    {
        $sql = <<<SQL
            INSERT INTO subscriptions (
                subscriber_id,
                cable_fee,
                internet_fee,
                free_cable_meters,
                total_cable_meters,
                extra_meter_rate,
                modem_cost,
                misc_fee,
                due_day_override,
                created_at,
                updated_at
            ) VALUES (
                :subscriber_id,
                :cable_fee,
                :internet_fee,
                :free_cable_meters,
                :total_cable_meters,
                :extra_meter_rate,
                :modem_cost,
                :misc_fee,
                :due_day_override,
                NOW(),
                NOW()
            )
        SQL;

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'subscriber_id' => $payload['subscriber_id'],
            'cable_fee' => $payload['cable_fee'],
            'internet_fee' => $payload['internet_fee'],
            'free_cable_meters' => $payload['free_cable_meters'],
            'total_cable_meters' => $payload['total_cable_meters'],
            'extra_meter_rate' => $payload['extra_meter_rate'],
            'modem_cost' => $payload['modem_cost'],
            'misc_fee' => $payload['misc_fee'],
            'due_day_override' => $payload['due_day_override'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function search(array $filters): array
    {
        $where = [];
        $params = [];

        if (!empty($filters['name'])) {
            $where[] = '(s.first_name LIKE :name OR s.last_name LIKE :name)';
            $params['name'] = '%' . $filters['name'] . '%';
        }

        if (!empty($filters['status'])) {
            $where[] = 's.status = :status';
            $params['status'] = $filters['status'];
        }

        $sql = <<<SQL
            SELECT
                s.id,
                s.account_number,
                s.first_name,
                s.last_name,
                s.middle_name,
                s.status,
                s.subscriber_type,
                s.plan_name,
                s.id_type,
                s.id_photo_path,
                s.contact_number_enc,
                s.email_enc,
                s.address_enc,
                s.activated_at,
                sub.cable_fee,
                sub.internet_fee,
                sub.total_cable_meters,
                sub.free_cable_meters,
                sub.extra_meter_rate,
                sub.modem_cost,
                sub.misc_fee,
                sub.due_day_override
            FROM subscribers s
            LEFT JOIN subscriptions sub ON sub.subscriber_id = s.id
        SQL;

        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY s.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $rows = $stmt->fetchAll();
        return is_array($rows) ? $rows : [];
    }

    public function findWithSubscription(int $subscriberId): ?array
    {
        $sql = <<<SQL
            SELECT
                s.id,
                s.account_number,
                s.first_name,
                s.last_name,
                s.middle_name,
                s.status,
                s.subscriber_type,
                s.plan_name,
                s.id_type,
                s.id_photo_path,
                s.contact_number_enc,
                s.email_enc,
                s.address_enc,
                s.activated_at,
                s.created_at,
                sub.cable_fee,
                sub.internet_fee,
                sub.total_cable_meters,
                sub.free_cable_meters,
                sub.extra_meter_rate,
                sub.modem_cost,
                sub.misc_fee,
                sub.due_day_override
            FROM subscribers s
            LEFT JOIN subscriptions sub ON sub.subscriber_id = s.id
            WHERE s.id = :subscriber_id
            LIMIT 1
        SQL;

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['subscriber_id' => $subscriberId]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public function listPostedPaymentsBySubscriber(int $subscriberId, int $limit = 80): array
    {
        $limit = max(1, min(200, $limit));

        $sql = <<<SQL
            SELECT
                p.id,
                p.bill_id,
                p.amount_paid,
                p.paid_at,
                p.or_number,
                p.status,
                p.notes,
                b.billing_month
            FROM payments p
            LEFT JOIN bills b ON b.id = p.bill_id
            WHERE p.subscriber_id = :subscriber_id
              AND p.status = :status
            ORDER BY p.paid_at DESC, p.id DESC
            LIMIT {$limit}
        SQL;

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'subscriber_id' => $subscriberId,
            'status' => 'posted',
        ]);
        $rows = $stmt->fetchAll();

        return is_array($rows) ? $rows : [];
    }

    public function listOpenBillsBySubscriber(int $subscriberId, int $limit = 80): array
    {
        $limit = max(1, min(200, $limit));

        $sql = <<<SQL
            SELECT
                b.id,
                b.billing_month,
                b.due_date,
                b.status,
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
            LIMIT {$limit}
        SQL;

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'subscriber_id' => $subscriberId,
        ]);
        $rows = $stmt->fetchAll();

        return is_array($rows) ? $rows : [];
    }

    public function updateSubscriber(int $subscriberId, array $payload): void
    {
        $sql = <<<SQL
            UPDATE subscribers
            SET
                account_number = :account_number,
                first_name = :first_name,
                last_name = :last_name,
                middle_name = :middle_name,
                status = :status,
                plan_name = :plan_name,
                id_type = :id_type,
                id_photo_path = COALESCE(:id_photo_path, id_photo_path),
                contact_number_enc = :contact_number_enc,
                email_enc = :email_enc,
                address_enc = :address_enc,
                updated_at = NOW()
            WHERE id = :subscriber_id
        SQL;

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'subscriber_id' => $subscriberId,
            'account_number' => $payload['account_number'],
            'first_name' => $payload['first_name'],
            'last_name' => $payload['last_name'],
            'middle_name' => $payload['middle_name'],
            'status' => $payload['status'],
            'plan_name' => $payload['plan_name'],
            'id_type' => $payload['id_type'],
            'id_photo_path' => $payload['id_photo_path'],
            'contact_number_enc' => $payload['contact_number_enc'],
            'email_enc' => $payload['email_enc'],
            'address_enc' => $payload['address_enc'],
        ]);
    }

    public function updateSubscriptionBySubscriberId(int $subscriberId, array $payload): void
    {
        $sql = <<<SQL
            UPDATE subscriptions
            SET
                cable_fee = :cable_fee,
                internet_fee = :internet_fee,
                free_cable_meters = :free_cable_meters,
                total_cable_meters = :total_cable_meters,
                extra_meter_rate = :extra_meter_rate,
                modem_cost = :modem_cost,
                misc_fee = :misc_fee,
                due_day_override = :due_day_override,
                updated_at = NOW()
            WHERE subscriber_id = :subscriber_id
        SQL;

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'subscriber_id' => $subscriberId,
            'cable_fee' => $payload['cable_fee'],
            'internet_fee' => $payload['internet_fee'],
            'free_cable_meters' => $payload['free_cable_meters'],
            'total_cable_meters' => $payload['total_cable_meters'],
            'extra_meter_rate' => $payload['extra_meter_rate'],
            'modem_cost' => $payload['modem_cost'],
            'misc_fee' => $payload['misc_fee'],
            'due_day_override' => $payload['due_day_override'],
        ]);
    }

    public function deleteSubscriber(int $subscriberId): void
    {
        $stmt = $this->db->prepare('DELETE FROM subscribers WHERE id = :subscriber_id');
        $stmt->execute(['subscriber_id' => $subscriberId]);
    }

    public function updateSubscriberStatus(int $subscriberId, string $status): void
    {
        $stmt = $this->db->prepare('UPDATE subscribers SET status = :status, updated_at = NOW() WHERE id = :subscriber_id');
        $stmt->execute([
            'subscriber_id' => $subscriberId,
            'status' => $status,
        ]);
    }
}
