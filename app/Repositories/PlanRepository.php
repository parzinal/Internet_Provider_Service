<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class PlanRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function all(): array
    {
        $stmt = $this->db->query(
            'SELECT id, name, monthly_fee, description, is_active, display_order, created_at, updated_at FROM plans ORDER BY display_order ASC, name ASC'
        );

        $rows = $stmt->fetchAll();
        return is_array($rows) ? $rows : [];
    }

    public function active(): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, name, monthly_fee, description, is_active, display_order, created_at, updated_at FROM plans WHERE is_active = 1 ORDER BY display_order ASC, name ASC'
        );
        $stmt->execute();

        $rows = $stmt->fetchAll();
        return is_array($rows) ? $rows : [];
    }

    public function findMonthlyFeeByName(string $name): ?float
    {
        $stmt = $this->db->prepare('SELECT monthly_fee FROM plans WHERE name = :name LIMIT 1');
        $stmt->execute(['name' => $name]);
        $row = $stmt->fetch();

        if (!is_array($row) || !array_key_exists('monthly_fee', $row)) {
            return null;
        }

        return (float) $row['monthly_fee'];
    }

    public function nextDisplayOrder(): int
    {
        $stmt = $this->db->query('SELECT COALESCE(MAX(display_order), 0) AS max_display_order FROM plans');
        $row = $stmt->fetch();

        if (!is_array($row)) {
            return 1;
        }

        $max = (int) ($row['max_display_order'] ?? 0);
        return max(1, $max + 1);
    }

    public function existsByName(string $name, ?int $excludeId = null): bool
    {
        $sql = 'SELECT id FROM plans WHERE name = :name';
        $params = ['name' => $name];

        if ($excludeId !== null) {
            $sql .= ' AND id <> :exclude_id';
            $params['exclude_id'] = $excludeId;
        }

        $sql .= ' LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (bool) $stmt->fetch();
    }

    public function create(array $payload): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO plans (name, monthly_fee, description, is_active, display_order, created_at, updated_at) VALUES (:name, :monthly_fee, :description, :is_active, :display_order, NOW(), NOW())'
        );

        $stmt->execute([
            'name' => $payload['name'],
            'monthly_fee' => $payload['monthly_fee'],
            'description' => $payload['description'],
            'is_active' => $payload['is_active'],
            'display_order' => $payload['display_order'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function update(int $planId, array $payload): void
    {
        $stmt = $this->db->prepare(
            'UPDATE plans SET name = :name, monthly_fee = :monthly_fee, description = :description, is_active = :is_active, display_order = :display_order, updated_at = NOW() WHERE id = :id'
        );

        $stmt->execute([
            'id' => $planId,
            'name' => $payload['name'],
            'monthly_fee' => $payload['monthly_fee'],
            'description' => $payload['description'],
            'is_active' => $payload['is_active'],
            'display_order' => $payload['display_order'],
        ]);
    }
}
