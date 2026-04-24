<?php

declare(strict_types=1);

use App\Core\Config;
use App\Services\BrandingService;

if (!function_exists('base_path')) {
    function base_path(string $path = ''): string
    {
        $basePath = dirname(__DIR__);
        if ($path === '') {
            return $basePath;
        }

        return $basePath . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
    }
}

if (!function_exists('env')) {
    function env(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $_ENV)) {
            return $_ENV[$key];
        }

        $value = getenv($key);
        if ($value === false) {
            return $default;
        }

        return $value;
    }
}

if (!function_exists('config')) {
    function config(string $key, mixed $default = null): mixed
    {
        return Config::get($key, $default);
    }
}

if (!function_exists('e')) {
    function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('money')) {
    function money(float $value): string
    {
        return number_format($value, 2, '.', ',');
    }
}

if (!function_exists('app_branding')) {
    /** @return array{company_name: string, logo_path: string, logo_url: string} */
    function app_branding(): array
    {
        static $cachedBranding = null;

        if (is_array($cachedBranding)) {
            return $cachedBranding;
        }

        $fallback = [
            'company_name' => 'POWER CABLE INTERNET SERVICES',
            'logo_path' => '/assets/img/pcis-logo.jpg',
            'logo_url' => '/assets/img/pcis-logo.jpg',
        ];

        try {
            $branding = (new BrandingService())->get();
            $cachedBranding = [
                'company_name' => (string) ($branding['company_name'] ?? $fallback['company_name']),
                'logo_path' => (string) ($branding['logo_path'] ?? $fallback['logo_path']),
                'logo_url' => (string) ($branding['logo_url'] ?? $fallback['logo_url']),
            ];

            return $cachedBranding;
        } catch (\Throwable) {
            $cachedBranding = $fallback;
            return $cachedBranding;
        }
    }
}

if (!function_exists('app_company_name')) {
    function app_company_name(): string
    {
        $branding = app_branding();
        return (string) ($branding['company_name'] ?? 'POWER CABLE INTERNET SERVICES');
    }
}

if (!function_exists('app_company_logo_url')) {
    function app_company_logo_url(): string
    {
        $branding = app_branding();
        return (string) ($branding['logo_url'] ?? '/assets/img/pcis-logo.jpg');
    }
}
