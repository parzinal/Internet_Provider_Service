<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\SystemSettingRepository;

final class BrandingService
{
    private const COMPANY_NAME_KEY = 'branding.company_name';
    private const LOGO_PATH_KEY = 'branding.logo_path';
    private const FALLBACK_COMPANY_NAME = 'POWER CABLE INTERNET SERVICES';
    private const FALLBACK_LOGO_PATH = '/assets/img/pcis-logo.jpg';

    private SystemSettingRepository $settings;
    private AuditService $audit;

    public function __construct()
    {
        $this->settings = new SystemSettingRepository();
        $this->audit = new AuditService();
    }

    /** @return array{company_name: string, logo_path: string, logo_url: string} */
    public function get(): array
    {
        $companyName = self::FALLBACK_COMPANY_NAME;
        $logoPath = self::FALLBACK_LOGO_PATH;

        try {
            $values = $this->settings->getByKeys([
                self::COMPANY_NAME_KEY,
                self::LOGO_PATH_KEY,
            ]);

            if (array_key_exists(self::COMPANY_NAME_KEY, $values)) {
                $candidateName = trim((string) $values[self::COMPANY_NAME_KEY]);
                if ($candidateName !== '') {
                    $companyName = $candidateName;
                }
            }

            if (array_key_exists(self::LOGO_PATH_KEY, $values)) {
                $candidatePath = $this->normalizeLogoPath((string) $values[self::LOGO_PATH_KEY]);
                if ($candidatePath !== '') {
                    $logoPath = $candidatePath;
                }
            }
        } catch (\Throwable) {
            // Fallback values ensure templates still render during migration/bootstrap issues.
        }

        return [
            'company_name' => $companyName,
            'logo_path' => $logoPath,
            'logo_url' => $this->logoUrlWithVersion($logoPath),
        ];
    }

    public function update(string $companyName, ?string $logoPath, int $actorUserId): void
    {
        $current = $this->get();
        $normalizedName = $this->normalizeCompanyName($companyName);
        $nextLogoPath = $logoPath === null
            ? (string) ($current['logo_path'] ?? self::FALLBACK_LOGO_PATH)
            : $this->normalizeLogoPath($logoPath);

        $updatedBy = $actorUserId > 0 ? $actorUserId : null;

        $this->settings->upsertMany([
            self::COMPANY_NAME_KEY => $normalizedName,
            self::LOGO_PATH_KEY => $nextLogoPath,
        ], $updatedBy);

        $this->audit->log(
            'settings.branding_updated',
            'system_setting',
            null,
            [
                'company_name' => $normalizedName,
                'logo_path' => $nextLogoPath,
            ],
            $updatedBy
        );

        $currentLogoPath = (string) ($current['logo_path'] ?? self::FALLBACK_LOGO_PATH);
        if ($logoPath !== null) {
            $this->deleteManagedLogoIfUnused($currentLogoPath, $nextLogoPath);
        }
    }

    private function normalizeCompanyName(string $companyName): string
    {
        $normalized = trim($companyName);
        return $normalized !== '' ? $normalized : self::FALLBACK_COMPANY_NAME;
    }

    private function normalizeLogoPath(string $logoPath): string
    {
        $normalized = trim($logoPath);
        if ($normalized === '') {
            return self::FALLBACK_LOGO_PATH;
        }

        if (!str_starts_with($normalized, '/')) {
            $normalized = '/' . ltrim($normalized, '/');
        }

        return $normalized;
    }

    private function logoUrlWithVersion(string $logoPath): string
    {
        $normalizedPath = $this->normalizeLogoPath($logoPath);
        if (!str_starts_with($normalizedPath, '/assets/')) {
            return $normalizedPath;
        }

        $absolutePath = base_path('public' . $normalizedPath);
        if (!is_file($absolutePath)) {
            return $normalizedPath;
        }

        $version = filemtime($absolutePath);
        if (!is_int($version) || $version <= 0) {
            return $normalizedPath;
        }

        return $normalizedPath . '?v=' . $version;
    }

    private function deleteManagedLogoIfUnused(string $oldLogoPath, string $newLogoPath): void
    {
        if ($oldLogoPath === $newLogoPath) {
            return;
        }

        if (!str_starts_with($oldLogoPath, '/assets/img/branding/')) {
            return;
        }

        $absolutePath = base_path('public' . $oldLogoPath);
        if (!is_file($absolutePath)) {
            return;
        }

        @unlink($absolutePath);
    }
}
