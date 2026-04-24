<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Repositories\UserRepository;
use RuntimeException;

final class UserManagementService
{
    private const ALLOWED_ROLES = ['supervisor', 'front_desk'];

    private UserRepository $users;
    private AuditService $audit;

    public function __construct()
    {
        $this->users = new UserRepository();
        $this->audit = new AuditService();
    }

    public function listStaffAccounts(): array
    {
        return $this->users->listStaffAccounts();
    }

    public function createStaffAccount(array $payload, int $actorUserId): int
    {
        $role = (string) ($payload['role'] ?? '');
        if (!in_array($role, self::ALLOWED_ROLES, true)) {
            throw new RuntimeException('Invalid role for staff account.');
        }

        $email = strtolower(trim((string) ($payload['email'] ?? '')));
        if ($this->users->emailExists($email)) {
            throw new RuntimeException('Email is already in use.');
        }

        $roleId = $this->users->findRoleIdByName($role);
        if ($roleId === null) {
            throw new RuntimeException('Role not found. Please run role seeders.');
        }

        $passwordHash = password_hash((string) ($payload['password'] ?? ''), PASSWORD_ARGON2ID);
        if (!is_string($passwordHash) || $passwordHash === '') {
            throw new RuntimeException('Failed to hash password.');
        }

        $db = Database::connection();
        $db->beginTransaction();

        try {
            $userId = $this->users->createUser([
                'full_name' => (string) ($payload['full_name'] ?? ''),
                'email' => $email,
                'password_hash' => $passwordHash,
                'is_active' => (int) ($payload['is_active'] ?? 1),
            ]);

            $this->users->assignRole($userId, $roleId);

            $this->audit->log(
                'user.created',
                'user',
                $userId,
                [
                    'email' => $email,
                    'role' => $role,
                    'is_active' => (int) ($payload['is_active'] ?? 1),
                ],
                $actorUserId
            );

            $db->commit();

            return $userId;
        } catch (\Throwable $exception) {
            $db->rollBack();
            throw $exception;
        }
    }

    public function getAccountProfile(int $userId): ?array
    {
        return $this->users->findById($userId);
    }

    public function updateOwnProfile(int $userId, array $payload, int $actorUserId): void
    {
        $fullName = trim((string) ($payload['full_name'] ?? ''));
        $email = strtolower(trim((string) ($payload['email'] ?? '')));

        if ($fullName === '' || mb_strlen($fullName) > 120) {
            throw new RuntimeException('Full name is required and must be at most 120 characters.');
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 120) {
            throw new RuntimeException('A valid email is required and must be at most 120 characters.');
        }

        if ($this->users->emailExistsForOtherUser($email, $userId)) {
            throw new RuntimeException('Email is already in use by another account.');
        }

        $this->users->updateIdentity($userId, $fullName, $email);

        $this->audit->log(
            'user.profile_updated',
            'user',
            $userId,
            [
                'email' => $email,
                'full_name' => $fullName,
            ],
            $actorUserId
        );
    }

    public function updateOwnPassword(int $userId, string $currentPassword, string $newPassword, int $actorUserId): void
    {
        $storedHash = $this->users->findPasswordHashById($userId);
        if ($storedHash === null || !password_verify($currentPassword, $storedHash)) {
            throw new RuntimeException('Current password is incorrect.');
        }

        if (mb_strlen($newPassword) < 8) {
            throw new RuntimeException('New password must be at least 8 characters.');
        }

        if (password_verify($newPassword, $storedHash)) {
            throw new RuntimeException('New password must be different from the current password.');
        }

        $passwordHash = password_hash($newPassword, PASSWORD_ARGON2ID);
        if (!is_string($passwordHash) || $passwordHash === '') {
            throw new RuntimeException('Failed to hash new password.');
        }

        $this->users->updatePasswordHash($userId, $passwordHash);

        $this->audit->log(
            'user.password_changed',
            'user',
            $userId,
            [],
            $actorUserId
        );
    }
}
