<?php

declare(strict_types=1);

namespace App\Core;

final class SecurityHeaders
{
    public static function apply(array $headers): void
    {
        foreach ($headers as $name => $value) {
            header((string) $name . ': ' . (string) $value);
        }
    }
}
