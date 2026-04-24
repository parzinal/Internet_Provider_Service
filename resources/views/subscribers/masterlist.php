<?php

declare(strict_types=1);

$statusOptionsRaw = is_array($status_options ?? null) ? $status_options : [];
$statusOptions = [];

foreach ($statusOptionsRaw as $statusValue) {
    $normalized = strtolower(trim((string) $statusValue));
    if ($normalized === '') {
        continue;
    }

    $statusOptions[] = $normalized;
}

$statusOptions = array_values(array_unique($statusOptions));

$selectedName = trim((string) ($filters['name'] ?? ''));
$selectedStatus = strtolower(trim((string) ($filters['status'] ?? '')));
$selectedAddress = trim((string) ($filters['address'] ?? ''));
$selectedActivatedFrom = trim((string) ($filters['activated_from'] ?? ''));
$selectedActivatedTo = trim((string) ($filters['activated_to'] ?? ''));

$exportParams = [];
if ($selectedName !== '') {
    $exportParams['name'] = $selectedName;
}
if ($selectedStatus !== '') {
    $exportParams['status'] = $selectedStatus;
}
if ($selectedAddress !== '') {
    $exportParams['address'] = $selectedAddress;
}
if ($selectedActivatedFrom !== '') {
    $exportParams['activated_from'] = $selectedActivatedFrom;
}
if ($selectedActivatedTo !== '') {
    $exportParams['activated_to'] = $selectedActivatedTo;
}
$exportQuery = http_build_query($exportParams);
$exportUrl = '/masterlist/export' . ($exportQuery !== '' ? '?' . $exportQuery : '');

$masterlistJsVersion = (int) (filemtime(base_path('public/assets/js/masterlist.js')) ?: time());

$formatStatusLabel = static function (string $value): string {
    $normalized = strtolower(trim($value));
    if ($normalized === '') {
        return '-';
    }

    return str_replace('_', ' ', ucwords($normalized, '_'));
};

