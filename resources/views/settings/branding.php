<?php

declare(strict_types=1);

use App\Core\Csrf;

$branding = isset($branding) && is_array($branding) ? $branding : [];
$companyName = (string) ($branding['company_name'] ?? app_company_name());
$logoUrl = (string) ($branding['logo_url'] ?? app_company_logo_url());
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Settings - Company Branding</title>
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="app-page">
<?php require base_path('resources/views/partials/nav.php'); ?>
<main class="container">
    <?php require base_path('resources/views/partials/flash.php'); ?>

    <section class="page-hero">
        <p class="eyebrow">Administration</p>
        <h1>Company Branding</h1>
        <p>Update the company name and logo used across login, navigation, work orders, and SOA.</p>
    </section>

    <section class="panel settings-shell">
        <?php require base_path('resources/views/settings/partials/section_nav.php'); ?>

        <section class="settings-panel is-active">
            <div class="settings-panel-head">
                <h2>Branding Identity</h2>
                <p>Changes made here are applied system-wide immediately after save.</p>
            </div>

            <form method="post" action="/settings/branding" enctype="multipart/form-data" class="form-stack form-block settings-create-form">
                <?= Csrf::field() ?>

                <div class="form-grid cols-3 settings-branding-grid">
                    <div class="settings-branding-company-field">
                        <label for="company_name">Company Name</label>
                        <input
                            id="company_name"
                            name="company_name"
                            maxlength="120"
                            value="<?= e($companyName) ?>"
                            required
                        >
                        <small class="field-help">This name appears in headers, forms, and invoices.</small>
                    </div>

                    <div class="settings-branding-logo-field">
                        <label for="company_logo">Upload New Logo (Optional)</label>
                        <input
                            id="company_logo"
                            name="company_logo"
                            type="file"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                        >
                        <small class="field-help">Accepted: JPG, PNG, WEBP up to 2MB. Leave empty to keep current logo.</small>
                    </div>

                    <div class="settings-branding-preview" aria-label="Current company logo preview">
                        <p class="settings-branding-preview-label">Current Logo</p>
                        <div class="settings-branding-preview-image-wrap">
                            <img src="<?= e($logoUrl) ?>" alt="<?= e($companyName) ?> logo" class="settings-branding-preview-image">
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit">Save Branding</button>
                </div>
            </form>
        </section>
    </section>
</main>
</body>
</html>
