<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class SystemSettingRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /** @return array<string, string> */
    public function getByKeys(array $keys): array
    {
        $normalizedKeys = [];

        foreach ($keys as $key) {
            if (!is_string($key)) {
                continue;
            }

            $trimmedKey = trim($key);
            if ($trimmedKey === '') {
                continue;
            }

            $normalizedKeys[$trimmedKey] = $trimmedKey;
        }

        if ($normalizedKeys === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($normalizedKeys), '?'));
        $sql = 'SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN (' . $placeholders . ')';

        $stmt = $this->db->prepare($sql);
        $stmt->execute(array_values($normalizedKeys));
        $rows = $stmt->fetchAll();

        if (!is_array($rows) || $rows === []) {
            return [];
        }

        $result = [];

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $settingKey = trim((string) ($row['setting_key'] ?? ''));
            if ($settingKey === '') {
                continue;
            }

            $result[$settingKey] = (string) ($row['setting_value'] ?? '');
        }

        return $result;
    }

    /** @param array<string, string> $settings */
    public function upsertMany(array $settings, ?int $updatedBy): void
    {
        if ($settings === []) {
            return;
        }

        $sql = <<<'SQL'
            INSERT INTO system_settings (setting_key, setting_value, updated_by, created_at, updated_at)
            VALUES (:setting_key, :setting_value, :updated_by, NOW(), NOW())
            ON DUPLICATE KEY UPDATE
                setting_value = VALUES(setting_value),
                updated_by = VALUES(updated_by),
                updated_at = NOW()
        SQL;

        $stmt = $this->db->prepare($sql);

        $startedTransaction = false;
        if (!$this->db->inTransaction()) {
            $this->db->beginTransaction();
            $startedTransaction = true;
        }

        try {
            foreach ($settings as $key => $value) {
                $settingKey = trim((string) $key);
                if ($settingKey === '') {
                    continue;
                }

                $stmt->execute([
                    'setting_key' => $settingKey,
                    'setting_value' => (string) $value,
                    'updated_by' => $updatedBy,
                ]);
            }

            if ($startedTransaction) {
                $this->db->commit();
            }
        } catch (\Throwable $exception) {
            if ($startedTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $exception;
        }
    }
}