$statusClassFor = static function (string $status): string {
    return match (strtolower(trim($status))) {
        'active' => 'status-chip is-active',
        'disconnected' => 'status-chip is-disconnected',
        'for_reactivation', 'reactivated' => 'status-chip is-reactivated',
        'terminated' => 'status-chip is-terminated',
        default => 'status-chip',
    };
};
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Subscriber Masterlist</title>
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="app-page masterlist-page">
<?php require base_path('resources/views/partials/nav.php'); ?>
<main class="container">
    <?php require base_path('resources/views/partials/flash.php'); ?>

    <section class="page-hero">
        <p class="eyebrow">Subscriber Records</p>
        <h1>Masterlist</h1>
        <p>View all subscribers, filter by status, address, and activation range, then export or print.</p>
    </section>

    <section class="panel masterlist-filter-panel">
        <h2 class="panel-title">Masterlist Filters</h2>
        <p class="panel-subtitle">Use filters to focus the list before exporting or printing.</p>

        <form method="get" action="/masterlist" class="masterlist-filters">
            <div class="masterlist-filter-shell">
                <div class="form-grid cols-5 masterlist-filter-fields">
                    <div>
                        <label for="masterlist_name">Subscriber Name</label>
                        <input
                            id="masterlist_name"
                            type="text"
                            name="name"
                            placeholder="First or last name"
                            value="<?= e($selectedName) ?>"
                        >
                    </div>
                    <div>
                        <label for="masterlist_status">Status</label>
                        <select id="masterlist_status" name="status">
                            <option value="" <?= $selectedStatus === '' ? 'selected' : '' ?>>All Status</option>
                            <?php foreach ($statusOptions as $statusOption): ?>
                                <option value="<?= e($statusOption) ?>" <?= $selectedStatus === $statusOption ? 'selected' : '' ?>>
                                    <?= e($formatStatusLabel($statusOption)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="masterlist_address">Area / Address</label>
                        <input
                            id="masterlist_address"
                            type="text"
                            name="address"
                            placeholder="Street, barangay, or area"
                            value="<?= e($selectedAddress) ?>"
                        >
                    </div>
                    <div>
                        <label for="masterlist_activated_from">Activated From</label>
                        <input
                            id="masterlist_activated_from"
                            type="date"
                            name="activated_from"
                            value="<?= e($selectedActivatedFrom) ?>"
                        >
                    </div>
                    <div>
                        <label for="masterlist_activated_to">Activated To</label>
                        <input
                            id="masterlist_activated_to"
                            type="date"
                            name="activated_to"
                            value="<?= e($selectedActivatedTo) ?>"
                        >
                    </div>
                </div>

                <div class="masterlist-filter-actions">
                    <button type="submit">Apply Filter</button>
                    <a class="btn-outline link-button" href="/masterlist">Reset</a>
                </div>
            </div>
        </form>

        <p class="muted">Showing <?= (int) count($rows) ?> subscriber(s).</p>
    </section>

    <section class="panel masterlist-list-panel">
        <div class="masterlist-header masterlist-list-header">
            <div>
                <h2 class="panel-title">Subscriber Masterlist</h2>
                <p class="panel-subtitle">Read-only directory of subscriber accounts and current statuses.</p>
            </div>
            <div class="masterlist-toolbar-actions no-print">
                <a class="btn-outline link-button" href="<?= e($exportUrl) ?>">Export Excel</a>
                <button type="button" class="btn-outline" data-print-masterlist>Print List</button>
            </div>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Account #</th>
                    <th>Subscriber</th>
                    <th>Status</th>
                    <th>Type</th>
                    <th>Plan</th>
                    <th>Address</th>
                    <th>Monthly Fee</th>
                </tr>
                </thead>
                <tbody>
                <?php if (!is_array($rows) || $rows === []): ?>
                    <tr>
                        <td colspan="8">No subscribers found for the selected filters.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rows as $row): ?>
                        <?php
                            if (!is_array($row)) {
                                continue;
                            }

                            $statusValue = strtolower(trim((string) ($row['status'] ?? '')));
                            $statusClass = $statusClassFor($statusValue);
                            $statusLabel = $formatStatusLabel($statusValue);

                            $subscriberType = strtolower(trim((string) ($row['subscriber_type'] ?? 'new_subscriber')));
                            $subscriberTypeClass = $subscriberType === 'regular'
                                ? 'status-chip type-chip is-regular-subscriber'
                                : 'status-chip type-chip is-new-subscriber';
                            $subscriberTypeLabel = $subscriberType === 'regular' ? 'Regular' : 'New Subscriber';

                            $planName = trim((string) ($row['plan_name'] ?? ''));
                            if ($planName === '') {
                                $planName = '-';
                            }

                            $address = trim((string) ($row['address'] ?? ''));
                            if ($address === '') {
                                $address = '-';
                            }

                            $subscriberName = trim(
                                (string) ($row['last_name'] ?? '') . ', ' .
                                (string) ($row['first_name'] ?? '') . ' ' .
                                (string) ($row['middle_name'] ?? '')
                            );
                            $subscriberName = trim(preg_replace('/\s+/', ' ', $subscriberName) ?? $subscriberName);

                            $monthlyFee = (float) ($row['cable_fee'] ?? 0) + (float) ($row['internet_fee'] ?? 0);
                        ?>
                        <tr>
                            <td><?= (int) ($row['id'] ?? 0) ?></td>
                            <td><?= e((string) ($row['account_number'] ?? '-')) ?></td>
                            <td><?= e($subscriberName !== '' ? $subscriberName : '-') ?></td>
                            <td><span class="<?= e($statusClass) ?>"><?= e($statusLabel) ?></span></td>
                            <td><span class="<?= e($subscriberTypeClass) ?>"><?= e($subscriberTypeLabel) ?></span></td>
                            <td><?= e($planName) ?></td>
                            <td><?= e($address) ?></td>
                            <td><?= money($monthlyFee) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
<script src="/assets/js/masterlist.js?v=<?= $masterlistJsVersion ?>" defer></script>
</body>
</html>
