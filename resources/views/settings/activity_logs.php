<?php

declare(strict_types=1);

$rows = isset($rows) && is_array($rows) ? $rows : [];
$filters = isset($filters) && is_array($filters) ? $filters : [];
$pagination = isset($pagination) && is_array($pagination) ? $pagination : [];
$page = max(1, (int) ($pagination['page'] ?? 1));
$totalPages = max(1, (int) ($pagination['total_pages'] ?? 1));
$totalRows = max(0, (int) ($pagination['total_rows'] ?? 0));
$queryBase = [
    'role' => (string) ($filters['role'] ?? 'all'),
    'date_from' => (string) ($filters['date_from'] ?? ''),
    'date_to' => (string) ($filters['date_to'] ?? ''),
];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Activity Logs</title>
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="app-page">
<?php require base_path('resources/views/partials/nav.php'); ?>
<main class="container">
    <?php require base_path('resources/views/partials/flash.php'); ?>

    <section class="page-hero">
        <p class="eyebrow">Administration</p>
        <h1>Activity Logs</h1>
        <p>Monitor actions performed by Supervisor and Front Desk accounts.</p>
    </section>

    <section class="panel">
        <h2 class="panel-title">Filter Activity</h2>
        <form method="get" action="/activity-logs">
            <div class="form-grid cols-4">
                <div>
                    <label for="role">Role</label>
                    <select id="role" name="role">
                        <option value="all" <?= (($filters['role'] ?? 'all') === 'all') ? 'selected' : '' ?>>All Staff Roles</option>
                        <option value="supervisor" <?= (($filters['role'] ?? '') === 'supervisor') ? 'selected' : '' ?>>Supervisor</option>
                        <option value="front_desk" <?= (($filters['role'] ?? '') === 'front_desk') ? 'selected' : '' ?>>Front Desk</option>
                    </select>
                </div>
                <div>
                    <label for="date_from">Date From</label>
                    <input id="date_from" type="date" name="date_from" value="<?= e((string) ($filters['date_from'] ?? '')) ?>">
                </div>
                <div>
                    <label for="date_to">Date To</label>
                    <input id="date_to" type="date" name="date_to" value="<?= e((string) ($filters['date_to'] ?? '')) ?>">
                </div>
                <div class="field-action">
                    <label>&nbsp;</label>
                    <button type="submit">Apply Filter</button>
                </div>
            </div>
        </form>
        <p class="muted">Showing <?= (int) count($rows) ?> row(s) on this page. Total matching logs: <?= $totalRows ?>.</p>
    </section>

    <section class="panel">
        <h2 class="panel-title">Staff Activity Events</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Date/Time</th>
                        <th>Role</th>
                        <th>User</th>
                        <th>Event</th>
                        <th>Entity</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($rows === []): ?>
                    <tr>
                        <td colspan="6">No activity logs found for the selected filters.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rows as $row): ?>
                        <?php
                            $roleName = (string) ($row['role_name'] ?? '');
                            $roleLabel = $roleName === 'front_desk' ? 'Front Desk' : ucfirst($roleName);
                            $eventType = (string) ($row['event_type'] ?? '-');
                            $eventChipClass = 'status-chip is-reactivated';
                            if (str_contains($eventType, 'failed') || str_contains($eventType, 'delete') || str_contains($eventType, 'terminated')) {
                                $eventChipClass = 'status-chip is-terminated';
                            } elseif (str_contains($eventType, 'success') || str_contains($eventType, 'created') || str_contains($eventType, 'generated')) {
                                $eventChipClass = 'status-chip is-active';
                            }

                            $entityType = (string) ($row['entity_type'] ?? '-');
                            $entityId = (int) ($row['entity_id'] ?? 0);
                            $entityLabel = $entityId > 0 ? $entityType . ' #' . $entityId : $entityType;
                        ?>
                        <tr>
                            <td><?= e((string) ($row['created_at'] ?? '-')) ?></td>
                            <td><?= e($roleLabel) ?></td>
                            <td>
                                <strong><?= e((string) ($row['full_name'] ?? '-')) ?></strong><br>
                                <small><?= e((string) ($row['email'] ?? '-')) ?></small>
                            </td>
                            <td><span class="<?= e($eventChipClass) ?>"><?= e($eventType) ?></span></td>
                            <td><?= e($entityLabel) ?></td>
                            <td><?= e((string) ($row['ip_address'] ?? '-')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
            <div class="masterlist-filter-actions">
                <?php if ($page > 1): ?>
                    <?php $prevQuery = http_build_query(array_merge($queryBase, ['page' => $page - 1])); ?>
                    <a class="btn-outline link-button" href="/activity-logs?<?= e($prevQuery) ?>">Previous</a>
                <?php endif; ?>

                <span class="muted">Page <?= $page ?> of <?= $totalPages ?></span>

                <?php if ($page < $totalPages): ?>
                    <?php $nextQuery = http_build_query(array_merge($queryBase, ['page' => $page + 1])); ?>
                    <a class="btn-outline link-button" href="/activity-logs?<?= e($nextQuery) ?>">Next</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
