<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\BrandingService;
use App\Services\DatabaseBackupService;
use App\Services\PlanService;
use App\Services\UserManagementService;

final class SettingsController extends Controller
{
    private const ALLOWED_LOGO_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
    private const MAX_LOGO_BYTES = 2097152;

    private PlanService $plans;
    private DatabaseBackupService $backups;
    private UserManagementService $users;
    private BrandingService $branding;

    public function __construct()
    {
        $this->plans = new PlanService();
        $this->backups = new DatabaseBackupService();
        $this->users = new UserManagementService();
        $this->branding = new BrandingService();
    }

    public function index(Request $request)
    {
        return $this->redirect('/settings/backup');
    }

    public function backupPage(Request $request)
    {
        $page = $this->backupPageNumber($request->query('page', '1'));
        $success = Session::pullFlash('success');
        $error = Session::pullFlash('error');
        $successMessage = is_string($success) ? $success : '';
        $errorMessage = is_string($error) ? $error : '';

        try {
            $autoBackup = $this->backups->ensureMonthEndBackup($this->actorUserId());
            if (is_array($autoBackup)) {
                $message = 'Month-end backup generated automatically: '
                    . $autoBackup['file_name']
                    . ' ('
                    . $autoBackup['size_human']
                    . ', '
                    . $autoBackup['table_count']
                    . ' tables).';
                $successMessage = $successMessage === '' ? $message : ($successMessage . ' ' . $message);
            }
        } catch (\Throwable $exception) {
            $message = 'Automatic month-end backup failed: ' . $exception->getMessage();
            $errorMessage = $errorMessage === '' ? $message : ($errorMessage . ' ' . $message);
        }

        $listing = $this->backups->listBackupsPage($page, 25);

        return $this->view('settings.backup', [
            'section' => 'backup',
            'backups' => $listing['items'] ?? [],
            'pagination' => $listing['pagination'] ?? [],
            'success' => $successMessage,
            'error' => $errorMessage,
        ]);
    }

    public function plansPage(Request $request)
    {
        return $this->view('settings.plans', [
            'section' => 'plans',
            'plans' => $this->plans->listAll(),
            'next_display_order' => $this->plans->nextDisplayOrder(),
            'success' => Session::pullFlash('success'),
            'error' => Session::pullFlash('error'),
        ]);
    }

    public function usersPage(Request $request)
    {
        return $this->view('settings.users', [
            'section' => 'users',
            'rows' => $this->users->listStaffAccounts(),
            'success' => Session::pullFlash('success'),
            'error' => Session::pullFlash('error'),
        ]);
    }

    public function profilePage(Request $request)
    {
        $userId = $this->actorUserId();
        if ($userId <= 0) {
            Session::flash('error', 'Unable to load profile account. Please log in again.');
            return $this->redirect('/');
        }

        $profile = $this->users->getAccountProfile($userId);
        if (!is_array($profile)) {
            Session::flash('error', 'Unable to load profile account details.');
            return $this->redirect('/settings/backup');
        }

        return $this->view('settings.profile', [
            'section' => 'profile',
            'profile' => $profile,
            'success' => Session::pullFlash('success'),
            'error' => Session::pullFlash('error'),
        ]);
    }

    public function brandingPage(Request $request)
    {
        return $this->view('settings.branding', [
            'section' => 'branding',
            'branding' => $this->branding->get(),
            'success' => Session::pullFlash('success'),
            'error' => Session::pullFlash('error'),
        ]);
    }

