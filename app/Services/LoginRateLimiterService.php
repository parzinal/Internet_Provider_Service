<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\LoginRateLimitRepository;
use DateTimeImmutable;

final class LoginRateLimiterService
{
    private LoginRateLimitRepository $rateLimits;

    public function __construct()
    {
        $this->rateLimits = new LoginRateLimitRepository();
    }

    /** @return array{blocked: bool, retry_after_seconds: int} */
    public function checkLoginAttempt(string $ipAddress, string $email): array
    {
        if (!(bool) config('security.auth.rate_limit.enabled', true)) {
            return ['blocked' => false, 'retry_after_seconds' => 0];
        }

        try {
            $safeIp = $this->normalizeIp($ipAddress);
            $safeEmail = $this->normalizeEmail($email);

            $ipResult = $this->checkScope('ip', $safeIp);
            if ($ipResult['blocked']) {
                return $ipResult;
            }

            if ($safeEmail === '') {
                return ['blocked' => false, 'retry_after_seconds' => 0];
            }

            $ipEmailResult = $this->checkScope('ip_email', $safeIp . '|' . $safeEmail);
            if ($ipEmailResult['blocked']) {
                return $ipEmailResult;
            }
        } catch (\Throwable) {
            return ['blocked' => false, 'retry_after_seconds' => 0];
        }

        return ['blocked' => false, 'retry_after_seconds' => 0];
    }

    /** @return array{blocked: bool, retry_after_seconds: int} */
    public function registerFailedAttempt(string $ipAddress, string $email): array
    {
        if (!(bool) config('security.auth.rate_limit.enabled', true)) {
            return ['blocked' => false, 'retry_after_seconds' => 0];
        }

        try {
            $safeIp = $this->normalizeIp($ipAddress);
            $safeEmail = $this->normalizeEmail($email);

            $results = [];
            $results[] = $this->consumeFailureForScope('ip', $safeIp);

            if ($safeEmail !== '') {
                $results[] = $this->consumeFailureForScope('ip_email', $safeIp . '|' . $safeEmail);
            }

            $maxRetry = 0;
            foreach ($results as $result) {
                if (!$result['blocked']) {
                    continue;
                }

                $maxRetry = max($maxRetry, (int) $result['retry_after_seconds']);
            }

            if ($maxRetry > 0) {
                return ['blocked' => true, 'retry_after_seconds' => $maxRetry];
            }

            return ['blocked' => false, 'retry_after_seconds' => 0];
        } catch (\Throwable) {
            return ['blocked' => false, 'retry_after_seconds' => 0];
        }
    }

    public function clearLoginAttempts(string $ipAddress, string $email): void
    {
        if (!(bool) config('security.auth.rate_limit.enabled', true)) {
            return;
        }

        try {
            $safeIp = $this->normalizeIp($ipAddress);
            $safeEmail = $this->normalizeEmail($email);

            if ($safeEmail === '') {
                return;
            }

            $scopeKey = $safeIp . '|' . $safeEmail;
            $scopeKeyHash = $this->scopeKeyHash('ip_email', $scopeKey);
            $this->rateLimits->deleteByKeyHash($scopeKeyHash);
        } catch (\Throwable) {
            return;
        }
    }

    /** @return array{blocked: bool, retry_after_seconds: int} */
    private function checkScope(string $scopeType, string $scopeKey): array
    {
        $scopeKeyHash = $this->scopeKeyHash($scopeType, $scopeKey);
        $row = $this->rateLimits->findByKeyHash($scopeKeyHash);

        if ($row === null) {
            return ['blocked' => false, 'retry_after_seconds' => 0];
        }

        $retryAfter = $this->retryAfterSeconds((string) ($row['blocked_until'] ?? ''));

        if ($retryAfter > 0) {
            return ['blocked' => true, 'retry_after_seconds' => $retryAfter];
        }

        return ['blocked' => false, 'retry_after_seconds' => 0];
    }

