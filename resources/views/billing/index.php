<?php

declare(strict_types=1);

$formatMonthLabel = static function (string $value): string {
    $trimmed = trim($value);
    if ($trimmed === '') {
        return '-';
    }

    $monthDate = \DateTimeImmutable::createFromFormat('Y-m-d', $trimmed . '-01');
    if ($monthDate instanceof \DateTimeImmutable) {
        return $monthDate->format('M Y');
    }

    return $trimmed;
};

$formatDateLabel = static function (string $value): string {
    $trimmed = trim($value);
    if ($trimmed === '') {
        return '-';
    }

    try {
        return (new \DateTimeImmutable($trimmed))->format('M d, Y');
    } catch (\Throwable) {
        return $trimmed;
    }
};

$billingJsVersion = (int) (filemtime(base_path('public/assets/js/billing.js')) ?: time());
$selectedStatusFilter = strtolower(trim((string) ($filters['status'] ?? 'unpaid')));
$todayDate = date('Y-m-d');
$hasDueDateFromFilter = (bool) ($filters['has_due_date_from_filter'] ?? false);
$hasDueDateToFilter = (bool) ($filters['has_due_date_to_filter'] ?? false);
$dueDateFromValue = trim((string) ($filters['due_date_from'] ?? ''));
$dueDateToValue = trim((string) ($filters['due_date_to'] ?? ''));
$dueDateFromDisplay = $hasDueDateFromFilter ? $dueDateFromValue : $todayDate;
$dueDateToDisplay = $hasDueDateToFilter ? $dueDateToValue : $todayDate;
$amountColumnLabel = match ($selectedStatusFilter) {
    'partial' => 'Paid Amount',
    'unpaid' => 'Remaining Balance',
    default => 'Total',
};
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Billing</title>
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="app-page billing-page">
<?php require base_path('resources/views/partials/nav.php'); ?>
<main class="container">
    <?php require base_path('resources/views/partials/flash.php'); ?>

    <section class="page-hero">
        <p class="eyebrow">Billing Operations</p>
        <h1>Monthly Statement Automation and Enforcement</h1>
        <p>
            Monthly statements are synchronized automatically while you monitor due-date exposure and enforce
            disconnection policy when unpaid balances exceed the allowed threshold.
        </p>
    </section>

    <section class="panel billing-automation-panel">
        <h2 class="panel-title">Billing Automation</h2>
        <p class="panel-subtitle">No manual generation needed. The current month is synchronized automatically.</p>

        <?php if (is_string($auto_generation_error ?? null) && $auto_generation_error !== ''): ?>
            <div class="alert alert-error"><?= e($auto_generation_error) ?></div>
        <?php else: ?>
            <p class="muted">
                Month <strong><?= e($formatMonthLabel((string) ($auto_month ?? date('Y-m')))) ?></strong> is synced.
                New bills generated on this visit: <strong><?= (int) ($auto_generated_count ?? 0) ?></strong>.
            </p>
        <?php endif; ?>
    </section>

    <section class="panel billing-filters-panel">
        <h2 class="panel-title">Bill Filters</h2>
        <p class="panel-subtitle">Review statements by payment status and due date range.</p>
        <form method="get" action="/billing">
            <div class="form-grid cols-5">
                <div>
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <?php foreach (['unpaid', 'paid', 'partial'] as $status): ?>
                            <option value="<?= e($status) ?>" <?= (($filters['status'] ?? '') === $status) ? 'selected' : '' ?>><?= e(ucfirst($status)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="due_date_from">Due Date From</label>
                    <input id="due_date_from" type="date" name="due_date_from" value="<?= e($dueDateFromDisplay) ?>">
                </div>
                <div>
                    <label for="due_date_to">Due Date To</label>
                    <input id="due_date_to" type="date" name="due_date_to" value="<?= e($dueDateToDisplay) ?>">
                </div>
                <div class="field-action">
                    <label>&nbsp;</label>
                    <button type="submit">Apply</button>
                </div>
                <div class="field-action no-print">
                    <label>&nbsp;</label>
                    <button type="button" class="btn-outline" data-print-billing-list>Print List</button>
                </div>
            </div>
        </form>
    </section>

    <section class="panel billing-records-panel">
        <h2 class="panel-title">Billing Records</h2>
        <p class="panel-subtitle">Generated statements with current settlement status.</p>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Bill ID</th>
                    <th>Account #</th>
                    <th>Subscriber</th>
                    <th>Month</th>
                    <th>Due Date</th>
                    <th>Status</th>
                    <th><?= e($amountColumnLabel) ?></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <?php
                        $billingMonth = $formatMonthLabel((string) ($row['billing_month'] ?? ''));
                        $dueDate = $formatDateLabel((string) ($row['due_date'] ?? ''));
                        $billStatus = strtolower(trim((string) ($row['status'] ?? 'unpaid')));
                        $statusChipClass = match ($billStatus) {
                            'paid' => 'is-active',
                            'partial' => 'is-reactivated',
                            default => 'is-disconnected',
                        };
                        $statusChipLabel = $selectedStatusFilter === 'unpaid'
                            ? 'Unpaid'
                            : ucfirst($billStatus);
                        $amountValue = match ($selectedStatusFilter) {
                            'partial' => (float) ($row['total_paid'] ?? 0),
                            'unpaid' => (float) ($row['balance_due'] ?? 0),
                            default => (float) ($row['total_amount'] ?? 0) + (float) ($row['penalty_amount'] ?? 0),
                        };
                    ?>
                    <tr>
                        <td><?= (int) $row['id'] ?></td>
                        <td><?= e((string) $row['account_number']) ?></td>
                        <td><?= e((string) $row['last_name']) ?>, <?= e((string) $row['first_name']) ?></td>
                        <td><?= e($billingMonth) ?></td>
                        <td><?= e($dueDate) ?></td>
                        <td>
                            <span class="status-chip <?= e($statusChipClass) ?>">
                                <?= e($statusChipLabel) ?>
                            </span>
                        </td>
                        <td><?= money($amountValue) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
<script src="/assets/js/billing.js?v=<?= $billingJsVersion ?>" defer></script>
</body>
</html>