    public function activityLogsPage(Request $request)
    {
        $roleFilter = strtolower(trim((string) $request->query('role', 'all')));
        if (!in_array($roleFilter, ['all', 'supervisor', 'front_desk'], true)) {
            $roleFilter = 'all';
        }

        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));
        if (!$this->isValidDateValue($dateFrom)) {
            $dateFrom = '';
        }
        if (!$this->isValidDateValue($dateTo)) {
            $dateTo = '';
        }

        $page = max(1, (int) $request->query('page', 1));
        $perPage = 25;
        $offset = ($page - 1) * $perPage;

        $whereParts = ["r.name IN ('supervisor', 'front_desk')"];
        $bindings = [];

        if ($roleFilter !== 'all') {
            $whereParts[] = 'r.name = :role_name';
            $bindings['role_name'] = $roleFilter;
        }

        if ($dateFrom !== '') {
            $whereParts[] = 'DATE(a.created_at) >= :date_from';
            $bindings['date_from'] = $dateFrom;
        }

        if ($dateTo !== '') {
            $whereParts[] = 'DATE(a.created_at) <= :date_to';
            $bindings['date_to'] = $dateTo;
        }

        $whereSql = implode(' AND ', $whereParts);

        $countSql = <<<SQL
            SELECT COUNT(*)
            FROM audit_logs a
            INNER JOIN users u ON u.id = a.user_id
            INNER JOIN user_roles ur ON ur.user_id = u.id
            INNER JOIN roles r ON r.id = ur.role_id
            WHERE {$whereSql}
        SQL;

        $countStmt = Database::connection()->prepare($countSql);
        $countStmt->execute($bindings);
        $totalRows = (int) $countStmt->fetchColumn();
        $totalPages = max(1, (int) ceil($totalRows / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
            $offset = ($page - 1) * $perPage;
        }

        $rowsSql = <<<SQL
            SELECT
                a.id,
                a.created_at,
                a.event_type,
                a.entity_type,
                a.entity_id,
                a.ip_address,
                a.payload_json,
                u.full_name,
                u.email,
                r.name AS role_name
            FROM audit_logs a
            INNER JOIN users u ON u.id = a.user_id
            INNER JOIN user_roles ur ON ur.user_id = u.id
            INNER JOIN roles r ON r.id = ur.role_id
            WHERE {$whereSql}
            ORDER BY a.id DESC
            LIMIT {$perPage} OFFSET {$offset}
        SQL;

        $rowsStmt = Database::connection()->prepare($rowsSql);
        $rowsStmt->execute($bindings);
        $rows = $rowsStmt->fetchAll();
        $rows = is_array($rows) ? $rows : [];

        return $this->view('settings.activity_logs', [
            'rows' => $rows,
            'filters' => [
                'role' => $roleFilter,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
            'pagination' => [
                'page' => $page,
                'per_page' => $perPage,
                'total_rows' => $totalRows,
                'total_pages' => $totalPages,
            ],
            'success' => Session::pullFlash('success'),
            'error' => Session::pullFlash('error'),
        ]);
    }

    public function backup(Request $request)
    {
        try {
            $result = $this->backups->createStaticBackup($this->actorUserId());
            Session::flash(
                'success',
                'Backup created: ' . $result['file_name'] . ' (' . $result['size_human'] . ', ' . $result['table_count'] . ' tables).'
            );
        } catch (\Throwable $exception) {
            Session::flash('error', 'Backup failed: ' . $exception->getMessage());
        }

        return $this->redirect('/settings/backup');
    }

    public function deleteBackup(Request $request)
    {
        $fileName = trim((string) $request->input('file_name', ''));
        $page = $this->backupPageNumber($request->input('page', '1'));

        if ($fileName === '') {
            Session::flash('error', 'Backup file is required.');
            return $this->redirect('/settings/backup?page=' . $page);
        }

        try {
            $deleted = $this->backups->deleteBackup($fileName, $this->actorUserId());
            if (!$deleted) {
                Session::flash('error', 'Backup file not found.');
            } else {
                Session::flash('success', 'Backup deleted: ' . $fileName);
            }
        } catch (\Throwable $exception) {
            Session::flash('error', 'Backup delete failed: ' . $exception->getMessage());
        }

        return $this->redirect('/settings/backup?page=' . $page);
    }

    public function downloadBackup(Request $request): Response
    {
        $fileName = (string) $request->query('file', '');
        $match = $this->backups->findBackupForDownload($fileName);

        if (!is_array($match)) {
            Session::flash('error', 'Backup file not found.');
            return $this->redirect('/settings/backup');
        }

        $content = file_get_contents((string) $match['absolute_path']);
        if ($content === false) {
            Session::flash('error', 'Unable to read backup file.');
            return $this->redirect('/settings/backup');
        }

        $downloadName = $this->backups->exportDatabaseName() . '.sql';

        return Response::html($content, 200, [
            'Content-Type' => 'application/sql; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $downloadName . '"',
            'Content-Length' => (string) strlen($content),
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }

    public function createPlan(Request $request)
    {
        $payload = $this->planPayload($request);

        if ($payload === null) {
            return $this->redirect('/settings/plans');
        }

        try {
            $planId = $this->plans->create($payload, $this->actorUserId());
            Session::flash('success', 'Plan created. ID: ' . $planId);
        } catch (\Throwable $exception) {
            Session::flash('error', 'Plan creation failed: ' . $exception->getMessage());
        }

        return $this->redirect('/settings/plans');
    }

    public function updatePlan(Request $request)
    {
        $planIdRaw = trim((string) $request->input('plan_id', ''));
        if ($planIdRaw === '' || !ctype_digit($planIdRaw) || (int) $planIdRaw <= 0) {
            Session::flash('error', 'Invalid plan id.');
            return $this->redirect('/settings/plans');
        }

        $payload = $this->planPayload($request);
        if ($payload === null) {
            return $this->redirect('/settings/plans');
        }

        try {
            $this->plans->update((int) $planIdRaw, $payload, $this->actorUserId());
            Session::flash('success', 'Plan updated. ID: ' . (int) $planIdRaw);
        } catch (\Throwable $exception) {
            Session::flash('error', 'Plan update failed: ' . $exception->getMessage());
        }

        return $this->redirect('/settings/plans');
    }

    public function createUser(Request $request)
    {
        $payload = $this->userPayload($request);
        if ($payload === null) {
            return $this->redirect('/settings/users');
        }

        try {
            $userId = $this->users->createStaffAccount($payload, $this->actorUserId());
            Session::flash('success', 'User account created. ID: ' . $userId);
        } catch (\Throwable $exception) {
            Session::flash('error', 'User account creation failed: ' . $exception->getMessage());
        }

        return $this->redirect('/settings/users');
    }

    public function updateProfile(Request $request)
    {
        $userId = $this->actorUserId();
        if ($userId <= 0) {
            Session::flash('error', 'Unable to update profile account. Please log in again.');
            return $this->redirect('/');
        }

        $payload = [
            'full_name' => trim((string) $request->input('full_name', '')),
            'email' => strtolower(trim((string) $request->input('email', ''))),
        ];

        try {
            $this->users->updateOwnProfile($userId, $payload, $userId);
            Session::put('auth.user_name', $payload['full_name']);
            Session::flash('success', 'Profile account details updated.');
        } catch (\Throwable $exception) {
            Session::flash('error', 'Profile update failed: ' . $exception->getMessage());
        }

        return $this->redirect('/settings/profile');
    }

    public function updateProfilePassword(Request $request)
    {
        $userId = $this->actorUserId();
        if ($userId <= 0) {
            Session::flash('error', 'Unable to update password. Please log in again.');
            return $this->redirect('/');
        }

        $currentPassword = (string) $request->input('current_password', '');
        $newPassword = (string) $request->input('new_password', '');
        $newPasswordConfirmation = (string) $request->input('new_password_confirmation', '');

        if ($newPassword !== $newPasswordConfirmation) {
            Session::flash('error', 'New password confirmation does not match.');
            return $this->redirect('/settings/profile');
        }

        try {
            $this->users->updateOwnPassword($userId, $currentPassword, $newPassword, $userId);
            Session::flash('success', 'Account password updated successfully.');
        } catch (\Throwable $exception) {
            Session::flash('error', 'Password update failed: ' . $exception->getMessage());
        }

        return $this->redirect('/settings/profile');
    }

    public function updateBranding(Request $request)
    {
        $payload = $this->brandingPayload($request);
        if ($payload === null) {
            return $this->redirect('/settings/branding');
        }

        $logoPath = null;

        try {
            $logoPath = $this->processBrandingLogoUpload($request->file('company_logo'));
        } catch (\Throwable $exception) {
            Session::flash('error', $exception->getMessage());
            return $this->redirect('/settings/branding');
        }

        try {
            $this->branding->update($payload['company_name'], $logoPath, $this->actorUserId());
            Session::flash('success', 'Company branding updated successfully.');
        } catch (\Throwable $exception) {
            $this->deleteUploadedLogoOnFailure($logoPath);
            Session::flash('error', 'Branding update failed: ' . $exception->getMessage());
        }

        return $this->redirect('/settings/branding');
    }

    /** @return array{company_name: string}|null */
    private function brandingPayload(Request $request): ?array
    {
        $companyName = trim((string) $request->input('company_name', ''));

        if ($companyName === '') {
            Session::flash('error', 'Company name is required.');
            return null;
        }

        if (mb_strlen($companyName) > 120) {
            Session::flash('error', 'Company name must be at most 120 characters.');
            return null;
        }

        return [
            'company_name' => $companyName,
        ];
    }

    private function processBrandingLogoUpload(?array $file): ?string
    {
        if ($file === null || !array_key_exists('error', $file)) {
            return null;
        }

        $error = (int) $file['error'];

        if ($error === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if ($error !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Failed to upload company logo.');
        }

        $tmpName = (string) ($file['tmp_name'] ?? '');
        $size = (int) ($file['size'] ?? 0);

        if ($tmpName === '' || !is_uploaded_file($tmpName)) {
            throw new \RuntimeException('Invalid company logo upload detected.');
        }

        if ($size <= 0 || $size > self::MAX_LOGO_BYTES) {
            throw new \RuntimeException('Company logo must be up to 2MB.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) ($finfo->file($tmpName) ?: '');

        if (!in_array($mime, self::ALLOWED_LOGO_MIME_TYPES, true)) {
            throw new \RuntimeException('Company logo must be JPG, PNG, or WEBP.');
        }

        $extension = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => '',
        };

        if ($extension === '') {
            throw new \RuntimeException('Unsupported company logo file type.');
        }

        $directory = base_path('public/assets/img/branding');
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new \RuntimeException('Cannot create company logo upload directory.');
        }

        $fileName = 'logo_' . date('Ymd_His') . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
        $destination = $directory . DIRECTORY_SEPARATOR . $fileName;

        if (!move_uploaded_file($tmpName, $destination)) {
            throw new \RuntimeException('Failed to store uploaded company logo.');
        }

        return '/assets/img/branding/' . $fileName;
    }

    private function deleteUploadedLogoOnFailure(?string $logoPath): void
    {
        if (!is_string($logoPath) || $logoPath === '') {
            return;
        }

        if (!str_starts_with($logoPath, '/assets/img/branding/')) {
            return;
        }

        $absolutePath = base_path('public' . $logoPath);
        if (!is_file($absolutePath)) {
            return;
        }

        @unlink($absolutePath);
    }

    private function planPayload(Request $request): ?array
    {
        $name = trim((string) $request->input('name', ''));
        $monthlyFeeRaw = trim((string) $request->input('monthly_fee', ''));
        $description = trim((string) $request->input('description', ''));
        $displayOrderRaw = trim((string) $request->input('display_order', ''));
        $isActiveRaw = trim((string) $request->input('is_active', '1'));

        if ($name === '') {
            Session::flash('error', 'Plan name is required.');
            return null;
        }

        if (mb_strlen($name) > 80) {
            Session::flash('error', 'Plan name must be at most 80 characters.');
            return null;
        }

        if ($description !== '' && mb_strlen($description) > 160) {
            Session::flash('error', 'Plan description must be at most 160 characters.');
            return null;
        }

        if ($monthlyFeeRaw === '' || !is_numeric($monthlyFeeRaw)) {
            Session::flash('error', 'Monthly fee must be numeric.');
            return null;
        }

        $monthlyFee = (float) $monthlyFeeRaw;
        if ($monthlyFee < 0) {
            Session::flash('error', 'Monthly fee cannot be negative.');
            return null;
        }

        if ($displayOrderRaw !== '' && !ctype_digit($displayOrderRaw)) {
            Session::flash('error', 'Position must be a whole number.');
            return null;
        }

        $displayOrder = $displayOrderRaw === ''
            ? $this->plans->nextDisplayOrder()
            : (int) $displayOrderRaw;

        if ($displayOrder <= 0) {
            Session::flash('error', 'Position must be 1 or higher.');
            return null;
        }

        if ($isActiveRaw !== '0' && $isActiveRaw !== '1') {
            Session::flash('error', 'Invalid plan status.');
            return null;
        }

        return [
            'name' => $name,
            'monthly_fee' => $monthlyFee,
            'description' => $description,
            'is_active' => (int) $isActiveRaw,
            'display_order' => $displayOrder,
        ];
    }

    private function userPayload(Request $request): ?array
    {
        $fullName = trim((string) $request->input('full_name', ''));
        $email = strtolower(trim((string) $request->input('email', '')));
        $role = trim((string) $request->input('role', ''));
        $password = (string) $request->input('password', '');
        $passwordConfirmation = (string) $request->input('password_confirmation', '');
        $isActiveRaw = trim((string) $request->input('is_active', '1'));

        if ($fullName === '' || mb_strlen($fullName) > 120) {
            Session::flash('error', 'Full name is required and must be at most 120 characters.');
            return null;
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 120) {
            Session::flash('error', 'A valid email is required and must be at most 120 characters.');
            return null;
        }

        if (!in_array($role, ['supervisor', 'front_desk'], true)) {
            Session::flash('error', 'Role must be Supervisor or Front Desk.');
            return null;
        }

        if (mb_strlen($password) < 8) {
            Session::flash('error', 'Password must be at least 8 characters.');
            return null;
        }

        if ($password !== $passwordConfirmation) {
            Session::flash('error', 'Password confirmation does not match.');
            return null;
        }

        if ($isActiveRaw !== '0' && $isActiveRaw !== '1') {
            Session::flash('error', 'Invalid account status.');
            return null;
        }

        return [
            'full_name' => $fullName,
            'email' => $email,
            'role' => $role,
            'password' => $password,
            'is_active' => (int) $isActiveRaw,
        ];
    }

    private function backupPageNumber(mixed $raw): int
    {
        if (is_int($raw) && $raw > 0) {
            return $raw;
        }

        if (is_string($raw) && ctype_digit($raw) && (int) $raw > 0) {
            return (int) $raw;
        }

        return 1;
    }

    private function isValidDateValue(string $value): bool
    {
        if ($value === '') {
            return false;
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return false;
        }

        [$year, $month, $day] = array_map('intval', explode('-', $value));
        return checkdate($month, $day, $year);
    }
}
