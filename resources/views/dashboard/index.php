<?php

declare(strict_types=1);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Dashboard</title>
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="app-page dashboard-page">
<?php require base_path('resources/views/partials/nav.php'); ?>
<main class="container">
    <?php require base_path('resources/views/partials/flash.php'); ?>

    <section class="page-hero">
        <p class="eyebrow">Executive Overview</p>
        <h1>Revenue Monitoring and Subscriber Health</h1>
    </section>

    <section class="metric-grid">
        <article class="metric-card is-income-daily">
            <p class="metric-label">Daily Income</p>
            <p class="metric-value"><?= money((float) ($summary['daily_income'] ?? 0)) ?></p>
            <p class="metric-note">Collected today</p>
        </article>
        <article class="metric-card is-income-weekly">
            <p class="metric-label">Weekly Income</p>
            <p class="metric-value"><?= money((float) ($summary['weekly_income'] ?? 0)) ?></p>
            <p class="metric-note">Last 7 days</p>
        </article>
        <article class="metric-card is-income-monthly">
            <p class="metric-label">Monthly Income</p>
            <p class="metric-value"><?= money((float) ($summary['monthly_income'] ?? 0)) ?></p>
            <p class="metric-note">Current month</p>
        </article>
        <article class="metric-card is-income-yearly">
            <p class="metric-label">Yearly Income</p>
            <p class="metric-value"><?= money((float) ($summary['yearly_income'] ?? 0)) ?></p>
            <p class="metric-note">Current calendar year</p>
        </article>
        <article class="metric-card is-subscriber-total">
            <p class="metric-label">Total Subscribers</p>
            <p class="metric-value"><?= (int) ($summary['total_subscribers'] ?? 0) ?></p>
            <p class="metric-note">All registered accounts</p>
        </article>
        <article class="metric-card is-subscriber-new">
            <p class="metric-label">New Subscribers</p>
            <p class="metric-value"><?= (int) ($summary['new_subscribers'] ?? 0) ?></p>
            <p class="metric-note">Awaiting first cycle</p>
        </article>
        <article class="metric-card is-subscriber-regular">
            <p class="metric-label">Regular Subscribers</p>
            <p class="metric-value"><?= (int) ($summary['regular_subscribers'] ?? 0) ?></p>
            <p class="metric-note">Established active profile type</p>
        </article>
        <article class="metric-card is-billing-paid">
            <p class="metric-label">Paid Bills</p>
            <p class="metric-value"><?= (int) ($summary['paid_bills'] ?? 0) ?></p>
            <p class="metric-note">Settled accounts</p>
        </article>
        <article class="metric-card is-billing-unpaid">
            <p class="metric-label">Unpaid Bills</p>
            <p class="metric-value"><?= (int) ($summary['unpaid_bills'] ?? 0) ?></p>
            <p class="metric-note">Requires follow-up</p>
        </article>
    </section>

    <section class="split-grid dashboard-detail-grid">
        <article class="panel">
            <h2 class="panel-title">Collection Trend</h2>
            <p class="panel-subtitle">Posted collections for the last six months.</p>

            <?php
                $trendRows = is_array($revenue_trend ?? null) ? $revenue_trend : [];
                $trendValues = array_map(
                    static fn (array $point): float => (float) ($point['total'] ?? 0),
                    $trendRows
                );
                $maxTrend = $trendValues !== [] ? max($trendValues) : 0.0;
                $chartWidth = 620;
                $chartHeight = 250;
                $paddingTop = 18;
                $paddingRight = 18;
                $paddingBottom = 52;
                $paddingLeft = 42;
                $plotWidth = $chartWidth - $paddingLeft - $paddingRight;
                $plotHeight = $chartHeight - $paddingTop - $paddingBottom;
                $barCount = count($trendRows);
                $barGap = 12.0;
                $barWidth = $barCount > 0 ? max(14.0, ($plotWidth - (($barCount - 1) * $barGap)) / $barCount) : 0.0;
                $baseY = $paddingTop + $plotHeight;
            ?>

            <?php if ($barCount === 0): ?>
                <p class="muted">No collection data available yet.</p>
            <?php else: ?>
                <div class="trend-chart-wrap">
                    <svg class="trend-chart" viewBox="0 0 <?= $chartWidth ?> <?= $chartHeight ?>" role="img" aria-label="Monthly collection trend">
                        <?php for ($tick = 0; $tick <= 4; $tick++): ?>
                            <?php $lineY = $paddingTop + (($plotHeight / 4) * $tick); ?>
                            <line class="trend-grid-line" x1="<?= $paddingLeft ?>" y1="<?= $lineY ?>" x2="<?= $chartWidth - $paddingRight ?>" y2="<?= $lineY ?>"></line>
                        <?php endfor; ?>

                        <line class="trend-axis-line" x1="<?= $paddingLeft ?>" y1="<?= $baseY ?>" x2="<?= $chartWidth - $paddingRight ?>" y2="<?= $baseY ?>"></line>

                        <?php foreach ($trendRows as $index => $point): ?>
                            <?php
                                $amount = (float) ($point['total'] ?? 0);
                                $normalized = $maxTrend > 0 ? ($amount / $maxTrend) : 0.0;
                                $barHeight = $maxTrend > 0 ? max(6.0, $normalized * $plotHeight) : 6.0;
                                $x = $paddingLeft + ($index * ($barWidth + $barGap));
                                $y = $baseY - $barHeight;
                                $labelX = $x + ($barWidth / 2);
                                $trendTooltip = (string) ($point['full_label'] ?? '') . ': ' . money($amount);
                            ?>
                            <rect
                                class="trend-bar"
                                x="<?= number_format($x, 2, '.', '') ?>"
                                y="<?= number_format($y, 2, '.', '') ?>"
                                width="<?= number_format($barWidth, 2, '.', '') ?>"
                                height="<?= number_format($barHeight, 2, '.', '') ?>"
                                rx="6"
                                ry="6"
                            >
                                <title><?= e($trendTooltip) ?></title>
                            </rect>
                            <text
                                class="trend-x-label"
                                x="<?= number_format($labelX, 2, '.', '') ?>"
                                y="<?= number_format($baseY + 18, 2, '.', '') ?>"
                                text-anchor="middle"
                            ><?= e((string) ($point['label'] ?? '')) ?></text>
                        <?php endforeach; ?>
                    </svg>
                </div>
                <p class="trend-caption">Peak monthly collection: <strong><?= money($maxTrend) ?></strong></p>
            <?php endif; ?>
        </article>

        <article class="panel">
            <h2 class="panel-title">Recent Subscribers</h2>
            <p class="panel-subtitle">Newest accounts registered in the system.</p>

            <?php $recentRows = is_array($recent_subscribers ?? null) ? $recent_subscribers : []; ?>
            <?php if ($recentRows === []): ?>
                <p class="muted">No subscriber records yet.</p>
            <?php else: ?>
                <div class="table-wrap recent-table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Account #</th>
                                <th>Name</th>
                                <th>Status</th>
                                <th>Added</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($recentRows as $row): ?>
                            <?php
                                $status = (string) ($row['status'] ?? 'active');
                                $statusClass = match ($status) {
                                    'active' => 'status-chip is-active',
                                    'for_reactivation', 'reactivated', 'reactivation', 'disconnected' => 'status-chip is-reactivated',
                                    'terminated' => 'status-chip is-terminated',
                                    default => 'status-chip',
                                };
                                $statusLabel = str_replace('_', ' ', ucwords(strtolower($status), '_'));
                                $createdAtRaw = (string) ($row['created_at'] ?? '');
                                $createdAt = $createdAtRaw !== '' ? date('M d, Y', strtotime($createdAtRaw)) : '-';
                            ?>
                            <tr>
                                <td><?= e((string) ($row['account_number'] ?? '')) ?></td>
                                <td><?= e((string) ($row['last_name'] ?? '')) ?>, <?= e((string) ($row['first_name'] ?? '')) ?></td>
                                <td><span class="<?= e($statusClass) ?>"><?= e($statusLabel) ?></span></td>
                                <td><?= e($createdAt) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </article>
    </section>

    <section class="panel">
        <h2 class="panel-title">Status Overview</h2>
        <p class="panel-subtitle">Analytic pie graph of paid, unpaid, and terminated records.</p>

        <?php
            $statusRows = [
                [
                    'label' => 'Paid',
                    'value' => (int) ($summary['paid_bills'] ?? 0),
                    'note' => 'Settled billing records',
                    'class' => 'is-paid',
                ],
                [
                    'label' => 'Unpaid',
                    'value' => (int) ($summary['unpaid_bills'] ?? 0),
                    'note' => 'Open balances for follow-up',
                    'class' => 'is-unpaid',
                ],
                [
                    'label' => 'Terminated',
                    'value' => (int) ($summary['terminated_subscribers'] ?? 0),
                    'note' => 'Closed subscriber accounts',
                    'class' => 'is-terminated',
                ],
            ];

            $statusTotal = array_reduce(
                $statusRows,
                static fn (int $carry, array $item): int => $carry + (int) ($item['value'] ?? 0),
                0
            );

            $pieCenterX = 170.0;
            $pieCenterY = 170.0;
            $pieOuterRadius = 122.0;
            $pieInnerRadius = 66.0;
            $pieStartAngle = -90.0;

            $describePieSlice = static function (
                float $cx,
                float $cy,
                float $radius,
                float $startAngle,
                float $endAngle
            ): string {
                $startRadians = deg2rad($startAngle);
                $endRadians = deg2rad($endAngle);
                $startX = $cx + ($radius * cos($startRadians));
                $startY = $cy + ($radius * sin($startRadians));
                $endX = $cx + ($radius * cos($endRadians));
                $endY = $cy + ($radius * sin($endRadians));
                $largeArcFlag = ($endAngle - $startAngle) > 180 ? 1 : 0;

                return sprintf(
                    'M %1$.4F %2$.4F L %3$.4F %4$.4F A %5$.4F %5$.4F 0 %6$d 1 %7$.4F %8$.4F Z',
                    $cx,
                    $cy,
                    $startX,
                    $startY,
                    $radius,
                    $largeArcFlag,
                    $endX,
                    $endY
                );
            };
        ?>

        <?php if ($statusTotal <= 0): ?>
            <p class="muted">No status data available yet.</p>
        <?php else: ?>
            <div class="status-analytics-layout">
                <div class="status-pie-shell">
                    <svg
                        class="status-pie-chart"
                        viewBox="0 0 340 340"
                        role="img"
                        aria-label="Status distribution pie chart"
                    >
                        <?php $currentSliceAngle = $pieStartAngle; ?>
                        <?php foreach ($statusRows as $item): ?>
                            <?php
                                $value = (int) ($item['value'] ?? 0);
                                if ($value <= 0) {
                                    continue;
                                }

                                $sliceAngle = ((float) $value / (float) $statusTotal) * 360.0;
                                $startAngle = $currentSliceAngle;
                                $endAngle = $currentSliceAngle + $sliceAngle;
                                $statusPercent = ((float) $value / (float) $statusTotal) * 100;
                                $statusTooltip = sprintf(
                                    '%s: %s records (%s%%)',
                                    (string) ($item['label'] ?? ''),
                                    number_format($value),
                                    number_format($statusPercent, 1)
                                );
                            ?>
                            <?php if ($sliceAngle >= 359.999): ?>
                                <circle
                                    class="status-pie-slice <?= e((string) ($item['class'] ?? '')) ?>"
                                    cx="<?= number_format($pieCenterX, 2, '.', '') ?>"
                                    cy="<?= number_format($pieCenterY, 2, '.', '') ?>"
                                    r="<?= number_format($pieOuterRadius, 2, '.', '') ?>"
                                >
                                    <title><?= e($statusTooltip) ?></title>
                                </circle>
                            <?php else: ?>
                                <path
                                    class="status-pie-slice <?= e((string) ($item['class'] ?? '')) ?>"
                                    d="<?= e($describePieSlice($pieCenterX, $pieCenterY, $pieOuterRadius, $startAngle, $endAngle)) ?>"
                                >
                                    <title><?= e($statusTooltip) ?></title>
                                </path>
                            <?php endif; ?>
                            <?php $currentSliceAngle = $endAngle; ?>
                        <?php endforeach; ?>

                        <circle
                            class="status-pie-hole"
                            cx="<?= number_format($pieCenterX, 2, '.', '') ?>"
                            cy="<?= number_format($pieCenterY, 2, '.', '') ?>"
                            r="<?= number_format($pieInnerRadius, 2, '.', '') ?>"
                        ></circle>
                        <text class="status-pie-center-label" x="<?= number_format($pieCenterX, 2, '.', '') ?>" y="<?= number_format($pieCenterY - 8, 2, '.', '') ?>" text-anchor="middle">Total</text>
                        <text class="status-pie-center-value" x="<?= number_format($pieCenterX, 2, '.', '') ?>" y="<?= number_format($pieCenterY + 26, 2, '.', '') ?>" text-anchor="middle"><?= number_format($statusTotal) ?></text>
                    </svg>
                </div>

                <div class="status-analytics-legend" role="list" aria-label="Status detail legend">
                    <?php foreach ($statusRows as $item): ?>
                        <?php
                            $value = (int) ($item['value'] ?? 0);
                            $statusPercent = $statusTotal > 0
                                ? ((float) $value / (float) $statusTotal) * 100
                                : 0.0;
                        ?>
                        <article class="status-legend-card <?= e((string) ($item['class'] ?? '')) ?>" role="listitem">
                            <div class="status-legend-heading">
                                <span class="status-legend-dot <?= e((string) ($item['class'] ?? '')) ?>" aria-hidden="true"></span>
                                <p class="status-legend-label"><?= e((string) ($item['label'] ?? '')) ?></p>
                                <p class="status-legend-percent"><?= e(number_format($statusPercent, 1)) ?>%</p>
                            </div>
                            <p class="status-legend-value"><?= e(number_format($value)) ?></p>
                            <p class="status-legend-note"><?= e((string) ($item['note'] ?? '')) ?></p>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </section>

    <section class="panel">
        <h2 class="panel-title">Quick Actions</h2>
        <p class="panel-subtitle">Use these shortcuts for core daily operations.</p>
        <div class="action-row">
            <a class="btn link-button" href="/subscribers">Manage Subscribers</a>
            <a class="btn btn-secondary link-button" href="/billing">Generate and Review Bills</a>
            <a class="btn btn-outline link-button" href="/payments">Post Collections</a>
        </div>
    </section>
</main>
</body>
</html>
