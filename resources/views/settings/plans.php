<?php

declare(strict_types=1);

use App\Core\Csrf;

$plans = isset($plans) && is_array($plans) ? $plans : [];
$nextDisplayOrder = isset($next_display_order) ? (int) $next_display_order : 1;
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Settings - Plan Packages</title>
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="app-page">
<?php require base_path('resources/views/partials/nav.php'); ?>
<main class="container">
    <?php require base_path('resources/views/partials/flash.php'); ?>

    <section class="page-hero">
        <p class="eyebrow">Administration</p>
        <h1>Plan Package Settings</h1>
        <p>Create or edit plan packages used in Add Subscriber.</p>
    </section>

    <section class="panel settings-shell">
        <?php require base_path('resources/views/settings/partials/section_nav.php'); ?>

        <section class="settings-panel is-active">
            <div class="settings-panel-head">
                <h2>Plan Packages</h2>
                <p>Active plans are shown as selectable plan cards in Add Subscriber.</p>
            </div>

            <form method="post" action="/settings/plans" class="form-stack form-block settings-create-form">
                <?= Csrf::field() ?>
                <h3 class="form-block-title">Create New Plan</h3>
                <div class="form-grid cols-5">
                    <div>
                        <label for="new_plan_name">Plan Name</label>
                        <input id="new_plan_name" name="name" maxlength="80" required>
                    </div>
                    <div>
                        <label for="new_plan_fee">Monthly Fee</label>
                        <input id="new_plan_fee" name="monthly_fee" type="number" min="0" step="0.01" required>
                    </div>
                    <div>
                        <label for="new_plan_description">Description</label>
                        <input id="new_plan_description" name="description" maxlength="160">
                    </div>
                    <div>
                        <label>Position</label>
                        <input type="text" value="Automatic (next: <?= e((string) $nextDisplayOrder) ?>)" readonly class="computed-field">
                    </div>
                    <div>
                        <label for="new_plan_active">Status</label>
                        <select id="new_plan_active" name="is_active">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit">Create Plan</button>
                </div>
            </form>

            <div class="settings-plan-list">
                <?php foreach ($plans as $plan): ?>
                    <form method="post" action="/settings/plans/update" class="form-stack form-block settings-plan-item">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="plan_id" value="<?= e((string) ($plan['id'] ?? '0')) ?>">

                        <div class="settings-plan-item-head">
                            <h3 class="form-block-title">Edit Plan #<?= e((string) ($plan['id'] ?? '0')) ?></h3>
                        </div>

                        <div class="form-grid cols-5">
                            <div>
                                <label>Name</label>
                                <input name="name" maxlength="80" value="<?= e((string) ($plan['name'] ?? '')) ?>" required>
                            </div>
                            <div>
                                <label>Monthly Fee</label>
                                <input name="monthly_fee" type="number" min="0" step="0.01" value="<?= e((string) ($plan['monthly_fee'] ?? '0')) ?>" required>
                            </div>
                            <div>
                                <label>Description</label>
                                <input name="description" maxlength="160" value="<?= e((string) ($plan['description'] ?? '')) ?>">
                            </div>
                            <div>
                                <label>Position (1 = first)</label>
                                <input name="display_order" type="number" min="1" step="1" value="<?= e((string) ($plan['display_order'] ?? '1')) ?>" required>
                            </div>
                            <div>
                                <label>Status</label>
                                <select name="is_active">
                                    <option value="1" <?= ((int) ($plan['is_active'] ?? 0) === 1) ? 'selected' : '' ?>>Active</option>
                                    <option value="0" <?= ((int) ($plan['is_active'] ?? 0) === 0) ? 'selected' : '' ?>>Inactive</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="submit">Save Changes</button>
                        </div>
                    </form>
                <?php endforeach; ?>

                <?php if ($plans === []): ?>
                    <div class="alert">No plans found.</div>
                <?php endif; ?>
            </div>
        </section>
    </section>
</main>
</body>
</html>
