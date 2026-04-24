<?php

declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Session;

$role = (string) Session::get('auth.role', '');

$subscriberMap = [];
foreach ($open_bills as $bill) {
    if (!is_array($bill)) {
        continue;
    }

    $subscriberId = (int) ($bill['subscriber_id'] ?? 0);
    if ($subscriberId <= 0) {
        continue;
    }

    $balanceDue = (float) ($bill['balance_due'] ?? 0);
    if ($balanceDue <= 0) {
        continue;
    }

    if (!isset($subscriberMap[$subscriberId])) {
        $subscriberMap[$subscriberId] = [
            'subscriber_id' => $subscriberId,
            'account_number' => (string) ($bill['account_number'] ?? ''),
            'first_name' => (string) ($bill['first_name'] ?? ''),
            'last_name' => (string) ($bill['last_name'] ?? ''),
            'subscriber_status' => strtolower((string) ($bill['subscriber_status'] ?? 'active')),
            'total_balance' => 0.0,
            'bills' => [],
            'sort_key' => strtolower((string) ($bill['last_name'] ?? '') . ' ' . (string) ($bill['first_name'] ?? '')),
        ];
    }

    $subscriberMap[$subscriberId]['total_balance'] += $balanceDue;
    $subscriberMap[$subscriberId]['bills'][] = [
        'id' => (int) ($bill['id'] ?? 0),
        'billing_month' => (string) ($bill['billing_month'] ?? ''),
        'due_date' => (string) ($bill['due_date'] ?? ''),
        'status' => (string) ($bill['status'] ?? 'unpaid'),
        'balance_due' => $balanceDue,
        'monthly_bill' => (float) ($bill['total_amount'] ?? 0),
    ];
}

$paymentModalSubscribers = array_values($subscriberMap);

usort($paymentModalSubscribers, static function (array $left, array $right): int {
    return strcmp((string) ($left['sort_key'] ?? ''), (string) ($right['sort_key'] ?? ''));
});

foreach ($paymentModalSubscribers as &$subscriber) {
    if (!isset($subscriber['bills']) || !is_array($subscriber['bills'])) {
        $subscriber['bills'] = [];
        continue;
    }

    usort($subscriber['bills'], static function (array $left, array $right): int {
        $leftDate = (string) ($left['due_date'] ?? '');
        $rightDate = (string) ($right['due_date'] ?? '');

        if ($leftDate === $rightDate) {
            return (int) ($left['id'] ?? 0) <=> (int) ($right['id'] ?? 0);
        }

        return strcmp($leftDate, $rightDate);
    });
}
unset($subscriber);

$hasMonthlyModalSubscribers = false;
$hasReactivationModalSubscribers = false;

foreach ($paymentModalSubscribers as $subscriber) {
    $subscriberStatus = str_replace(
        [' ', '-'],
        '_',
        strtolower(trim((string) ($subscriber['subscriber_status'] ?? '')))
    );

    if ($subscriberStatus === 'active') {
        $hasMonthlyModalSubscribers = true;
    }

    if ($subscriberStatus === 'for_reactivation') {
        $hasReactivationModalSubscribers = true;
    }
}

$recordTab = (string) ($filters['record_tab'] ?? 'unpaid');
$paymentRecordTabs = [
    'paid' => 'Paid',
    'unpaid' => 'Unpaid',
    'partial' => 'Partial',
    'reactivation' => 'Reactivation',
    'termination' => 'Termination',
];

$statusBalanceSubscribers = [];

$appCssVersion = (int) (filemtime(base_path('public/assets/css/app.css')) ?: time());
$paymentsJsVersion = (int) (filemtime(base_path('public/assets/js/payments.js')) ?: time());
$paymentModalOpenConfig = [
    'open_mode' => (string) (($payment_modal['open_mode'] ?? '')),
    'subscriber_id' => (int) (($payment_modal['subscriber_id'] ?? 0)),
];
$reactivationPlanOptions = is_array($reactivation_plans ?? null)
    ? array_values(array_filter($reactivation_plans, static fn($plan): bool => is_array($plan) && (float) ($plan['monthly_fee'] ?? 0) > 0))
    : [];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Payments</title>
    <link rel="stylesheet" href="/assets/css/app.css?v=<?= $appCssVersion ?>">
