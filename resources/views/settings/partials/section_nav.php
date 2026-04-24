<?php

declare(strict_types=1);

$activeSection = isset($section) && is_string($section) ? $section : 'backup';
?>
<nav class="settings-tabs" aria-label="Settings sections">
    <a class="settings-tab<?= $activeSection === 'profile' ? ' is-active' : '' ?>" href="/settings/profile">
        <span class="settings-tab-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" focusable="false">
                <path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z" />
                <path d="M4 20a8 8 0 0 1 16 0" />
            </svg>
        </span>
        <span class="settings-tab-label">Profile Account</span>
    </a>

    <a class="settings-tab<?= $activeSection === 'backup' ? ' is-active' : '' ?>" href="/settings/backup">
        <span class="settings-tab-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" focusable="false">
                <path d="M12 3v10" />
                <path d="m8 9 4 4 4-4" />
                <path d="M4 17h16" />
                <path d="M6 21h12" />
            </svg>
        </span>
        <span class="settings-tab-label">Backup Settings</span>
    </a>

    <a class="settings-tab<?= $activeSection === 'plans' ? ' is-active' : '' ?>" href="/settings/plans">
        <span class="settings-tab-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" focusable="false">
                <path d="M3 6h18" />
                <path d="M7 12h10" />
                <path d="M9 18h6" />
                <circle cx="5" cy="6" r="1.5" />
                <circle cx="19" cy="12" r="1.5" />
                <circle cx="7" cy="18" r="1.5" />
            </svg>
        </span>
        <span class="settings-tab-label">Plan Rules</span>
    </a>

    <a class="settings-tab<?= $activeSection === 'users' ? ' is-active' : '' ?>" href="/settings/users">
        <span class="settings-tab-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" focusable="false">
                <path d="M7 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z" />
                <path d="M17 10a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z" />
                <path d="M3.5 19a4.5 4.5 0 0 1 9 0" />
                <path d="M14 19a3.5 3.5 0 0 1 7 0" />
            </svg>
        </span>
        <span class="settings-tab-label">User Management</span>
    </a>

    <a class="settings-tab<?= $activeSection === 'branding' ? ' is-active' : '' ?>" href="/settings/branding">
        <span class="settings-tab-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" focusable="false">
                <path d="M3 6.75a1.75 1.75 0 0 1 1.75-1.75h5.5A1.75 1.75 0 0 1 12 6.75v5.5A1.75 1.75 0 0 1 10.25 14h-5.5A1.75 1.75 0 0 1 3 12.25v-5.5Z" />
                <path d="M12 8.5h7" />
                <path d="M12 12h7" />
                <path d="M5.5 10.75h4" />
                <path d="M3.5 19.5h17" />
            </svg>
        </span>
        <span class="settings-tab-label">Branding</span>
    </a>
</nav>
