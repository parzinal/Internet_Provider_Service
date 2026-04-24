<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class LoginRateLimitRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function findByKeyHash(string $keyHash): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, scope_key_hash, scope_type, scope_value, attempts, window_started_at, blocked_until, exceed_count, updated_at FROM login_rate_limits WHERE scope_key_hash = :scope_key_hash LIMIT 1'
        );
        $stmt->execute(['scope_key_hash' => $keyHash]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public function createScope(string $keyHash, string $scopeType, string $scopeValue, int $attempts, string $windowStartedAt): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO login_rate_limits (scope_key_hash, scope_type, scope_value, attempts, window_started_at, blocked_until, exceed_count, created_at, updated_at) VALUES (:scope_key_hash, :scope_type, :scope_value, :attempts, :window_started_at, NULL, 0, NOW(), NOW())'
        );
        $stmt->execute([
            'scope_key_hash' => $keyHash,
            'scope_type' => $scopeType,
            'scope_value' => $scopeValue,
            'attempts' => $attempts,
            'window_started_at' => $windowStartedAt,
        ]);
    }

    public function updateScopeState(
        int $id,
        int $attempts,
        string $windowStartedAt,
        ?string $blockedUntil,
        int $exceedCount
    ): void {
        $stmt = $this->db->prepare(
            'UPDATE login_rate_limits SET attempts = :attempts, window_started_at = :window_started_at, blocked_until = :blocked_until, exceed_count = :exceed_count, updated_at = NOW() WHERE id = :id'
        );
        $stmt->execute([
            'attempts' => $attempts,
            'window_started_at' => $windowStartedAt,
            'blocked_until' => $blockedUntil,
            'exceed_count' => $exceedCount,
            'id' => $id,
        ]);
    }

    public function deleteByKeyHash(string $keyHash): void
    {
        $stmt = $this->db->prepare('DELETE FROM login_rate_limits WHERE scope_key_hash = :scope_key_hash');
        $stmt->execute(['scope_key_hash' => $keyHash]);
    }
}
