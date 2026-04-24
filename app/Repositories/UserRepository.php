<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class UserRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function findForAuthByEmail(string $email): ?array
    {
        $sql = <<<SQL
            SELECT
                u.id,
                u.full_name,
                u.email,
                u.password_hash,
                u.is_active,
                u.failed_attempts,
                u.locked_until,
                r.name AS role
            FROM users u
            LEFT JOIN user_roles ur ON ur.user_id = u.id
            LEFT JOIN roles r ON r.id = ur.role_id
            WHERE u.email = :email
            LIMIT 1
        SQL;

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public function findById(int $userId): ?array
    {
        $sql = <<<SQL
            SELECT
                u.id,
                u.full_name,
                u.email,
                u.is_active,
                r.name AS role
            FROM users u
            LEFT JOIN user_roles ur ON ur.user_id = u.id
            LEFT JOIN roles r ON r.id = ur.role_id
            WHERE u.id = :user_id
            LIMIT 1
        SQL;

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public function incrementFailedAttempts(int $userId, int $maxAttempts, int $lockoutMinutes): void
    {
        $sql = <<<SQL
            UPDATE users
            SET
                failed_attempts = failed_attempts + 1,
                locked_until = CASE
                    WHEN failed_attempts + 1 >= :max_attempts THEN DATE_ADD(NOW(), INTERVAL :lockout_minutes MINUTE)
                    ELSE locked_until
                END,
                updated_at = NOW()
            WHERE id = :user_id
        SQL;

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'max_attempts' => $maxAttempts,
            'lockout_minutes' => $lockoutMinutes,
            'user_id' => $userId,
        ]);
    }

    public function resetFailedAttempts(int $userId): void
    {
        $stmt = $this->db->prepare(
            'UPDATE users SET failed_attempts = 0, locked_until = NULL, updated_at = NOW() WHERE id = :user_id'
        );
        $stmt->execute(['user_id' => $userId]);
    }

    public function updateLastLogin(int $userId): void
    {
        $stmt = $this->db->prepare('UPDATE users SET last_login_at = NOW(), updated_at = NOW() WHERE id = :user_id');
        $stmt->execute(['user_id' => $userId]);
    }

    public function emailExists(string $email): bool
    {
        $stmt = $this->db->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);

        return (bool) $stmt->fetch();
    }

    public function emailExistsForOtherUser(string $email, int $userId): bool
    {
        $stmt = $this->db->prepare('SELECT id FROM users WHERE email = :email AND id <> :user_id LIMIT 1');
        $stmt->execute([
            'email' => $email,
            'user_id' => $userId,
        ]);

        return (bool) $stmt->fetch();
    }

    public function findRoleIdByName(string $roleName): ?int
    {
        $stmt = $this->db->prepare('SELECT id FROM roles WHERE name = :name LIMIT 1');
        $stmt->execute(['name' => $roleName]);
        $row = $stmt->fetch();

        if (!is_array($row) || !array_key_exists('id', $row)) {
            return null;
        }

        return (int) $row['id'];
    }

    public function createUser(array $payload): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (full_name, email, password_hash, is_active, failed_attempts, locked_until, created_at, updated_at) VALUES (:full_name, :email, :password_hash, :is_active, 0, NULL, NOW(), NOW())'
        );

        $stmt->execute([
            'full_name' => $payload['full_name'],
            'email' => $payload['email'],
            'password_hash' => $payload['password_hash'],
            'is_active' => $payload['is_active'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function assignRole(int $userId, int $roleId): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO user_roles (user_id, role_id, created_at) VALUES (:user_id, :role_id, NOW()) ON DUPLICATE KEY UPDATE role_id = VALUES(role_id)'
        );
        $stmt->execute([
            'user_id' => $userId,
            'role_id' => $roleId,
        ]);
    }

    public function listStaffAccounts(): array
    {
        $sql = <<<SQL
            SELECT
                u.id,
                u.full_name,
                u.email,
                u.is_active,
                u.last_login_at,
                u.created_at,
                r.name AS role
            FROM users u
            INNER JOIN user_roles ur ON ur.user_id = u.id
            INNER JOIN roles r ON r.id = ur.role_id
            WHERE r.name IN ('supervisor', 'front_desk')
            ORDER BY u.id DESC
        SQL;

        $rows = $this->db->query($sql)->fetchAll();

        return is_array($rows) ? $rows : [];
    }

    public function updateIdentity(int $userId, string $fullName, string $email): void
    {
        $stmt = $this->db->prepare(
            'UPDATE users SET full_name = :full_name, email = :email, updated_at = NOW() WHERE id = :user_id'
        );

        $stmt->execute([
            'full_name' => $fullName,
            'email' => $email,
            'user_id' => $userId,
        ]);
    }

    public function findPasswordHashById(int $userId): ?string
    {
        $stmt = $this->db->prepare('SELECT password_hash FROM users WHERE id = :user_id LIMIT 1');
        $stmt->execute(['user_id' => $userId]);
        $row = $stmt->fetch();

        if (!is_array($row)) {
            return null;
        }

        $hash = (string) ($row['password_hash'] ?? '');
        return $hash !== '' ? $hash : null;
    }

    public function updatePasswordHash(int $userId, string $passwordHash): void
    {
        $stmt = $this->db->prepare('UPDATE users SET password_hash = :password_hash, updated_at = NOW() WHERE id = :user_id');
        $stmt->execute([
            'password_hash' => $passwordHash,
            'user_id' => $userId,
        ]);
    }
}
