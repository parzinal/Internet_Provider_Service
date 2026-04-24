<?php

declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    public static function token(): string
    {
        $key = (string) config('security.csrf.key', '_csrf_token');
        $token = Session::get($key);

        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            Session::put($key, $token);
        }

        return $token;
    }

    public static function field(): string
    {
        $field = (string) config('security.csrf.field', '_token');
        return '<input type="hidden" name="' . e($field) . '" value="' . e(self::token()) . '">';
    }

    public static function validate(?string $providedToken): bool
    {
        $key = (string) config('security.csrf.key', '_csrf_token');
        $storedToken = Session::get($key);

        if (!is_string($providedToken) || !is_string($storedToken)) {
            return false;
        }

        return hash_equals($storedToken, $providedToken);
    }
}
