<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Request;
use PDO;

final class AuditService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function log(
        string $eventType,
        string $entityType,
        ?int $entityId,
        array $payload,
        ?int $userId = null,
        ?Request $request = null
    ): void {
        if (!(bool) config('audit.enabled', true)) {
            return;
        }

        $redactedPayload = $this->redactSensitiveFields($payload);
        $stmt = $this->db->prepare(
            'INSERT INTO audit_logs (user_id, event_type, entity_type, entity_id, ip_address, user_agent, payload_json, created_at) VALUES (:user_id, :event_type, :entity_type, :entity_id, :ip_address, :user_agent, :payload_json, NOW())'
        );

        $stmt->execute([
            'user_id' => $userId,
            'event_type' => $eventType,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'ip_address' => $request?->ip() ?? 'system',
            'user_agent' => $request?->userAgent() ?? 'system',
            'payload_json' => json_encode($redactedPayload, JSON_THROW_ON_ERROR),
        ]);
    }

    private function redactSensitiveFields(array $payload): array
    {
        $redactedFields = (array) config('audit.redacted_fields', []);
        foreach ($redactedFields as $field) {
            if (array_key_exists($field, $payload)) {
                $payload[$field] = '[REDACTED]';
            }
        }

        return $payload;
    }
}
