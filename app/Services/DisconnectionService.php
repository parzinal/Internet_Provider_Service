<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;

final class DisconnectionService
{
    private PDO $db;
    private AuditService $audit;

    public function __construct()
    {
        $this->db = Database::connection();
        $this->audit = new AuditService();
    }

    public function processOverdueDisconnects(?int $actorUserId = null): int
    {
        $sql = <<<SQL
            SELECT b.subscriber_id, COUNT(*) AS unpaid_months
            FROM bills b
            INNER JOIN subscribers s ON s.id = b.subscriber_id
            WHERE b.status IN ('unpaid', 'partial')
                            AND s.status IN ('active', 'reactivated', 'reactivation')
            GROUP BY b.subscriber_id
            HAVING COUNT(*) >= 2
        SQL;

        $rows = $this->db->query($sql)->fetchAll();
        if (!is_array($rows)) {
            return 0;
        }

        $count = 0;
        foreach ($rows as $row) {
            $subscriberId = (int) $row['subscriber_id'];
            $unpaidMonths = (int) $row['unpaid_months'];

            $this->db->beginTransaction();
            try {
                $updateSubscriber = $this->db->prepare(
                    "UPDATE subscribers SET status = 'for_reactivation', updated_at = NOW() WHERE id = :subscriber_id"
                );
                $updateSubscriber->execute(['subscriber_id' => $subscriberId]);

                $insertEvent = $this->db->prepare(
                    'INSERT INTO disconnection_events (subscriber_id, triggered_by, bill_count_overdue, disconnected_at, created_at) VALUES (:subscriber_id, :triggered_by, :bill_count_overdue, NOW(), NOW())'
                );
                $insertEvent->execute([
                    'subscriber_id' => $subscriberId,
                    'triggered_by' => $actorUserId,
                    'bill_count_overdue' => $unpaidMonths,
                ]);

                $eventId = (int) $this->db->lastInsertId();

                $this->audit->log(
                    'subscriber.disconnected',
                    'disconnection_event',
                    $eventId,
                    [
                        'subscriber_id' => $subscriberId,
                        'unpaid_months' => $unpaidMonths,
                    ],
                    $actorUserId
                );

                $this->db->commit();
                $count++;
            } catch (\Throwable $exception) {
                $this->db->rollBack();
                throw $exception;
            }
        }

        return $count;
    }

    public function reactivate(int $subscriberId, float $percentage, int $actorUserId): array
    {
        $stmt = $this->db->prepare(
            "SELECT COALESCE(SUM(total_amount + penalty_amount), 0) AS due_total
             FROM bills
             WHERE subscriber_id = :subscriber_id AND status IN ('unpaid', 'partial')"
        );
        $stmt->execute(['subscriber_id' => $subscriberId]);
        $row = $stmt->fetch();

        $dueTotal = (float) ($row['due_total'] ?? 0);
        $reactivationFee = round($dueTotal * ($percentage / 100), 2);

        $this->db->beginTransaction();
        try {
            $updateSubscriber = $this->db->prepare(
                "UPDATE subscribers SET status = 'active', updated_at = NOW() WHERE id = :subscriber_id"
            );
            $updateSubscriber->execute(['subscriber_id' => $subscriberId]);

            $insertEvent = $this->db->prepare(
                'INSERT INTO disconnection_events (subscriber_id, triggered_by, bill_count_overdue, reactivation_fee_rate, reactivation_fee_amount, reactivated_at, reactivated_by, created_at) VALUES (:subscriber_id, NULL, 0, :reactivation_fee_rate, :reactivation_fee_amount, NOW(), :reactivated_by, NOW())'
            );
            $insertEvent->execute([
                'subscriber_id' => $subscriberId,
                'reactivation_fee_rate' => $percentage,
                'reactivation_fee_amount' => $reactivationFee,
                'reactivated_by' => $actorUserId,
            ]);

            $eventId = (int) $this->db->lastInsertId();

            $this->audit->log(
                'subscriber.reactivated',
                'disconnection_event',
                $eventId,
                [
                    'subscriber_id' => $subscriberId,
                    'due_total' => $dueTotal,
                    'reactivation_fee_rate' => $percentage,
                    'reactivation_fee_amount' => $reactivationFee,
                ],
                $actorUserId
            );

            $this->db->commit();

            return [
                'due_total' => $dueTotal,
                'reactivation_fee' => $reactivationFee,
                'total_required' => $dueTotal + $reactivationFee,
            ];
        } catch (\Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }
    }
}
