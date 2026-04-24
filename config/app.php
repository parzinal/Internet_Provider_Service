<?php

declare(strict_types=1);

return [
    'name' => (string) env('APP_NAME', 'Subscriber Billing System'),
    'env' => (string) env('APP_ENV', 'production'),
    'debug' => filter_var((string) env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOL),
    'url' => (string) env('APP_URL', 'http://localhost'),
    'timezone' => (string) env('APP_TIMEZONE', 'UTC'),
    'key' => (string) env('APP_KEY', ''),
];
