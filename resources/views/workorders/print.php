<?php

declare(strict_types=1);

$row = isset($row) && is_array($row) ? $row : [];
$issueOptions = isset($issue_options) && is_array($issue_options) ? $issue_options : [];
$issueColumns = isset($issue_columns) && is_array($issue_columns) ? $issue_columns : [];
$selectedIssues = [];

if (isset($row['issue_items']) && is_array($row['issue_items'])) {
    foreach ($row['issue_items'] as $issueCode) {
        if (is_string($issueCode)) {
            $selectedIssues[$issueCode] = true;
        }
    }
}

$serviceDateDisplay = '-';
$serviceDateRaw = (string) ($row['service_date'] ?? '');
if ($serviceDateRaw !== '') {
    $time = strtotime($serviceDateRaw);
    if ($time !== false) {
        $serviceDateDisplay = date('m/d/Y', $time);
    }
}

$companyName = app_company_name();
$companyLogoUrl = app_company_logo_url();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Work Order #<?= (int) ($row['id'] ?? 0) ?></title>
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="workorder-print-page">
<main class="workorder-shell">
    <div class="workorder-print-actions no-print">
        <button class="btn" type="button" data-print-workorder>Print Form</button>
        <a class="btn btn-outline link-button" href="/workorders?tab=list">Back to Work Orders</a>
    </div>

    <article class="workorder-sheet" aria-label="Saved work order form">
        <div class="workorder-binder-clip" aria-hidden="true"></div>

        <header class="workorder-header">
            <div class="workorder-logo-wrap">
                <img src="<?= e($companyLogoUrl) ?>" alt="<?= e($companyName) ?> logo" class="workorder-logo">
            </div>
            <div class="workorder-company">
                <h2><?= e($companyName) ?></h2>
                <p>PRK.MASAGANA BRGY.PALANAS PARACALE CAMARINES NORTE</p>
            </div>
        </header>

        <section class="workorder-top-grid">
            <div class="workorder-customer">
                <p><span>NAME:</span><span class="line value-line"><?= e((string) ($row['customer_name'] ?? '')) ?></span></p>
                <p><span>ADDRESS:</span><span class="line value-line"><?= e((string) ($row['customer_address'] ?? '')) ?></span></p>
                <p><span>PHONE#:</span><span class="line value-line"><?= e((string) ($row['customer_phone'] ?? '')) ?></span></p>
            </div>

            <div class="workorder-date-service">
                <div class="workorder-date-grid">
                    <span>DATE:</span>
                    <span class="date-cell date-cell-value"><?= e($serviceDateDisplay) ?></span>
                </div>
                <div class="workorder-service-grid">
                    <div class="wo-service-option">
                        <span class="box<?= ((int) ($row['service_cable_tv'] ?? 0) === 1) ? ' is-checked' : '' ?>"></span>
                        <span>CABLE TV</span>
                    </div>
                    <div class="wo-service-option">
                        <span class="box<?= ((int) ($row['service_internet'] ?? 0) === 1) ? ' is-checked' : '' ?>"></span>
                        <span>INTERNET</span>
                    </div>
                </div>
            </div>
        </section>

        <div class="workorder-divider"></div>

        <h3 class="workorder-section-title">NATURE/COMPLAINT/TROUBLE DEFECT/ACCESSORIES</h3>

        <section class="workorder-checklist" aria-label="Nature checklist">
            <?php foreach ($issueColumns as $column): ?>
                <ul>
                    <?php foreach ($column as $code): ?>
                        <?php
                            $codeValue = (string) $code;
                            $label = (string) ($issueOptions[$codeValue] ?? $codeValue);
                            $isChecked = isset($selectedIssues[$codeValue]);
                        ?>
                        <li class="wo-check-option">
                            <span class="box<?= $isChecked ? ' is-checked' : '' ?>"></span>
                            <span><?= e($label) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endforeach; ?>
        </section>

        <div class="workorder-divider"></div>

        <div class="workorder-highlight">FOR SUBSCRIBER'S PLEASE FILL UP THIS</div>

        <section class="workorder-subscriber">
            <p>SUBSCRIBER'S NAME &amp; SIGNATURE <span class="line value-line"><?= e((string) ($row['subscriber_signature_name'] ?? '')) ?></span></p>
            <p class="workorder-amount">AMOUNT HE/SHE PAY : <span class="line value-line"><?= e((string) ($row['amount_paid'] ?? '')) ?></span></p>
        </section>

        <div class="workorder-divider"></div>

        <section class="workorder-sketch">
            <p>SKETCH</p>
            <div class="workorder-sketch-box workorder-sketch-filled"><?= nl2br(e((string) ($row['sketch_notes'] ?? ''))) ?></div>
        </section>

        <div class="workorder-divider"></div>

        <section class="workorder-tech">
            <p>TECHNICIAN NAME : <span class="line value-line"><?= e((string) ($row['technician_name'] ?? '')) ?></span></p>
        </section>
    </article>
</main>
<script src="/assets/js/workorder.js" defer></script>
</body>
</html>
