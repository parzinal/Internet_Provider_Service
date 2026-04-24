<?php

declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Session;

$role = (string) Session::get('auth.role', '');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Subscribers</title>
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="app-page">
<?php require base_path('resources/views/partials/nav.php'); ?>
<main class="container">
    <?php require base_path('resources/views/partials/flash.php'); ?>

    <section class="page-hero">
        <p class="eyebrow">Subscriber Management</p>
        <h1>Subscriber Masterlist and Status Monitoring</h1>
        <p>
            Manage subscriber profiles, service rates, and account status in one place.
        </p>
    </section>

    <section class="panel">
        <div class="masterlist-header">
            <div>
                <h2 class="panel-title">Subscriber Masterlist</h2>
                <p class="panel-subtitle">Complete subscriber records with monthly service and account status.</p>
            </div>
            <?php if (in_array($role, ['admin', 'front_desk'], true)): ?>
                <a class="btn link-button" href="/subscribers/create">
                    Add Subscriber
                </a>
            <?php endif; ?>
        </div>

        <form method="get" action="/subscribers" class="masterlist-filters">
            <div class="masterlist-filter-shell">
                <div class="form-grid cols-3 masterlist-filter-fields">
                    <div>
                        <label for="filter_name">Name</label>
                        <input id="filter_name" type="text" name="name" placeholder="First or last name" value="<?= e((string) ($filters['name'] ?? '')) ?>">
                    </div>
                    <div>
                        <label for="filter_status">Status</label>
                        <select id="filter_status" name="status">
                            <option value="">All Status</option>
                            <?php foreach (['active', 'for_reactivation', 'terminated'] as $status): ?>
                                <option value="<?= e($status) ?>" <?= (($filters['status'] ?? '') === $status) ? 'selected' : '' ?>>
                                    <?= e(str_replace('_', ' ', ucwords($status, '_'))) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="filter_address">Address</label>
                        <input id="filter_address" type="text" name="address" placeholder="Street or area" value="<?= e((string) ($filters['address'] ?? '')) ?>">
                    </div>
                </div>
                <div class="masterlist-filter-actions">
                    <button type="submit">Apply Filter</button>
                    <a class="btn-outline link-button" href="/subscribers">Reset</a>
                </div>
            </div>
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Account #</th>
                        <th>Name</th>
                        <th>Status</th>
                        <th>Type</th>
                        <th>Plan</th>
                        <th>Address</th>
                        <th>Monthly Fee</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <?php
                        $status = (string) $row['status'];
                        $statusClass = match ($status) {
                            'active' => 'status-chip is-active',
                            'for_reactivation', 'reactivated', 'reactivation', 'disconnected' => 'status-chip is-reactivated',
                            'terminated' => 'status-chip is-terminated',
                            default => 'status-chip',
                        };
                        $statusLabel = str_replace('_', ' ', ucwords(strtolower($status), '_'));
                        $subscriberType = (string) ($row['subscriber_type'] ?? 'new_subscriber');
                        $subscriberTypeClass = $subscriberType === 'regular'
                            ? 'status-chip type-chip is-regular-subscriber'
                            : 'status-chip type-chip is-new-subscriber';
                        $subscriberTypeLabel = $subscriberType === 'regular' ? 'Regular' : 'New Subscriber';
                        $monthly = (float) $row['cable_fee'] + (float) $row['internet_fee'];
                        $subscriberName = (string) $row['last_name'] . ', ' . (string) $row['first_name'];
                        $subscriberAddress = trim((string) ($row['address'] ?? ''));
                        $subscriberPlan = trim((string) ($row['plan_name'] ?? ''));
                        if ($subscriberAddress === '') {
                            $subscriberAddress = '-';
                        }
                        if ($subscriberPlan === '') {
                            $subscriberPlan = '-';
                        }
                    ?>
                    <tr
                        class="subscriber-clickable-row"
                        tabindex="0"
                        role="button"
                        aria-label="View subscriber details for <?= e($subscriberName) ?>"
                        data-open-subscriber-details
                        data-subscriber-id="<?= (int) $row['id'] ?>"
                        data-subscriber-name="<?= e($subscriberName) ?>"
                        data-account-number="<?= e((string) $row['account_number']) ?>"
                    >
                        <td><?= (int) $row['id'] ?></td>
                        <td><?= e((string) $row['account_number']) ?></td>
                        <td><span class="subscriber-row-name"><?= e($subscriberName) ?></span></td>
                        <td><span class="<?= e($statusClass) ?>"><?= e($statusLabel) ?></span></td>
                        <td><span class="<?= e($subscriberTypeClass) ?>"><?= e($subscriberTypeLabel) ?></span></td>
                        <td><?= e($subscriberPlan) ?></td>
                        <td class="subscriber-address-cell"><?= e($subscriberAddress) ?></td>
                        <td><?= money($monthly) ?></td>
                        <td>
                            <?php if (in_array($role, ['admin', 'front_desk'], true)): ?>
                                <div class="table-actions">
                                    <button
                                        type="button"
                                        class="icon-action-btn is-edit"
                                        data-edit-subscriber
                                        title="Edit subscriber"
                                        aria-label="Edit subscriber"
                                        data-subscriber-id="<?= (int) $row['id'] ?>"
                                        data-account-number="<?= e((string) $row['account_number']) ?>"
                                        data-first-name="<?= e((string) $row['first_name']) ?>"
                                        data-last-name="<?= e((string) $row['last_name']) ?>"
                                        data-middle-name="<?= e((string) ($row['middle_name'] ?? '')) ?>"
                                        data-status="<?= e((string) $row['status']) ?>"
                                        data-subscriber-type="<?= e((string) ($row['subscriber_type'] ?? 'new_subscriber')) ?>"
                                        data-plan-name="<?= e((string) ($row['plan_name'] ?? '')) ?>"
                                        data-id-type="<?= e((string) ($row['id_type'] ?? 'other')) ?>"
                                        data-contact-number="<?= e((string) ($row['contact_number'] ?? '')) ?>"
                                        data-email="<?= e((string) ($row['email'] ?? '')) ?>"
                                        data-address="<?= e((string) ($row['address'] ?? '')) ?>"
                                        data-total-cable-meters="<?= e((string) ($row['total_cable_meters'] ?? '0')) ?>"
                                        data-free-cable-meters="<?= e((string) ($row['free_cable_meters'] ?? '0')) ?>"
                                        data-extra-meter-rate="<?= e((string) ($row['extra_meter_rate'] ?? '0')) ?>"
                                        data-cable-fee="<?= e((string) ($row['cable_fee'] ?? '0')) ?>"
                                        data-internet-fee="<?= e((string) ($row['internet_fee'] ?? '0')) ?>"
                                        data-due-day-override="<?= e((string) ($row['due_day_override'] ?? '')) ?>"
                                        data-modem-cost="<?= e((string) ($row['modem_cost'] ?? '0')) ?>"
                                        data-misc-fee="<?= e((string) ($row['misc_fee'] ?? '0')) ?>"
                                    >
                                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                            <path d="M4 20h4l10-10-4-4L4 16v4z"></path>
                                            <path d="M13 7l4 4"></path>
                                        </svg>
                                    </button>
                                    <form method="post" action="/subscribers/delete" data-subscriber-delete-form>
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="subscriber_id" value="<?= (int) $row['id'] ?>">
                                        <button
                                            type="submit"
                                            class="icon-action-btn is-delete"
                                            title="Delete subscriber"
                                            aria-label="Delete subscriber"
                                            data-open-delete-subscriber-alert
                                            data-delete-subscriber-name="<?= e($subscriberName) ?>"
                                            data-delete-subscriber-account="<?= e((string) $row['account_number']) ?>"
                                        >
                                            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                                <path d="M4 7h16"></path>
                                                <path d="M9 7V5h6v2"></path>
                                                <path d="M7 7l1 12h8l1-12"></path>
                                                <path d="M10 11v5"></path>
                                                <path d="M14 11v5"></path>
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            <?php else: ?>
                                <span class="muted">View only</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>

