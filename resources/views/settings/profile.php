<?php

declare(strict_types=1);

use App\Core\Csrf;

$profile = isset($profile) && is_array($profile) ? $profile : [];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Settings - Profile Account</title>
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="app-page">
<?php require base_path('resources/views/partials/nav.php'); ?>
<main class="container">
    <?php require base_path('resources/views/partials/flash.php'); ?>

    <section class="page-hero">
        <p class="eyebrow">Administration</p>
        <h1>Profile Account</h1>
        <p>Update your admin account details and change your password.</p>
    </section>

    <section class="panel settings-shell">
        <?php require base_path('resources/views/settings/partials/section_nav.php'); ?>

        <section class="settings-panel is-active">
            <div class="settings-panel-head">
                <h2>Account Information</h2>
                <p>Manage your admin display name and login email.</p>
            </div>

            <form method="post" action="/settings/profile" class="form-stack form-block settings-create-form">
                <?= Csrf::field() ?>
                <div class="form-grid cols-3">
                    <div>
                        <label for="profile_full_name">Full Name</label>
                        <input
                            id="profile_full_name"
                            name="full_name"
                            maxlength="120"
                            value="<?= e((string) ($profile['full_name'] ?? '')) ?>"
                            required
                        >
                    </div>
                    <div>
                        <label for="profile_email">Email</label>
                        <input
                            id="profile_email"
                            name="email"
                            type="email"
                            maxlength="120"
                            value="<?= e((string) ($profile['email'] ?? '')) ?>"
                            required
                        >
                    </div>
                    <div>
                        <label for="profile_role">Role</label>
                        <input
                            id="profile_role"
                            value="<?= e(ucfirst((string) ($profile['role'] ?? 'admin'))) ?>"
                            readonly
                        >
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit">Save Profile</button>
                </div>
            </form>

            <div class="settings-panel-head" style="margin-top:16px;">
                <h2>Change Password</h2>
                <p>Use your current password to set a new account password.</p>
            </div>

            <form method="post" action="/settings/profile/password" class="form-stack form-block settings-create-form">
                <?= Csrf::field() ?>
                <div class="form-grid cols-3">
                    <div>
                        <label for="current_password">Current Password</label>
                        <input id="current_password" name="current_password" type="password" minlength="8" required>
                    </div>
                    <div>
                        <label for="new_password">New Password</label>
                        <input id="new_password" name="new_password" type="password" minlength="8" required>
                    </div>
                    <div>
                        <label for="new_password_confirmation">Confirm New Password</label>
                        <input id="new_password_confirmation" name="new_password_confirmation" type="password" minlength="8" required>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit">Update Password</button>
                </div>
            </form>
        </section>
    </section>
</main>
</body>
</html>
