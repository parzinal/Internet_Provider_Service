<?php

declare(strict_types=1);

return [
    'session' => [
        'name' => (string) env('SESSION_NAME', 'icp_session'),
        'secure_cookie' => filter_var((string) env('SESSION_SECURE_COOKIE', 'false'), FILTER_VALIDATE_BOOL),
        'http_only' => true,
        'same_site' => (string) env('SESSION_SAME_SITE', 'Strict'),
        'lifetime_minutes' => (int) env('SESSION_LIFETIME_MINUTES', 120),
    ],
    'auth' => [
        'max_attempts' => (int) env('AUTH_MAX_ATTEMPTS', 5),
        'lockout_minutes' => (int) env('AUTH_LOCKOUT_MINUTES', 15),
        'rate_limit' => [
            'enabled' => filter_var((string) env('AUTH_RATE_LIMIT_ENABLED', 'true'), FILTER_VALIDATE_BOOL),
            'ip' => [
                'max_attempts' => (int) env('AUTH_RATE_LIMIT_IP_MAX_ATTEMPTS', 30),
                'window_minutes' => (int) env('AUTH_RATE_LIMIT_IP_WINDOW_MINUTES', 10),
            ],
            'ip_email' => [
                'max_attempts' => (int) env('AUTH_RATE_LIMIT_IP_EMAIL_MAX_ATTEMPTS', 5),
                'window_minutes' => (int) env('AUTH_RATE_LIMIT_IP_EMAIL_WINDOW_MINUTES', 10),
            ],
            'backoff_minutes' => [5, 15, 60],
        ],
    ],
    'csrf' => [
        'key' => '_csrf_token',
        'field' => '_token',
    ],
    'headers' => [
        'X-Frame-Options' => 'DENY',
        'X-Content-Type-Options' => 'nosniff',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'X-XSS-Protection' => '0',
        'Content-Security-Policy' => "default-src 'self'; style-src 'self' 'unsafe-inline'; script-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'",
    ],
];