</head>
<body class="app-page">
<?php require base_path('resources/views/partials/nav.php'); ?>
<main class="container">
    <?php require base_path('resources/views/partials/flash.php'); ?>

        <section class="page-hero page-hero-payments">
        <div class="page-hero-head">
            <div>
                <h1>Payment Posting Only</h1>
                <p class="eyebrow payment-hero-eyebrow">Collections Management</p>
            </div>
            <div class="page-hero-actions">
                <div class="payment-launch-row">
                    <button
                        type="button"
                        class="payment-launch-action payment-launch-action-hero"
                        data-open-payment-modal="unpaid"
                        <?= !$hasMonthlyModalSubscribers ? 'disabled' : '' ?>
                    >
                        Post Payment
                    </button>
                    <button
                        type="button"
                        class="payment-launch-action payment-launch-action-hero payment-launch-action-reactivation"
                        data-open-payment-modal="reactivation"
                        <?= !$hasReactivationModalSubscribers ? 'disabled' : '' ?>
                    >
                        Post Reactivation
                    </button>
                </div>
            </div>
        </div>
    </section>  

    <section class="panel">
        <h2 class="panel-title">Filter Collections</h2>
        <p class="panel-subtitle">Filter unpaid balances by due date and prepare Statement of Account output.</p>
        <form method="get" action="/payments">
            <div class="form-grid cols-4">
                <div>
                    <label for="date_from">Due Date From</label>
                    <input id="date_from" type="date" name="date_from" value="<?= e((string) ($filters['date_from'] ?? '')) ?>">
                </div>
                <div>
                    <label for="date_to">Due Date To</label>
                    <input id="date_to" type="date" name="date_to" value="<?= e((string) ($filters['date_to'] ?? '')) ?>">
                </div>
                <div class="field-action">
                    <label>&nbsp;</label>
                    <button type="submit">Apply Filter</button>
                </div>
                <?php if ($role === 'admin'): ?>
                    <div class="field-action">
                        <label>&nbsp;</label>
                        <a class="btn btn-outline link-button" href="/soa">Open SOA View</a>
                    </div>
                <?php endif; ?>
            </div>
        </form>
    </section>
    
    <section class="panel">
        <h2 class="panel-title">Payment Records</h2>
        <p class="panel-subtitle">
            <?php if ($recordTab === 'paid'): ?>
                Subscribers with settled monthly balances. Click a subscriber name to view paid records.
            <?php elseif ($recordTab === 'partial'): ?>
                Subscribers with partially settled balances. Click a subscriber name to view remaining balances.
            <?php elseif ($recordTab === 'reactivation'): ?>
                Subscribers marked for reactivation. Click a subscriber name to open post reactivation payment.
            <?php elseif ($recordTab === 'termination'): ?>
                Subscribers with at least two unpaid months. Click a subscriber name to view all unpaid balances.
            <?php else: ?>
                Subscribers with unpaid balances, including remaining balances from partial payments. Click a subscriber name to open payment posting.
            <?php endif; ?>
        </p>
        <nav class="payment-record-tabs" aria-label="Payment record status tabs">
            <?php foreach ($paymentRecordTabs as $tabKey => $tabLabel): ?>
                <?php
                    $tabQuery = http_build_query([
                        'date_from' => (string) ($filters['date_from'] ?? ''),
                        'date_to' => (string) ($filters['date_to'] ?? ''),
                        'record_tab' => $tabKey,
                    ]);
                ?>
                <a
                    href="/payments<?= $tabQuery !== '' ? '?' . $tabQuery : '' ?>"
                    class="payment-record-tab<?= $recordTab === $tabKey ? ' is-active' : '' ?>"
                    aria-current="<?= $recordTab === $tabKey ? 'page' : 'false' ?>"
                >
                    <?= e($tabLabel) ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="table-wrap">
            <?php
                foreach ($rows as $row) {
                    if (!is_array($row)) {
                        continue;
                    }

                    $subscriberId = (int) ($row['subscriber_id'] ?? 0);
                    $balanceDue = (float) ($row['balance_due'] ?? 0);
                    $billStatus = strtolower((string) ($row['status'] ?? 'unpaid'));

                    if ($subscriberId <= 0) {
                        continue;
                    }

                    if ($recordTab === 'termination' && $balanceDue <= 0) {
                        continue;
                    }

                    $rowAmount = ($recordTab === 'paid' || $recordTab === 'partial')
                        ? (float) ($row['total_paid'] ?? 0)
                        : $balanceDue;

                    if (!isset($statusBalanceSubscribers[$subscriberId])) {
                        $subscriberStatusRaw = strtolower((string) ($row['subscriber_status'] ?? ''));
                        $statusLabel = match ($recordTab) {
                            'paid' => 'paid',
                            'partial' => 'partial',
                            'reactivation' => 'for reactivation',
                            'termination' => $subscriberStatusRaw === 'terminated' ? 'terminated' : 'for termination',
                            default => 'unpaid',
                        };

                        $statusBalanceSubscribers[$subscriberId] = [
                            'subscriber_id' => $subscriberId,
                            'account_number' => (string) ($row['account_number'] ?? ''),
                            'first_name' => (string) ($row['first_name'] ?? ''),
                            'last_name' => (string) ($row['last_name'] ?? ''),
                            'status_label' => $statusLabel,
                            'record_tab' => $recordTab,
                            'unpaid_months' => 0,
                            'balance_count' => 0,
                            'total_balance' => 0.0,
                            'balances' => [],
                            'sort_key' => strtolower((string) ($row['last_name'] ?? '') . ' ' . (string) ($row['first_name'] ?? '')),
                        ];
                    }

                    $statusBalanceSubscribers[$subscriberId]['unpaid_months']++;
                    $statusBalanceSubscribers[$subscriberId]['balance_count']++;
                    $statusBalanceSubscribers[$subscriberId]['total_balance'] += $rowAmount;
                    $statusBalanceSubscribers[$subscriberId]['balances'][] = [
                        'billing_month' => (string) ($row['billing_month'] ?? ''),
                        'due_date' => (string) ($row['due_date'] ?? ''),
                        'paid_at' => (string) ($row['last_payment_at'] ?? ($row['paid_at'] ?? '')),
                        'balance_due' => $rowAmount,
                    ];
                }

                if ($recordTab === 'termination') {
                    $statusBalanceSubscribers = array_values(array_filter(
                        $statusBalanceSubscribers,
                        static fn(array $subscriber): bool => (int) ($subscriber['unpaid_months'] ?? 0) >= 2
                    ));
                } else {
                    $statusBalanceSubscribers = array_values($statusBalanceSubscribers);
                }

                usort($statusBalanceSubscribers, static function (array $left, array $right): int {
                    return strcmp((string) ($left['sort_key'] ?? ''), (string) ($right['sort_key'] ?? ''));
                });

                foreach ($statusBalanceSubscribers as &$subscriber) {
                    if (!isset($subscriber['balances']) || !is_array($subscriber['balances'])) {
                        $subscriber['balances'] = [];
                        continue;
                    }

                    usort($subscriber['balances'], static function (array $left, array $right): int {
                        $leftDate = (string) ($left['paid_at'] ?? '') !== ''
                            ? (string) ($left['paid_at'] ?? '')
                            : (string) ($left['due_date'] ?? '');
                        $rightDate = (string) ($right['paid_at'] ?? '') !== ''
                            ? (string) ($right['paid_at'] ?? '')
                            : (string) ($right['due_date'] ?? '');

                        if ($leftDate === $rightDate) {
                            return strcmp((string) ($left['billing_month'] ?? ''), (string) ($right['billing_month'] ?? ''));
                        }

                        return strcmp($leftDate, $rightDate);
                    });
                }
                unset($subscriber);

                $amountHeading = ($recordTab === 'paid' || $recordTab === 'partial') ? 'Total Paid' : 'Total Balance';
            ?>
            <table>
                <thead>
                    <tr>
                        <th>Subscriber</th>
                        <th>Status</th>
                        <th><?= e($amountHeading) ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($statusBalanceSubscribers === []): ?>
                    <tr>
                        <td colspan="3">
                            <?php if ($recordTab === 'paid'): ?>
                                No paid records found for the selected date range.
                            <?php elseif ($recordTab === 'partial'): ?>
                                No partial records found for the selected date range.
                            <?php elseif ($recordTab === 'reactivation'): ?>
                                No reactivation records found for the selected date range.
                            <?php elseif ($recordTab === 'termination'): ?>
                                No subscribers with two unpaid months found for the selected date range.
                            <?php else: ?>
                                No subscribers with unpaid balances found for the selected date range.
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($statusBalanceSubscribers as $subscriber): ?>
                        <tr>
                            <td>
                                <?php if ($recordTab === 'unpaid' || $recordTab === 'reactivation'): ?>
                                    <?php
                                        $subscriberId = (int) ($subscriber['subscriber_id'] ?? 0);
                                        $openPaymentMode = $recordTab === 'reactivation' ? 'reactivation' : 'unpaid';
                                        $modalQuery = http_build_query([
                                            'date_from' => (string) ($filters['date_from'] ?? ''),
                                            'date_to' => (string) ($filters['date_to'] ?? ''),
                                            'record_tab' => $recordTab,
                                            'open_payment_modal' => $openPaymentMode,
                                            'subscriber_id' => $subscriberId,
                                        ]);
                                    ?>
                                    <a
                                        href="/payments<?= $modalQuery !== '' ? '?' . e($modalQuery) : '' ?>"
                                        class="termination-name-button"
                                    >
                                        <?= e((string) $subscriber['last_name']) ?>, <?= e((string) $subscriber['first_name']) ?>
                                    </a>
                                <?php else: ?>
                                    <button
                                        type="button"
                                        class="termination-name-button"
                                        data-open-termination-modal
                                        data-termination-subscriber-id="<?= (int) ($subscriber['subscriber_id'] ?? 0) ?>"
                                    >
                                        <?= e((string) $subscriber['last_name']) ?>, <?= e((string) $subscriber['first_name']) ?>
                                    </button>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php $statusLabel = (string) ($subscriber['status_label'] ?? 'unpaid'); ?>
                                <?php
                                    $statusChipClass = 'is-disconnected';
                                    if ($statusLabel === 'paid' || $statusLabel === 'active') {
                                        $statusChipClass = 'is-active';
                                    } elseif ($statusLabel === 'terminated') {
                                        $statusChipClass = 'is-terminated';
                                    } elseif (
                                        $statusLabel === 'for reactivation'
                                        || $statusLabel === 'reactivation'
                                        || $statusLabel === 'partial'
                                    ) {
                                        $statusChipClass = 'is-reactivated';
                                    }
                                ?>
                                <span class="status-chip <?= $statusChipClass ?>">
                                    <?= e($statusLabel) ?>
                                </span>
                            </td>
                            <td><?= money((float) ($subscriber['total_balance'] ?? 0)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>

<div class="modal" id="termination-balance-modal" data-termination-modal hidden>
    <div class="modal-backdrop" data-close-termination-modal></div>
    <section class="modal-dialog termination-balance-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="termination-balance-title">
        <header class="modal-header">
            <div>
                <h2 id="termination-balance-title" class="panel-title">Subscriber Balances</h2>
                <p class="panel-subtitle" data-termination-modal-name>-</p>
            </div>
            <button type="button" class="modal-close" aria-label="Close termination balance modal" data-close-termination-modal>
                <span aria-hidden="true">&times;</span>
            </button>
        </header>

        <div class="modal-form termination-balance-modal-content">
            <p class="termination-balance-modal-meta" data-termination-modal-meta>-</p>
            <div class="table-wrap termination-balance-modal-table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th id="termination-balance-period-header">Due Date / Billing Month</th>
                            <th id="termination-balance-amount-header">Balance</th>
                        </tr>
                    </thead>
                    <tbody data-termination-modal-list></tbody>
                </table>
            </div>
        </div>
    </section>
</div>


<div class="modal" id="payment-post-modal" data-payment-modal hidden>
    <div class="modal-backdrop" data-close-payment-modal></div>
    <section class="modal-dialog payment-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="payment-post-title">
        <header class="modal-header">
            <div>
                <h2 id="payment-post-title" class="panel-title" data-payment-modal-title>Post Payment</h2>
                <p class="panel-subtitle" data-payment-modal-subtitle>Select a subscriber with unpaid balance, then submit payment details.</p>
            </div>
            <button type="button" class="modal-close" aria-label="Close payment modal" data-close-payment-modal>
                <span aria-hidden="true">&times;</span>
            </button>
        </header>

        <div class="payment-modal-layout">
            <aside class="payment-subscriber-pane" aria-label="Subscribers with unpaid balance">
                <h3 class="form-block-title">Subscribers with Balance</h3>

                <div class="payment-subscriber-search-wrap">
                    <label for="payment_subscriber_search" class="payment-subscriber-search-label">Search Subscriber</label>
                    <input
                        id="payment_subscriber_search"
                        type="search"
                        class="payment-subscriber-search"
                        placeholder="Search name or account #"
                        autocomplete="off"
                        data-payment-search
                    >
                </div>

                <div class="payment-subscriber-list">
                    <?php if ($paymentModalSubscribers === []): ?>
                        <p class="muted">No unpaid subscribers found.</p>
                    <?php else: ?>
                        <?php foreach ($paymentModalSubscribers as $index => $subscriber): ?>
                            <?php
                                $subscriberName = (string) ($subscriber['last_name'] ?? '') . ', ' . (string) ($subscriber['first_name'] ?? '');
                                $accountNumber = (string) ($subscriber['account_number'] ?? '');
                                $searchText = strtolower(trim($subscriberName . ' ' . $accountNumber));
                            ?>
                            <button
                                type="button"
                                class="payment-subscriber-item <?= $index === 0 ? 'is-active' : '' ?>"
                                data-payment-subscriber-id="<?= (int) ($subscriber['subscriber_id'] ?? 0) ?>"
                                data-payment-search-text="<?= e($searchText) ?>"
                                aria-pressed="<?= $index === 0 ? 'true' : 'false' ?>"
                            >
                                <span class="payment-subscriber-name">
                                    <?= e($subscriberName) ?>
                                </span>
                                <span class="payment-subscriber-meta">Acct # <?= e($accountNumber) ?></span>
                                <span class="payment-subscriber-balance"><?= money((float) ($subscriber['total_balance'] ?? 0)) ?></span>
                            </button>
                        <?php endforeach; ?>
                        <p class="payment-subscriber-empty" data-payment-search-empty hidden>No subscribers match your search.</p>
                    <?php endif; ?>
                </div>
            </aside>

            <form method="post" action="/payments" class="form-stack modal-form payment-modal-form">
                <?= Csrf::field() ?>
                <input type="hidden" name="payment_mode" value="unpaid" data-payment-mode>
                <input type="hidden" name="bill_id" value="" data-payment-bill-id>
                <input type="hidden" name="reactivation_subscriber_id" value="" data-reactivation-subscriber-id>

                <section
                    class="form-block modal-tab-panel is-active"
                    id="payment-panel-unpaid"
                    data-payment-panel="unpaid"
                >
                    <h3 class="form-block-title">Payment Information</h3>
                    <div class="payment-selected-summary">
                        <p>
                            <span>Subscriber</span>
                            <strong data-payment-selected-name>-</strong>
                        </p>
                        <p>
                            <span>Account #</span>
                            <strong data-payment-selected-account>-</strong>
                        </p>
                        <p>
                            <span>Total Outstanding</span>
                            <strong data-payment-selected-total>-</strong>
                        </p>
                        <p>
                            <span>Selected Billing Month</span>
                            <strong data-payment-selected-due>-</strong>
                        </p>
                    </div>

                    <div class="form-grid cols-2">
                        <div>
                            <label for="payment_modal_bill_select">Bill to Pay</label>
                            <select id="payment_modal_bill_select" data-payment-bill-select required></select>
                        </div>
                        <div>
                            <label for="payment_modal_bill_balance">Selected Bill Balance</label>
                            <input id="payment_modal_bill_balance" type="text" data-payment-bill-balance readonly class="computed-field">
                        </div>
                        <div>
                            <label for="payment_modal_amount_paid">Amount Paid</label>
                            <input id="payment_modal_amount_paid" type="number" min="0.01" step="0.01" name="amount_paid" required>
                        </div>
                        <div>
                            <label for="payment_modal_or_number">OR Number</label>
                            <input id="payment_modal_or_number" type="text" name="or_number" maxlength="40" required>
                        </div>
                    </div>

                    <div class="form-grid">
                        <div>
                            <label for="payment_modal_notes">Notes</label>
                            <input id="payment_modal_notes" type="text" name="notes" placeholder="Optional remarks">
                        </div>
                    </div>
                </section>

                <section
                    class="form-block modal-tab-panel"
                    id="payment-panel-reactivation"
                    data-payment-panel="reactivation"
                    hidden
                >
                    <h3 class="form-block-title">Reactivation Payment</h3>
                    <p class="status-modal-meta">
                        Settle all unpaid balances plus 10% of the monthly bill. Once settlement amount is complete, plan selection appears for upgrade or downgrade.
                    </p>

                    <div class="payment-selected-summary">
                        <p>
                            <span>Subscriber</span>
                            <strong data-reactivation-selected-name>-</strong>
                        </p>
                        <p>
                            <span>Account #</span>
                            <strong data-reactivation-selected-account>-</strong>
                        </p>
                        <p>
                            <span>Total Outstanding</span>
                            <strong data-reactivation-outstanding>-</strong>
                        </p>
                        <p>
                            <span>Monthly Bill</span>
                            <strong data-reactivation-monthly-bill>-</strong>
                        </p>
                        <p>
                            <span>Selected Plan</span>
                            <strong data-reactivation-selected-plan>-</strong>
                        </p>
                        <p>
                            <span>Additional Fee (10%)</span>
                            <strong data-reactivation-fee>-</strong>
                        </p>
                        <p>
                            <span>Total Required</span>
                            <strong data-reactivation-required>-</strong>
                        </p>
                    </div>

                    <div class="form-grid cols-2">
                        <div>
                            <label for="payment_reactivation_amount_paid">Amount Paid</label>
                            <input id="payment_reactivation_amount_paid" type="number" min="0.01" step="0.01" name="reactivation_amount_paid">
                        </div>
                        <div>
                            <label for="payment_reactivation_or_number">OR Number</label>
                            <input id="payment_reactivation_or_number" type="text" name="reactivation_or_number" maxlength="40">
                        </div>
                    </div>

                    <div class="form-grid">
                        <div>
                            <label for="payment_reactivation_notes">Notes</label>
                            <input id="payment_reactivation_notes" type="text" name="reactivation_notes" placeholder="Optional remarks">
                        </div>
                    </div>

                    <section data-reactivation-plan-stage hidden>
                        <p class="status-modal-meta">
                            Settlement amount matched. Select the plan to apply after reactivation.
                        </p>
                        <div class="form-grid cols-2">
                            <div>
                                <label for="payment_reactivation_new_plan_name">Plan After Reactivation</label>
                                <select id="payment_reactivation_new_plan_name" name="reactivation_new_plan_name" data-reactivation-new-plan>
                                    <option value="">Keep current plan</option>
                                    <?php foreach ($reactivationPlanOptions as $planOption): ?>
                                        <?php
                                            $planName = trim((string) ($planOption['name'] ?? ''));
                                            $planMonthlyFee = (float) ($planOption['monthly_fee'] ?? 0);
                                            if ($planName === '' || $planMonthlyFee <= 0) {
                                                continue;
                                            }
                                        ?>
                                        <option
                                            value="<?= e($planName) ?>"
                                            data-monthly-fee="<?= e(number_format($planMonthlyFee, 2, '.', '')) ?>"
                                        >
                                            <?= e($planName) ?> (<?= money($planMonthlyFee) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </section>
                </section>

                <div class="form-actions modal-form-actions">
                    <button type="button" class="btn-outline" data-close-payment-modal>Cancel</button>
                    <button type="submit" data-submit-payment>Post Payment</button>
                </div>
            </form>
        </div>
    </section>
</div>

<script type="application/json" id="payment-modal-subscribers-data"><?= json_encode($paymentModalSubscribers, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<script type="application/json" id="payment-modal-open-config"><?= json_encode($paymentModalOpenConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<script type="application/json" id="termination-balance-data"><?= json_encode($statusBalanceSubscribers, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<script src="/assets/js/payments.js?v=<?= $paymentsJsVersion ?>" defer></script>
</body>
</html>
