<?php

declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Session;

$role = (string) Session::get('auth.role', '');
$userName = (string) Session::get('auth.user_name', 'User');
$nameParts = preg_split('/\s+/', trim($userName)) ?: [];
$accountLetters = '';
foreach ($nameParts as $part) {
    if ($part === '') {
        continue;
    }

    $accountLetters .= strtoupper(substr($part, 0, 1));
    if (strlen($accountLetters) >= 2) {
        break;
    }
}

if ($accountLetters === '') {
    $accountLetters = 'U';
}
$userInitial = substr($accountLetters, 0, 1);
$roleLabel = ucwords(str_replace('_', ' ', $role !== '' ? $role : 'user'));
$appShellJsVersion = (int) (filemtime(base_path('public/assets/js/app-shell.js')) ?: time());
$companyName = app_company_name();
$companyLogoUrl = app_company_logo_url();
$requestPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$currentPath = is_string($requestPath) && $requestPath !== '' ? rtrim($requestPath, '/') : '/';
if ($currentPath === '') {
    $currentPath = '/';
}

$homePath = in_array($role, ['supervisor', 'front_desk'], true) ? '/subscribers' : '/dashboard';

$navItems = [
    ['path' => '/dashboard', 'label' => 'Dashboard', 'code' => 'DB', 'roles' => ['admin']],
    ['path' => '/subscribers', 'label' => 'Subscribers', 'code' => 'SB'],
    ['path' => '/masterlist', 'label' => 'Masterlist', 'code' => 'ML', 'roles' => ['admin', 'supervisor']],
    ['path' => '/billing', 'label' => 'Billing', 'code' => 'BL', 'roles' => ['admin', 'supervisor']],
    ['path' => '/payments', 'label' => 'Payments', 'code' => 'PY', 'roles' => ['admin', 'supervisor']],
    ['path' => '/soa', 'label' => 'SOA', 'code' => 'RP', 'roles' => ['admin', 'supervisor', 'front_desk']],
    ['path' => '/workorders', 'label' => 'Work Order', 'code' => 'WO', 'roles' => ['admin', 'front_desk']],
    ['path' => '/activity-logs', 'label' => 'Activity Logs', 'code' => 'AL', 'roles' => ['admin']],
];

if ($role === 'admin') {
    $navItems[] = ['path' => '/settings/backup', 'label' => 'Settings', 'code' => 'ST'];
}
?>
<button class="sidebar-overlay" type="button" data-sidebar-overlay aria-label="Close navigation"></button>

<aside class="app-sidebar" id="app-sidebar" aria-label="Primary navigation">
    <a class="sidebar-brand" href="<?= e($homePath) ?>">
        <span class="brand-mark sidebar-account-mark" aria-hidden="true"><?= e($accountLetters) ?></span>
        <span class="brand-text">
            <strong><?= e($userName) ?></strong>
            <small><?= e($roleLabel) ?> Profile</small>
        </span>
    </a>

    <nav class="sidebar-nav">
        <?php foreach ($navItems as $item): ?>
            <?php
            $allowedRoles = $item['roles'] ?? ['admin', 'supervisor', 'front_desk'];
            if (!in_array($role, $allowedRoles, true)) {
                continue;
            }

            $isActive = $item['path'] === '/dashboard'
                ? $currentPath === '/dashboard'
                : ($currentPath === $item['path'] || str_starts_with($currentPath, $item['path'] . '/'));

            if (!$isActive && str_starts_with($item['path'], '/settings/')) {
                $isActive = $currentPath === '/settings' || str_starts_with($currentPath, '/settings/');
            }
            ?>
            <a class="sidebar-link<?= $isActive ? ' is-active' : '' ?>" href="<?= e($item['path']) ?>">
                <span class="sidebar-link-code"><?= e($item['code']) ?></span>
                <span><?= e($item['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
        <p>Secure Role</p>
        <strong><?= e($role) ?></strong>
    </div>
</aside>

<header class="app-header">
    <div class="header-inner">
        <button
            type="button"
            class="sidebar-toggle"
            data-sidebar-toggle
            aria-controls="app-sidebar"
            aria-expanded="false"
            aria-label="Open navigation"
        >
            <span></span>
            <span></span>
            <span></span>
        </button>

        <a class="brand top-brand" href="<?= e($homePath) ?>">
            <img class="brand-mark brand-mark-logo" src="<?= e($companyLogoUrl) ?>" alt="<?= e($companyName) ?> logo">
            <span class="brand-text">
                <strong><?= e($companyName) ?></strong>
                <small>Business Operations Suite</small>
            </span>
        </a>

        <div class="header-user">
            <div class="user-menu" data-user-menu>
                <button
                    type="button"
                    class="user-avatar-button user-profile-pill"
                    data-user-menu-toggle
                    aria-haspopup="true"
                    aria-expanded="false"
                    aria-controls="user-menu-dropdown"
                    aria-label="Open account menu"
                >
                    <span class="user-profile-avatar" aria-hidden="true"><?= e($userInitial) ?></span>
                    <span class="user-profile-copy">
                        <strong><?= e($userName) ?></strong>
                        <small><?= e($roleLabel) ?></small>
                    </span>
                    <span class="user-profile-chevron" aria-hidden="true">&#9662;</span>
                </button>

                <div class="user-dropdown" id="user-menu-dropdown" data-user-menu-dropdown hidden>
                    <div class="user-dropdown-head">
                        <strong><?= e($userName) ?></strong>
                        <span><?= e(strtoupper($role)) ?></span>
                    </div>

                    <?php if ($role === 'admin'): ?>
                        <a class="user-dropdown-link" href="/settings">Settings</a>
                    <?php else: ?>
                        <span class="user-dropdown-link is-disabled" aria-disabled="true">Settings</span>
                    <?php endif; ?>

                    <form class="user-dropdown-form" method="post" action="/logout">
                        <?= Csrf::field() ?>
                        <button class="user-dropdown-link user-dropdown-logout" type="submit">Logout</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</header>
<script src="/assets/js/app-shell.js?v=<?= $appShellJsVersion ?>" defer></script>
