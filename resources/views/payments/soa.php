<?php

declare(strict_types=1);

$appCssVersion = (int) (filemtime(base_path('public/assets/css/app.css')) ?: time());
$soaJsVersion = (int) (filemtime(base_path('public/assets/js/soa.js')) ?: time());
$companyName = app_company_name();
$companyLogoUrl = app_company_logo_url();
?>
<!doctype html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width,initial-scale=1.0">
	<title>Statement of Account</title>
	<link rel="stylesheet" href="/assets/css/app.css?v=<?= $appCssVersion ?>">
</head>
<body class="app-page soa-app-page">
<?php require base_path('resources/views/partials/nav.php'); ?>

<main class="container soa-container">
	<?php require base_path('resources/views/partials/flash.php'); ?>

	<section class="page-hero no-print">
		<p class="eyebrow">Collections Reporting</p>
		<h1>Statement of Account</h1>
		<p>Filter by month and exact date range, then click a subscriber name to review billing summary in receipt format.</p>
	</section>

	<section class="panel soa-filter-panel no-print">
		<h2 class="panel-title">SOA Filters</h2>
		<p class="panel-subtitle">Use month and date picker controls to review payment postings for your selected coverage.</p>
		<form method="get" action="/soa" class="soa-filter-form" data-soa-filter-form>
			<div class="form-grid cols-4">
				<div>
					<label for="billing_month">Billing Month</label>
					<input
						id="billing_month"
						type="month"
						name="billing_month"
						value="<?= e((string) ($filters['billing_month'] ?? date('Y-m'))) ?>"
						data-soa-month
					>
				</div>
				<div>
					<label for="date_from">Date From</label>
					<input id="date_from" type="date" name="date_from" value="<?= e((string) ($filters['date_from'] ?? '')) ?>" data-soa-date-from>
				</div>
				<div>
					<label for="date_to">Date To</label>
					<input id="date_to" type="date" name="date_to" value="<?= e((string) ($filters['date_to'] ?? '')) ?>" data-soa-date-to>
				</div>
				<div class="field-action">
					<label>&nbsp;</label>
					<button type="submit">Apply Filter</button>
				</div>
			</div>
		</form>
	</section>

	<section class="panel soa-sheet" data-soa-sheet>
		<h2 class="soa-title">Statement of Account</h2>
		<div class="soa-meta" data-soa-coverage>
			<p>Coverage: <?= e((string) $filters['date_from']) ?> to <?= e((string) $filters['date_to']) ?></p>
			<p>Generated At: <?= e((string) $generated_at) ?></p>
		</div>

		<div class="table-wrap soa-main-table-wrap">
			<table class="soa-main-table">
				<colgroup>
					<col class="soa-main-col-account">
					<col class="soa-main-col-subscriber">
					<col class="soa-main-col-paid-at">
					<col class="soa-main-col-plan">
					<col class="soa-main-col-amount">
				</colgroup>
				<thead>
					<tr>
						<th>Account Number</th>
						<th>Subscriber</th>
						<th>Paid At</th>
						<th>Plan</th>
						<th class="right">Amount</th>
					</tr>
				</thead>
				<tbody>
				<?php if ($rows === []): ?>
					<tr>
						<td colspan="5" class="muted">No posted payments found for this date coverage.</td>
					</tr>
				<?php else: ?>
					<?php foreach ($rows as $row): ?>
						<?php $subscriberId = (int) ($row['subscriber_id'] ?? 0); ?>
						<tr>
							<td><?= e((string) $row['account_number']) ?></td>
							<td>
								<?php if ($subscriberId > 0): ?>
									<button
										type="button"
										class="soa-subscriber-trigger"
										data-open-soa-paid-bills
										data-subscriber-id="<?= $subscriberId ?>"
										data-subscriber-name="<?= e((string) ($row['subscriber_name'] ?? 'Subscriber')) ?>"
									>
										<?= e((string) ($row['subscriber_name'] ?? '-')) ?>
									</button>
								<?php else: ?>
									<?= e((string) ($row['subscriber_name'] ?? '-')) ?>
								<?php endif; ?>
							</td>
							<td><?= e((string) $row['paid_at']) ?></td>
							<td><?= e((string) ($row['plan_name'] ?? '-')) ?></td>
							<td class="right"><?= money((float) $row['amount_paid']) ?></td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
				</tbody>
				<tfoot>
					<tr>
						<th colspan="3"></th>
						<th class="right soa-total-label">Total</th>
						<th class="right soa-total-value"><?= money((float) $total) ?></th>
					</tr>
				</tfoot>
			</table>
		</div>
	</section>

	<div class="modal" data-soa-paid-bills-modal hidden>
		<div class="modal-backdrop" data-close-soa-paid-bills></div>
		<section class="modal-dialog soa-paid-bills-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="soa-paid-bills-title">
			<header class="modal-header">
				<div>
					<h2 id="soa-paid-bills-title" class="panel-title" data-soa-paid-bills-title>Paid Bills</h2>
					<p class="panel-subtitle" data-soa-paid-bills-subtitle>Select a paid bill to open the SOA invoice form.</p>
				</div>
				<button type="button" class="modal-close" aria-label="Close paid bills" data-close-soa-paid-bills>
					<span aria-hidden="true">&times;</span>
				</button>
			</header>
			<div class="modal-form">
				<p class="subscriber-details-feedback" data-soa-paid-bills-feedback hidden></p>

				<div class="modal-tabs payment-modal-tabs soa-paid-bills-tabs" role="tablist" aria-label="Paid bill scope tabs">
					<button
						id="soa-paid-bills-tab-monthly"
						type="button"
						class="modal-tab is-active"
						role="tab"
						aria-selected="true"
						aria-controls="soa-paid-bills-panel-monthly"
						data-soa-bills-tab="monthly"
					>
						Monthly
					</button>
					<button
						id="soa-paid-bills-tab-yearly"
						type="button"
						class="modal-tab"
						role="tab"
						aria-selected="false"
						aria-controls="soa-paid-bills-panel-yearly"
						data-soa-bills-tab="yearly"
					>
						Yearly
					</button>
				</div>

				<div
					id="soa-paid-bills-panel-monthly"
					role="tabpanel"
					aria-labelledby="soa-paid-bills-tab-monthly"
					data-soa-bills-panel="monthly"
					class="table-wrap soa-paid-bills-table-wrap"
				>
					<table>
						<thead>
							<tr>
								<th>#</th>
								<th>Billing Month</th>
								<th>Due Date</th>
								<th class="right">Amount</th>
								<th>Paid At</th>
								<th class="right">Action</th>
							</tr>
						</thead>
						<tbody data-soa-paid-bills-list>
							<tr>
								<td colspan="6" class="muted">Select a subscriber name to list paid bills.</td>
							</tr>
						</tbody>
					</table>
				</div>

				<div
					id="soa-paid-bills-panel-yearly"
					role="tabpanel"
					aria-labelledby="soa-paid-bills-tab-yearly"
					data-soa-bills-panel="yearly"
					class="table-wrap soa-paid-bills-table-wrap"
					hidden
				>
					<table>
						<thead>
							<tr>
								<th>#</th>
								<th>Year</th>
								<th>Months</th>
								<th class="right">Amount</th>
								<th>Balance</th>
								<th>Last Paid At</th>
								<th class="right">Action</th>
							</tr>
						</thead>
						<tbody data-soa-paid-bills-yearly-list>
							<tr>
								<td colspan="7" class="muted">Select a subscriber name to list yearly SOA options.</td>
							</tr>
						</tbody>
					</table>
				</div>
			</div>
		</section>
	</div>

	<div class="modal soa-invoice-modal" data-soa-summary-modal hidden>
		<div class="modal-backdrop" data-close-soa-summary></div>
		<section class="modal-dialog soa-summary-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="soa-summary-title">
			<div class="soa-summary-modal-content">
				<header class="soa-summary-modal-header no-print">
					<div>
						<p class="soa-summary-modal-eyebrow">Statement of Account</p>
						<h2 id="soa-summary-title">INVOICE</h2>
					</div>
					<div class="soa-summary-modal-controls">
						<button type="button" class="btn btn-outline" data-back-soa-paid-bills>Back to Paid Bills</button>
						<button type="button" class="btn" data-print-soa-invoice>Print Invoice</button>
						<button type="button" class="modal-close soa-summary-close" aria-label="Close statement of account" data-close-soa-summary>
							<span aria-hidden="true">&times;</span>
						</button>
					</div>
				</header>
				<article class="soa-invoice-sheet">
					<header class="soa-invoice-head">
						<h2>INVOICE</h2>
						<p>Statement of Account</p>
					</header>

					<section class="soa-invoice-brand">
						<img src="<?= e($companyLogoUrl) ?>" alt="<?= e($companyName) ?> logo">
						<div>
							<h3><?= e($companyName) ?></h3>
							<p>Internet and Cable Services Company</p>
							<p>Address: PRK.MASAGANA BRGY.PALANAS PARACALE CAMARINES NORTE</p>
							<p>Phone: 09565934460</p>
							<p>Email: info@pcis.local</p>
						</div>
					</section>

					<div class="soa-invoice-divider"></div>

					<section class="soa-invoice-party-grid">
						<div>
							<h4>BILL TO :</h4>
							<p data-soa-summary-bill-to-name>[Client Full Name]</p>
							<p data-soa-summary-bill-to-address>[Client Address]</p>
							<p data-soa-summary-bill-to-phone>[Client Phone]</p>
						</div>
						<div class="soa-invoice-meta">
							<p><span>INVOICE # :</span><strong data-soa-summary-invoice>[INVOICE #]</strong></p>
							<p><span>O.R. # :</span><strong data-soa-summary-or-number>[O.R. #]</strong></p>
							<p><span>DATE :</span><strong data-soa-summary-invoice-date>[DATE]</strong></p>
							<p><span>PAYMENT :</span><strong data-soa-summary-payment-method>[PAYMENT METHOD]</strong></p>
						</div>
					</section>

					<p class="soa-invoice-project"><span>PROJECT :</span><strong data-soa-summary-project>[PROJECT NAME]</strong></p>
					<p class="soa-invoice-detail" data-soa-summary-coverage>Coverage: - to -</p>
					<p class="soa-invoice-detail" data-soa-summary-generated>Generated: -</p>

					<p class="subscriber-details-feedback" data-soa-summary-feedback hidden></p>

					<div class="table-wrap soa-summary-table-wrap">
						<table>
							<thead>
								<tr>
									<th>DESCRIPTION</th>
									<th>DATE</th>
									<th>O.R. #</th>
									<th>MOP</th>
									<th class="right">AMOUNT</th>
								</tr>
							</thead>
							<tbody data-soa-summary-list>
								<tr>
									<td colspan="5" class="muted">Select a subscriber name to view statement of account.</td>
								</tr>
							</tbody>
						</table>
					</div>

					<div class="soa-invoice-totals">
						<p><span>TOTAL :</span><strong data-soa-summary-total-billed><?= money(0) ?></strong></p>
						<p><span>BALANCE :</span><strong data-soa-summary-total-balance><?= money(0) ?></strong></p>
					</div>

					<p class="soa-receipt-note"><?= e($companyName) ?> | Billing Reference Copy</p>
				</article>
			</div>
		</section>
	</div>
</main>

<script src="/assets/js/soa.js?v=<?= $soaJsVersion ?>" defer></script>
</body>
</html>