<div class="modal" id="add-subscriber-modal" data-subscriber-modal hidden>
    <div class="modal-backdrop" data-close-add-subscriber></div>
    <section class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="add-subscriber-title">
        <header class="modal-header">
            <div>
                <h2 id="add-subscriber-title" class="panel-title">Add New Subscriber</h2>
                <p class="panel-subtitle">Capture profile information, service pricing, and installation values.</p>
            </div>
            <button type="button" class="modal-close" aria-label="Close add subscriber form" data-close-add-subscriber>
                <span aria-hidden="true">&times;</span>
            </button>
        </header>

        <form method="post" action="/subscribers" enctype="multipart/form-data" class="form-stack modal-form">
            <?= Csrf::field() ?>
            <input type="hidden" name="subscriber_id" value="" data-subscriber-id-field>
            <input type="hidden" id="status" name="status" value="active">

            <div class="modal-tabs" role="tablist" aria-label="Subscriber form sections">
                <button
                    type="button"
                    class="modal-tab is-active"
                    role="tab"
                    id="subscriber-tab-identity"
                    aria-controls="subscriber-panel-identity"
                    aria-selected="true"
                    data-modal-tab="identity"
                >
                    Identity
                </button>
                <button
                    type="button"
                    class="modal-tab"
                    role="tab"
                    id="subscriber-tab-contact"
                    aria-controls="subscriber-panel-contact"
                    aria-selected="false"
                    tabindex="-1"
                    data-modal-tab="contact"
                >
                    Contact
                </button>
                <button
                    type="button"
                    class="modal-tab"
                    role="tab"
                    id="subscriber-tab-installation"
                    aria-controls="subscriber-panel-installation"
                    aria-selected="false"
                    tabindex="-1"
                    data-modal-tab="installation"
                >
                    Installation
                </button>
                <button
                    type="button"
                    class="modal-tab"
                    role="tab"
                    id="subscriber-tab-pricing"
                    aria-controls="subscriber-panel-pricing"
                    aria-selected="false"
                    tabindex="-1"
                    data-modal-tab="pricing"
                >
                    Pricing
                </button>
            </div>

            <section
                class="form-block modal-tab-panel is-active"
                id="subscriber-panel-identity"
                data-modal-panel="identity"
                role="tabpanel"
                aria-labelledby="subscriber-tab-identity"
            >
                <h3 class="form-block-title">Subscriber Identity</h3>
                <div class="form-grid cols-3">
                    <div>
                        <label for="account_number">Account Number</label>
                        <input id="account_number" name="account_number" placeholder="e.g. SUB-10023" required>
                    </div>
                    <div>
                        <label for="first_name">First Name</label>
                        <input id="first_name" name="first_name" required>
                    </div>
                    <div>
                        <label for="last_name">Last Name</label>
                        <input id="last_name" name="last_name" required>
                    </div>
                    <div>
                        <label for="middle_name">Middle Name</label>
                        <input id="middle_name" name="middle_name">
                    </div>

                    <div>
                        <label for="subscriber_type">Subscriber Type (Auto)</label>
                        <select id="subscriber_type" disabled>
                            <option value="new_subscriber">New Subscriber</option>
                            <option value="regular">Regular</option>
                        </select>
                    </div>
                </div>

                <div class="form-grid cols-3">
                    <div>
                        <label for="plan_name">Plan</label>
                        <input id="plan_name" name="plan_name" maxlength="80" placeholder="e.g. Fiber 100 Mbps" required>
                    </div>
                    <div>
                        <label for="id_type">ID Type</label>
                        <select id="id_type" name="id_type" required>
                            <option value="national_id">National ID</option>
                            <option value="driver_license">Driver License</option>
                            <option value="passport">Passport</option>
                            <option value="umid">UMID</option>
                            <option value="voter_id">Voter ID</option>
                            <option value="postal_id">Postal ID</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div>
                        <label for="id_photo">Photo of ID (Optional Update)</label>
                        <input
                            id="id_photo"
                            name="id_photo"
                            type="file"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                        >
                        <small class="field-help">Leave empty to keep the current photo.</small>
                    </div>
                </div>
            </section>

            <section
                class="form-block modal-tab-panel"
                id="subscriber-panel-contact"
                data-modal-panel="contact"
                role="tabpanel"
                aria-labelledby="subscriber-tab-contact"
                hidden
            >
                <h3 class="form-block-title">Contact Details</h3>
                <div class="form-grid cols-3">
                    <div>
                        <label for="contact_number">Contact Number</label>
                        <input id="contact_number" name="contact_number" placeholder="09xx xxx xxxx">
                    </div>
                    <div>
                        <label for="email">Email</label>
                        <input id="email" type="email" name="email">
                    </div>
                    <div>
                        <label for="address">Address</label>
                        <input id="address" name="address">
                    </div>
                </div>
            </section>

            <section
                class="form-block modal-tab-panel"
                id="subscriber-panel-installation"
                data-modal-panel="installation"
                role="tabpanel"
                aria-labelledby="subscriber-tab-installation"
                hidden
            >
                <h3 class="form-block-title">Installation and Cable Configuration</h3>
                <div class="form-grid cols-3">
                    <div>
                        <label for="total_cable_meters">Total Cable Meters</label>
                        <input id="total_cable_meters" name="total_cable_meters" type="number" min="0" step="0.01" value="50">
                    </div>
                    <div>
                        <label for="free_cable_meters">Free Cable Meters</label>
                        <input id="free_cable_meters" name="free_cable_meters" type="number" min="0" step="0.01" value="<?= e((string) config('billing.default_free_cable_meters', 50)) ?>">
                    </div>
                    <div>
                        <label for="extra_meter_rate">Extra Meter Rate</label>
                        <input id="extra_meter_rate" name="extra_meter_rate" type="number" min="0" step="0.01" value="<?= e((string) config('billing.default_extra_meter_rate', 10)) ?>">
                    </div>
                </div>
            </section>

            <section
                class="form-block modal-tab-panel"
                id="subscriber-panel-pricing"
                data-modal-panel="pricing"
                role="tabpanel"
                aria-labelledby="subscriber-tab-pricing"
                hidden
            >
                <h3 class="form-block-title">Service Pricing</h3>
                <div class="form-grid cols-2">
                    <div>
                        <label for="cable_fee">Cable Fee (Installation, Auto Computed)</label>
                        <input
                            id="cable_fee"
                            name="cable_fee"
                            type="number"
                            min="0"
                            step="0.01"
                            value="0"
                            readonly
                            class="computed-field"
                        >
                    </div>
                    <div>
                        <label for="due_day_override">Due Day Override (1-30)</label>
                        <input id="due_day_override" name="due_day_override" type="number" min="1" max="30">
                    </div>
                </div>
                <input type="hidden" id="internet_fee" name="internet_fee" value="<?= e((string) config('billing.default_internet_fee', 250)) ?>">
                <div class="form-grid cols-2">
                    <div>
                        <label for="modem_cost">ONU/Modem or Converter Cost (Installation)</label>
                        <input id="modem_cost" name="modem_cost" type="number" min="0" step="0.01" value="0">
                    </div>
                    <div>
                        <label for="misc_fee">Installation Fee (Regular; set 0 if free)</label>
                        <input id="misc_fee" name="misc_fee" type="number" min="0" step="0.01" value="0">
                    </div>
                </div>
            </section>

            <div class="form-actions modal-form-actions">
                <button type="button" class="btn-outline" data-close-add-subscriber>Cancel</button>
                <button type="button" class="btn-outline" data-modal-prev-section>Previous</button>
                <button type="button" class="btn-secondary" data-modal-next-section>Next</button>
                <button type="submit" data-save-subscriber-button>Save Subscriber</button>
            </div>
        </form>
    </section>
