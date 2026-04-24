<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Request;
use App\Core\Session;
use App\Repositories\UserRepository;
use DateTimeImmutable;

final class AuthService
{
    private UserRepository $users;
    private AuditService $audit;

    public function __construct()
    {
        $this->users = new UserRepository();
        $this->audit = new AuditService();
    }

    public function attemptLogin(string $email, string $password, Request $request): bool
    {
        $user = $this->users->findForAuthByEmail($email);
        if ($user === null) {
            $this->audit->log('auth.login_failed', 'user', null, ['email' => $email, 'reason' => 'not_found'], null, $request);
            return false;
        }

        if ((int) $user['is_active'] !== 1) {
            $this->audit->log('auth.login_failed', 'user', (int) $user['id'], ['reason' => 'inactive'], null, $request);
            return false;
        }

        if (!empty($user['locked_until'])) {
            $lockedUntil = new DateTimeImmutable((string) $user['locked_until']);
            if ($lockedUntil > new DateTimeImmutable()) {
                $this->audit->log('auth.login_failed', 'user', (int) $user['id'], ['reason' => 'locked'], null, $request);
                return false;
            }
        }

        if (!password_verify($password, (string) $user['password_hash'])) {
            $this->users->incrementFailedAttempts(
                (int) $user['id'],
                (int) config('security.auth.max_attempts', 5),
                (int) config('security.auth.lockout_minutes', 15)
            );

            $this->audit->log('auth.login_failed', 'user', (int) $user['id'], ['reason' => 'wrong_password'], null, $request);
            return false;
        }

        $this->users->resetFailedAttempts((int) $user['id']);
        $this->users->updateLastLogin((int) $user['id']);
        $role = strtolower((string) ($user['role'] ?? ''));

        Session::regenerate();
        Session::put('auth.user_id', (int) $user['id']);
        Session::put('auth.user_name', (string) $user['full_name']);
        Session::put('auth.role', $role);
        Session::put('auth.last_activity', time());

        $this->audit->log('auth.login_success', 'user', (int) $user['id'], ['email' => $email], (int) $user['id'], $request);

        return true;
    }

    public function logout(?Request $request = null): void
    {
        $userId = Session::get('auth.user_id');
        if (is_int($userId)) {
            $this->audit->log('auth.logout', 'user', $userId, [], $userId, $request);
        }

        Session::destroy();
    }

    public function currentUserId(): ?int
    {
        $userId = Session::get('auth.user_id');
        if (is_int($userId)) {
            return $userId;
        }

        if (is_string($userId) && ctype_digit($userId)) {
            return (int) $userId;
        }

        return null;
    }
}
