<?php

declare(strict_types=1);

use App\Core\Csrf;

$planOptions = isset($plans) && is_array($plans)
    ? array_values(array_filter($plans, static fn (mixed $plan): bool => is_array($plan) && (string) ($plan['name'] ?? '') !== ''))
    : [];

if ($planOptions === []) {
    $planOptions = [
        [
            'name' => '100Mbps Package',
            'monthly_fee' => 2500,
            'description' => 'Internet + Cable TV 100Mbps',
            'display_order' => 1,
        ],
        [
            'name' => '50Mbps Package',
            'monthly_fee' => 1500,
            'description' => 'Internet + Cable TV 50Mbps',
            'display_order' => 2,
        ],
        [
            'name' => 'Cable TV Only',
            'monthly_fee' => 250,
            'description' => 'Cable TV only',
            'display_order' => 3,
        ],
    ];
}

$defaultPlan = $planOptions[0];
$defaultPlanName = (string) ($defaultPlan['name'] ?? 'Cable');
$defaultPlanAmount = (float) ($defaultPlan['monthly_fee'] ?? 250);
$activationDateDefault = date('Y-m-d');
if ((int) date('j') > 30) {
    $activationDateDefault = date('Y-m-30');
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Add Subscriber</title>
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="app-page">
<?php require base_path('resources/views/partials/nav.php'); ?>
<main class="container">
    <?php require base_path('resources/views/partials/flash.php'); ?>

    <section class="page-hero">
        <p class="eyebrow">Subscriber Onboarding</p>
        <h1>Add New Subscriber</h1>
        <p>Complete identity, contact, installation, and pricing details in this full-page form.</p>
    </section>

    <section class="panel subscriber-create-shell">
        <div class="subscriber-create-header">
            <div>
                <h2 class="panel-title">New Subscriber Profile</h2>
                <p class="panel-subtitle">Create a complete subscriber record with service and billing defaults.</p>
            </div>
            <a class="btn btn-outline link-button" href="/subscribers">Back to Masterlist</a>
        </div>

        <form method="post" action="/subscribers" enctype="multipart/form-data" class="form-stack subscriber-create-form">
            <?= Csrf::field() ?>

            <section id="create-section-identity" class="form-block">
                <h3 class="form-block-title">Subscriber Identity</h3>
                <div class="form-grid cols-4 subscriber-identity-grid subscriber-identity-grid-primary">
                    <div class="field-identity-account">
                        <label for="account_number">Account Number</label>
                        <input
                            id="account_number"
                            name="account_number"
                            placeholder="Enter account number"
                            autocomplete="off"
                            required
                        >
                        <small class="field-help">Set the account number manually.</small>
                    </div>
                    <div class="field-identity-first-name">
                        <label for="first_name">First Name</label>
                        <input id="first_name" name="first_name" required>
                    </div>
                    <div class="field-identity-last-name">
                        <label for="last_name">Last Name</label>
                        <input id="last_name" name="last_name" required>
                    </div>
                    <div class="field-identity-middle-name">
                        <label for="middle_name">Middle Name</label>
                        <input id="middle_name" name="middle_name">
                    </div>
                </div>

                <div class="form-grid cols-3 subscriber-identity-grid subscriber-identity-grid-secondary">
                    <div class="field-identity-status">
                        <label for="status">Status</label>
                        <select id="status" name="status">
                            <option value="active">Active</option>
                            <option value="for_reactivation">For Reactivation</option>
                            <option value="terminated">Terminated</option>
                        </select>
                    </div>

                    <div class="field-identity-subscriber-type">
                        <label for="subscriber_type">Subscriber Type (Auto)</label>
                        <select id="subscriber_type" disabled>
                            <option value="new_subscriber">New Subscriber</option>
                            <option value="regular">Regular</option>
                        </select>
                        <small class="field-help">Auto: past activation month becomes Regular.</small>
                    </div>

                    <div class="field-identity-activated-at">
                        <label for="activated_at">Activation Date</label>
                        <input
                            id="activated_at"
                            name="activated_at"
                            type="date"
                            value="<?= e($activationDateDefault) ?>"
                            max="<?= e($activationDateDefault) ?>"
                            required
                        >
                        <small class="field-help">Use an older date when importing existing subscribers. Day must be 1-30.</small>
                    </div>
                </div>

                <div class="form-grid cols-2 subscriber-identity-grid subscriber-identity-grid-docs">
                    <div class="field-identity-id-type">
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
                    <div class="field-identity-id-photo">
                        <label for="id_photo">Photo of ID</label>
                        <input
                            id="id_photo"
                            name="id_photo"
                            type="file"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                            required
                        >
                        <small class="field-help">Accepted: JPG, PNG, WEBP up to 5MB.</small>
                    </div>
                </div>
            </section>

            <section id="create-section-contact" class="form-block">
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

            <section id="create-section-installation" class="form-block">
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

            <section id="create-section-pricing" class="form-block">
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
                <input type="hidden" id="internet_fee" name="internet_fee" value="<?= e(number_format($defaultPlanAmount, 2, '.', '')) ?>">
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
                <small class="field-help">Package defaults are auto-filled. Accessories are free. Set Installation Fee to 0 for free-installation promo.</small>
            </section>

            <section id="create-section-plan-id" class="form-block">
                <h3 class="form-block-title">Plan Selection</h3>
                <div class="plan-card-grid" data-plan-card-grid>
                    <?php foreach ($planOptions as $index => $plan): ?>
                        <?php
                        $planName = (string) ($plan['name'] ?? '');
                        $planAmount = (float) ($plan['monthly_fee'] ?? 0);
                        $planDescription = trim((string) ($plan['description'] ?? ''));
                        $descriptionText = $planDescription !== '' ? $planDescription : 'Service package';
                        $isChecked = $index === 0;
                        ?>
                        <label class="plan-card">
                            <input
                                class="plan-card-input"
                                type="radio"
                                name="plan_name"
                                value="<?= e($planName) ?>"
                                data-plan-amount="<?= e(number_format($planAmount, 2, '.', '')) ?>"
                                <?= $isChecked ? 'checked' : '' ?>
                            >
                            <span class="plan-card-body">
                                <span class="plan-card-title"><?= e($planName) ?></span>
                                <span class="plan-card-price">PHP <?= e(number_format($planAmount, 2)) ?> / month</span>
                                <span class="plan-card-meta"><?= e($descriptionText) ?></span>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>

                <div class="plan-computation" data-plan-computation>
                    <p class="plan-computation-title">Computation</p>
                    <div class="plan-computation-grid">
                        <p>Selected Plan <strong data-calc-plan-name><?= e($defaultPlanName) ?></strong></p>
                        <p>Plan Amount (Monthly) <strong data-calc-plan-amount>PHP <?= e(number_format($defaultPlanAmount, 2)) ?></strong></p>
                        <p>Excess Cable Meters <strong data-calc-excess-meters>0.00 m</strong></p>
                        <p>Excess Cable Fee (Installation) <strong data-calc-excess-fee>PHP 0.00</strong></p>
                        <p>Modem Fee (Installation) <strong data-calc-modem-fee>PHP 0.00</strong></p>
                        <p>Misc Fee (Installation) <strong data-calc-misc-fee>PHP 0.00</strong></p>
                        <p>Installation One-Time Total <strong data-calc-installation-total>PHP 0.00</strong></p>
                        <p class="plan-computation-total">Estimated Monthly Total (Package Only) <strong data-calc-monthly-total>PHP <?= e(number_format($defaultPlanAmount, 2)) ?></strong></p>
                        <p class="plan-computation-total">Estimated First Payment Total <strong data-calc-first-payment-total>PHP <?= e(number_format($defaultPlanAmount, 2)) ?></strong></p>
                    </div>
                </div>
            </section>

            <div class="form-actions">
                <a class="btn btn-outline link-button subscriber-cancel-btn" href="/subscribers">Cancel</a>
                <button type="submit">Save Subscriber</button>
            </div>
        </form>
    </section>
</main>

<script src="/assets/js/subscriber-create.js" defer></script>
</body>
</html>