</div>

<div class="modal" id="subscriber-details-modal" data-subscriber-details-modal hidden>
    <div class="modal-backdrop" data-close-subscriber-details></div>
    <section class="modal-dialog subscriber-details-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="subscriber-details-title">
        <header class="modal-header">
            <div>
                <h2 id="subscriber-details-title" class="panel-title" data-subscriber-details-title>Subscriber Details</h2>
                <p class="panel-subtitle" data-subscriber-details-subtitle>Complete profile and posted payment history.</p>
            </div>
            <button type="button" class="modal-close" aria-label="Close subscriber details" data-close-subscriber-details>
                <span aria-hidden="true">&times;</span>
            </button>
        </header>   

        <div class="modal-form subscriber-details-content">
            <div class="modal-tabs subscriber-details-tabs" role="tablist" aria-label="Subscriber details sections">
                <button
                    type="button"
                    class="modal-tab is-active"
                    role="tab"
                    id="subscriber-details-tab-info"
                    aria-controls="subscriber-details-panel-info"
                    aria-selected="true"
                    data-subscriber-details-tab="info"
                >
                    <span class="subscriber-details-tab-label">Subscriber Info</span>
                    <span class="subscriber-details-tab-hint">Profile, plan, and service details</span>
                </button>
                <button
                    type="button"
                    class="modal-tab"
                    role="tab"
                    id="subscriber-details-tab-bills"
                    aria-controls="subscriber-details-panel-bills"
                    aria-selected="false"
                    tabindex="-1"
                    data-subscriber-details-tab="bills"
                >
                    <span class="subscriber-details-tab-label">Bill List</span>
                    <span class="subscriber-details-tab-hint">Paid and unpaid billing records</span>
                </button>
            </div>

            <section
                class="form-block modal-tab-panel is-active"
                id="subscriber-details-panel-info"
                data-subscriber-details-panel="info"
                role="tabpanel"
                aria-labelledby="subscriber-details-tab-info"
            >
                <h3 class="form-block-title">Subscriber Information</h3>
                <p class="status-modal-meta" data-subscriber-details-meta>Select a subscriber to view complete details.</p>
                <p class="subscriber-details-feedback" data-subscriber-details-feedback hidden></p>

                <dl class="subscriber-details-grid">
                    <div class="subscriber-details-item"><dt>Account #</dt><dd data-subscriber-field="account_number">-</dd></div>
                    <div class="subscriber-details-item"><dt>Full Name</dt><dd data-subscriber-field="full_name">-</dd></div>
                    <div class="subscriber-details-item"><dt>Status</dt><dd data-subscriber-field="status">-</dd></div>
                    <div class="subscriber-details-item"><dt>Subscriber Type</dt><dd data-subscriber-field="subscriber_type">-</dd></div>
                    <div class="subscriber-details-item"><dt>Plan</dt><dd data-subscriber-field="plan_name">-</dd></div>
                    <div class="subscriber-details-item"><dt>ID Type</dt><dd data-subscriber-field="id_type">-</dd></div>
                    <div class="subscriber-details-item"><dt>ID Photo</dt><dd><a href="#" target="_blank" rel="noopener noreferrer" data-subscriber-photo-link hidden>View uploaded ID photo</a><span data-subscriber-photo-empty>-</span></dd></div>
                    <div class="subscriber-details-item"><dt>Contact Number</dt><dd data-subscriber-field="contact_number">-</dd></div>
                    <div class="subscriber-details-item"><dt>Email</dt><dd data-subscriber-field="email">-</dd></div>
                    <div class="subscriber-details-item"><dt>Address</dt><dd data-subscriber-field="address">-</dd></div>
                    <div class="subscriber-details-item"><dt>Activated At</dt><dd data-subscriber-field="activated_at">-</dd></div>
                    <div class="subscriber-details-item"><dt>Created At</dt><dd data-subscriber-field="created_at">-</dd></div>
                    <div class="subscriber-details-item"><dt>Total Cable Meters</dt><dd data-subscriber-field="total_cable_meters">-</dd></div>
                    <div class="subscriber-details-item"><dt>Free Cable Meters</dt><dd data-subscriber-field="free_cable_meters">-</dd></div>
                    <div class="subscriber-details-item"><dt>Extra Meter Rate</dt><dd data-subscriber-field="extra_meter_rate">-</dd></div>
                    <div class="subscriber-details-item"><dt>Cable Fee</dt><dd data-subscriber-field="cable_fee">-</dd></div>
                    <div class="subscriber-details-item"><dt>Internet Fee</dt><dd data-subscriber-field="internet_fee">-</dd></div>
                    <div class="subscriber-details-item"><dt>Modem Cost</dt><dd data-subscriber-field="modem_cost">-</dd></div>
                    <div class="subscriber-details-item"><dt>Misc Fee</dt><dd data-subscriber-field="misc_fee">-</dd></div>
                    <div class="subscriber-details-item"><dt>Due Day Override</dt><dd data-subscriber-field="due_day_override">-</dd></div>
                    <div class="subscriber-details-item"><dt>Combined Monthly Fee</dt><dd data-subscriber-field="monthly_fee">-</dd></div>
                </dl>

                <?php if ($role !== 'front_desk'): ?>
                    <div class="subscriber-status-action-row">
                        <p class="subscriber-status-action-label">Update Status</p>
                        <form method="post" action="/subscribers/update-status" class="subscriber-status-action-buttons">
                            <?= Csrf::field() ?>
                            <input type="hidden" name="subscriber_id" value="" data-details-status-subscriber-id>
                            <button
                                type="submit"
                                class="btn-outline subscriber-status-action is-active"
                                name="status"
                                value="active"
                                data-details-status-action="active"
                                disabled
                            >
                                Active
                            </button>
                            <button
                                type="submit"
                                class="btn-outline subscriber-status-action is-inactive"
                                name="status"
                                value="for_reactivation"
                                data-details-status-action="inactive"
                                disabled
                            >
                                Inactive
                            </button>
                            <button
                                type="button"
                                class="btn-outline subscriber-status-action is-reactivation"
                                data-details-status-action="for_reactivation"
                                data-go-reactivation-payment
                                disabled
                            >
                                Reactivation
                            </button>
                            <button
                                type="submit"
                                class="btn-outline subscriber-status-action is-terminated"
                                name="status"
                                value="terminated"
                                data-details-status-action="terminated"
                                disabled
                            >
                                Terminated
                            </button>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="subscriber-status-action-row">
                        <p class="subscriber-status-action-label">Update Status</p>
                        <p class="muted">Status updates are disabled for Front Desk accounts.</p>
                    </div>
                <?php endif; ?>
            </section>

            <section
                class="form-block modal-tab-panel"
                id="subscriber-details-panel-bills"
                data-subscriber-details-panel="bills"
                role="tabpanel"
                aria-labelledby="subscriber-details-tab-bills"
                hidden
            >
                <div class="subscriber-payment-head">
                    <h3 class="form-block-title">Bill List (Paid and Unpaid)</h3>
                    <div class="subscriber-payment-actions">
                        <p class="subscriber-payment-summary" data-subscriber-payment-summary>No bill records yet.</p>
                        <button type="button" class="btn-outline" data-subscriber-print-bills disabled>Print Bills</button>
                    </div>
                </div>
                <div class="table-wrap subscriber-payment-table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Type</th>
                                <th>Billing Month</th>
                                <th>Date</th>
                                <th>OR #</th>
                                <th>Amount</th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody data-subscriber-payment-list>
                            <tr>
                                <td colspan="6" class="muted">Select a subscriber to view bill history.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </section>
</div>

<div class="modal" id="subscriber-delete-modal" data-subscriber-delete-modal hidden>
    <div class="modal-backdrop" data-close-delete-subscriber></div>
    <section class="modal-dialog is-compact" role="dialog" aria-modal="true" aria-labelledby="subscriber-delete-title">
        <header class="modal-header">
            <div>
                <h2 id="subscriber-delete-title" class="panel-title">Delete Subscriber</h2>
                <p class="panel-subtitle">This action permanently removes the subscriber and related records.</p>
            </div>
            <button type="button" class="modal-close" aria-label="Close delete subscriber popup" data-close-delete-subscriber>
                <span aria-hidden="true">&times;</span>
            </button>
        </header>

        <div class="modal-form">
            <p class="subscriber-delete-modal-message" data-delete-subscriber-message>
                Are you sure you want to delete this subscriber?
            </p>
            <div class="form-actions modal-form-actions subscriber-delete-modal-actions">
                <button type="button" class="btn-outline" data-close-delete-subscriber>Cancel</button>
                <button type="button" class="subscriber-delete-confirm-btn" data-confirm-delete-subscriber>Delete Subscriber</button>
            </div>
        </div>
    </section>
</div>

<script src="/assets/js/subscribers.js" defer></script>
</body>
</html>