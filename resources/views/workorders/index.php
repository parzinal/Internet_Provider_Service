<?php

declare(strict_types=1);

use App\Core\Csrf;

$rows = isset($rows) && is_array($rows) ? $rows : [];
$issueOptions = isset($issue_options) && is_array($issue_options) ? $issue_options : [];
$issueColumns = isset($issue_columns) && is_array($issue_columns) ? $issue_columns : [];
$today = isset($today) && is_string($today) && $today !== '' ? $today : date('Y-m-d');
$activeTab = isset($active_tab) && in_array($active_tab, ['form', 'list'], true) ? $active_tab : 'form';
$rowCount = count($rows);
$companyName = app_company_name();
$companyLogoUrl = app_company_logo_url();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Work Order Form</title>
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="app-page workorder-page">
<?php require base_path('resources/views/partials/nav.php'); ?>
<main class="container workorder-container">
    <?php require base_path('resources/views/partials/flash.php'); ?>

    <section class="page-hero no-print">
        <p class="eyebrow">Field Operations</p>
        <h1><?= e($companyName) ?> Work Order Form</h1>
        <p>Fill out service details, save the record, and print a clean formatted work order.</p>
    </section>

    <nav class="workorder-tabs no-print" aria-label="Work order sections">
        <a class="workorder-tab<?= $activeTab === 'form' ? ' is-active' : '' ?>" href="/workorders?tab=form" aria-current="<?= $activeTab === 'form' ? 'page' : 'false' ?>">
            Form Entry
        </a>
        <a class="workorder-tab<?= $activeTab === 'list' ? ' is-active' : '' ?>" href="/workorders?tab=list" aria-current="<?= $activeTab === 'list' ? 'page' : 'false' ?>">
            Saved List
            <span class="workorder-tab-count"><?= $rowCount ?></span>
        </a>
    </nav>

    <section class="panel workorder-shell workorder-tab-panel"<?= $activeTab !== 'form' ? ' hidden' : '' ?>>
        <form method="post" action="/workorders" class="workorder-form">
            <?= Csrf::field() ?>

            <article class="workorder-sheet" aria-label="Work order form">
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
                        <label><span>NAME:</span><span class="line"><input class="wo-line-input" name="customer_name" maxlength="160" required></span></label>
                        <label><span>ADDRESS:</span><span class="line"><input class="wo-line-input" name="customer_address" maxlength="255"></span></label>
                        <label><span>PHONE#:</span><span class="line"><input class="wo-line-input" name="customer_phone" maxlength="60"></span></label>
                    </div>

                    <div class="workorder-date-service">
                        <div class="workorder-date-grid">
                            <label for="service_date">DATE:</label>
                            <input id="service_date" class="wo-date-input" name="service_date" type="date" value="<?= e($today) ?>" required>
                        </div>
                        <div class="workorder-service-grid">
                            <label class="wo-service-option">
                                <input class="wo-checkbox-input" type="checkbox" name="service_cable_tv" value="1">
                                <span class="box"></span>
                                <span>CABLE TV</span>
                            </label>
                            <label class="wo-service-option">
                                <input class="wo-checkbox-input" type="checkbox" name="service_internet" value="1">
                                <span class="box"></span>
                                <span>INTERNET</span>
                            </label>
                        </div>
                    </div>
                </section>

                <div class="workorder-divider"></div>

                <h3 class="workorder-section-title">NATURE/COMPLAINT/TROUBLE DEFECT/ACCESSORIES</h3>

                <section class="workorder-checklist" aria-label="Nature checklist">
                    <?php foreach ($issueColumns as $column): ?>
                        <ul>
                            <?php foreach ($column as $code): ?>
                                <?php $label = (string) ($issueOptions[$code] ?? $code); ?>
                                <li>
                                    <label class="wo-check-option">
                                        <input class="wo-checkbox-input" type="checkbox" name="issue_items[]" value="<?= e((string) $code) ?>">
                                        <span class="box"></span>
                                        <span><?= e($label) ?></span>
                                    </label>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endforeach; ?>
                </section>

                <div class="workorder-divider"></div>

                <div class="workorder-highlight">FOR SUBSCRIBER'S PLEASE FILL UP THIS</div>

                <section class="workorder-subscriber">
                    <label>SUBSCRIBER'S NAME &amp; SIGNATURE <span class="line"><input class="wo-line-input" name="subscriber_signature_name" maxlength="160"></span></label>
                    <label class="workorder-amount">AMOUNT HE/SHE PAY : <span class="line"><input class="wo-line-input" name="amount_paid" maxlength="60"></span></label>
                </section>

                <div class="workorder-divider"></div>

                <section class="workorder-sketch">
                    <p>SKETCH</p>
                    <textarea class="workorder-sketch-box wo-sketch-input" name="sketch_notes" maxlength="2000"></textarea>
                </section>

                <div class="workorder-divider"></div>

                <section class="workorder-tech">
                    <label>TECHNICIAN NAME : <span class="line"><input class="wo-line-input" name="technician_name" maxlength="160"></span></label>
                </section>
            </article>

            <div class="form-actions no-print">
                <button type="submit">Save Work Order</button>
            </div>
        </form>
    </section>

    <section class="panel workorder-list-panel workorder-tab-panel"<?= $activeTab !== 'list' ? ' hidden' : '' ?>>
        <h2 class="panel-title">Saved Work Orders</h2>
        <p class="panel-subtitle">Latest saved forms. Use Print to open a filled printable copy.</p>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Date</th>
                        <th>Name</th>
                        <th>Phone</th>
                        <th>Service</th>
                        <th>Checks</th>
                        <th>Technician</th>
                        <th>Created</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($rows === []): ?>
                    <tr>
                        <td colspan="9">No work orders yet.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rows as $row): ?>
                        <?php
                            $serviceParts = [];
                            if ((int) ($row['service_cable_tv'] ?? 0) === 1) {
                                $serviceParts[] = 'Cable TV';
                            }
                            if ((int) ($row['service_internet'] ?? 0) === 1) {
                                $serviceParts[] = 'Internet';
                            }
                            $serviceLabel = $serviceParts === [] ? '-' : implode(', ', $serviceParts);
                        ?>
                        <tr>
                            <td><?= (int) ($row['id'] ?? 0) ?></td>
                            <td><?= e((string) ($row['service_date'] ?? '-')) ?></td>
                            <td><?= e((string) ($row['customer_name'] ?? '')) ?></td>
                            <td><?= e((string) ($row['customer_phone'] ?? '')) ?></td>
                            <td><?= e($serviceLabel) ?></td>
                            <td><?= (int) ($row['issue_count'] ?? 0) ?></td>
                            <td><?= e((string) ($row['technician_name'] ?? '')) ?></td>
                            <td><?= e((string) ($row['created_at'] ?? '')) ?></td>
                            <td>
                                <a class="btn btn-outline link-button" href="/workorders/print?id=<?= (int) ($row['id'] ?? 0) ?>" target="_blank" rel="noopener">Print</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
<script src="/assets/js/workorder.js" defer></script>
</body>
</html>