    /** @return array{blocked: bool, retry_after_seconds: int} */
    private function consumeFailureForScope(string $scopeType, string $scopeKey): array
    {
        $scopePolicy = $this->scopePolicy($scopeType);
        $maxAttempts = (int) ($scopePolicy['max_attempts'] ?? 1);
        $windowSeconds = max(60, (int) ($scopePolicy['window_minutes'] ?? 1) * 60);
        $backoffMinutes = $this->backoffMinutes();

        $now = new DateTimeImmutable('now');
        $nowSql = $now->format('Y-m-d H:i:s');

        $scopeKeyHash = $this->scopeKeyHash($scopeType, $scopeKey);
        $row = $this->rateLimits->findByKeyHash($scopeKeyHash);

        if ($row === null) {
            $attempts = 1;
            $blockedUntil = null;
            $exceedCount = 0;

            if ($attempts >= $maxAttempts) {
                $exceedCount = 1;
                $blockedUntil = $this->resolveBlockedUntil($now, $backoffMinutes, $exceedCount);
                $attempts = 0;
            }

            $this->rateLimits->createScope($scopeKeyHash, $scopeType, $scopeKey, $attempts, $nowSql);

            if ($blockedUntil !== null) {
                $created = $this->rateLimits->findByKeyHash($scopeKeyHash);
                if ($created !== null) {
                    $this->rateLimits->updateScopeState(
                        (int) ($created['id'] ?? 0),
                        $attempts,
                        $nowSql,
                        $blockedUntil,
                        $exceedCount
                    );
                }

                return [
                    'blocked' => true,
                    'retry_after_seconds' => $this->retryAfterSeconds($blockedUntil),
                ];
            }

            return ['blocked' => false, 'retry_after_seconds' => 0];
        }

        $rowId = (int) ($row['id'] ?? 0);
        $attempts = max(0, (int) ($row['attempts'] ?? 0));
        $exceedCount = max(0, (int) ($row['exceed_count'] ?? 0));
        $windowStartedAtRaw = (string) ($row['window_started_at'] ?? '');
        $blockedUntilRaw = (string) ($row['blocked_until'] ?? '');

        $retryAfter = $this->retryAfterSeconds($blockedUntilRaw);
        if ($retryAfter > 0) {
            return ['blocked' => true, 'retry_after_seconds' => $retryAfter];
        }

        $windowStartedAt = $this->safeDateTime($windowStartedAtRaw, $now);
        if (($now->getTimestamp() - $windowStartedAt->getTimestamp()) >= $windowSeconds) {
            $attempts = 0;
            $windowStartedAt = $now;
        }

        $attempts++;

        $blockedUntil = null;
        if ($attempts >= $maxAttempts) {
            $exceedCount++;
            $blockedUntil = $this->resolveBlockedUntil($now, $backoffMinutes, $exceedCount);
            $attempts = 0;
            $windowStartedAt = $now;
        }

        $this->rateLimits->updateScopeState(
            $rowId,
            $attempts,
            $windowStartedAt->format('Y-m-d H:i:s'),
            $blockedUntil,
            $exceedCount
        );

        if ($blockedUntil !== null) {
            return [
                'blocked' => true,
                'retry_after_seconds' => $this->retryAfterSeconds($blockedUntil),
            ];
        }

        return ['blocked' => false, 'retry_after_seconds' => 0];
    }

    /** @return array{max_attempts: int, window_minutes: int} */
    private function scopePolicy(string $scopeType): array
    {
        $configPath = $scopeType === 'ip'
            ? 'security.auth.rate_limit.ip'
            : 'security.auth.rate_limit.ip_email';

        $policy = (array) config($configPath, []);

        return [
            'max_attempts' => max(1, (int) ($policy['max_attempts'] ?? 1)),
            'window_minutes' => max(1, (int) ($policy['window_minutes'] ?? 1)),
        ];
    }

    /** @return list<int> */
    private function backoffMinutes(): array
    {
        $raw = (array) config('security.auth.rate_limit.backoff_minutes', [5, 15, 60]);
        $normalized = [];

        foreach ($raw as $value) {
            $minutes = (int) $value;
            if ($minutes <= 0) {
                continue;
            }

            $normalized[] = $minutes;
        }

        return $normalized !== [] ? array_values($normalized) : [5, 15, 60];
    }

    private function resolveBlockedUntil(DateTimeImmutable $now, array $backoffMinutes, int $exceedCount): string
    {
        $lastIndex = max(count($backoffMinutes) - 1, 0);
        $targetIndex = min(max($exceedCount - 1, 0), $lastIndex);
        $minutes = $backoffMinutes[$targetIndex] ?? $backoffMinutes[$lastIndex];

        return $now->modify('+' . $minutes . ' minutes')->format('Y-m-d H:i:s');
    }

    private function retryAfterSeconds(string $blockedUntilRaw): int
    {
        $trimmed = trim($blockedUntilRaw);
        if ($trimmed === '') {
            return 0;
        }

        try {
            $blockedUntil = new DateTimeImmutable($trimmed);
            $seconds = $blockedUntil->getTimestamp() - time();
            return $seconds > 0 ? $seconds : 0;
        } catch (\Throwable) {
            return 0;
        }
    }

    private function safeDateTime(string $value, DateTimeImmutable $fallback): DateTimeImmutable
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            return $fallback;
        }

        try {
            return new DateTimeImmutable($trimmed);
        } catch (\Throwable) {
            return $fallback;
        }
    }

    private function normalizeIp(string $ipAddress): string
    {
        $trimmed = trim($ipAddress);
        return $trimmed !== '' ? $trimmed : '0.0.0.0';
    }

    private function normalizeEmail(string $email): string
    {
        return strtolower(trim($email));
    }

    private function scopeKeyHash(string $scopeType, string $scopeKey): string
    {
        return hash('sha256', $scopeType . '|' . $scopeKey);
    }
}
