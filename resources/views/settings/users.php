<?php

declare(strict_types=1);

use App\Core\Csrf;

$rows = isset($rows) && is_array($rows) ? $rows : [];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Settings - User Management</title>
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="app-page">
<?php require base_path('resources/views/partials/nav.php'); ?>
<main class="container">
    <?php require base_path('resources/views/partials/flash.php'); ?>

    <section class="page-hero">
        <p class="eyebrow">Administration</p>
        <h1>User Management</h1>
        <p>Create Supervisor and Front Desk accounts managed by admin.</p>
    </section>

    <section class="panel settings-shell">
        <?php require base_path('resources/views/settings/partials/section_nav.php'); ?>

        <section class="settings-panel is-active">
            <div class="settings-panel-head">
                <h2>Create Staff Account</h2>
                <p>Use this form to add Supervisor or Front Desk users.</p>
            </div>

            <form method="post" action="/settings/users" class="form-stack form-block settings-create-form">
                <?= Csrf::field() ?>
                <div class="form-grid cols-3">
                    <div>
                        <label for="user_full_name">Full Name</label>
                        <input id="user_full_name" name="full_name" maxlength="120" required>
                    </div>
                    <div>
                        <label for="user_email">Email</label>
                        <input id="user_email" name="email" type="email" maxlength="120" required>
                    </div>
                    <div>
                        <label for="user_role">Role</label>
                        <select id="user_role" name="role" required>
                            <option value="supervisor">Supervisor</option>
                            <option value="front_desk">Front Desk</option>
                        </select>
                    </div>
                </div>

                <div class="form-grid cols-3">
                    <div>
                        <label for="user_password">Temporary Password</label>
                        <input id="user_password" name="password" type="password" minlength="8" required>
                    </div>
                    <div>
                        <label for="user_password_confirmation">Confirm Password</label>
                        <input id="user_password_confirmation" name="password_confirmation" type="password" minlength="8" required>
                    </div>
                    <div>
                        <label for="user_active">Account Status</label>
                        <select id="user_active" name="is_active">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit">Create User</button>
                </div>
            </form>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Last Login</th>
                            <th>Created At</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($rows === []): ?>
                        <tr>
                            <td colspan="7">No supervisor/front desk accounts yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($rows as $row): ?>
                            <?php
                                $roleValue = (string) ($row['role'] ?? '');
                                $roleLabel = $roleValue === 'front_desk' ? 'Front Desk' : 'Supervisor';
                                $isActive = (int) ($row['is_active'] ?? 0) === 1;
                                $statusClass = $isActive ? 'status-chip is-active' : 'status-chip is-terminated';
                                $statusLabel = $isActive ? 'Active' : 'Inactive';
                            ?>
                            <tr>
                                <td><?= (int) ($row['id'] ?? 0) ?></td>
                                <td><?= e((string) ($row['full_name'] ?? '')) ?></td>
                                <td><?= e((string) ($row['email'] ?? '')) ?></td>
                                <td><?= e($roleLabel) ?></td>
                                <td><span class="<?= e($statusClass) ?>"><?= e($statusLabel) ?></span></td>
                                <td><?= e((string) (($row['last_login_at'] ?? '') !== '' ? $row['last_login_at'] : '-')) ?></td>
                                <td><?= e((string) (($row['created_at'] ?? '') !== '' ? $row['created_at'] : '-')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </section>
</main>
</body>
</html>
