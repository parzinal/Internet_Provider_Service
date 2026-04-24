<?php

declare(strict_types=1);

use App\Core\Csrf;

$backups = isset($backups) && is_array($backups) ? $backups : [];
$pagination = isset($pagination) && is_array($pagination) ? $pagination : [];
$currentPage = (int) ($pagination['page'] ?? 1);
$totalPages = (int) ($pagination['total_pages'] ?? 1);
$totalItems = (int) ($pagination['total_items'] ?? count($backups));
$fromItem = (int) ($pagination['from_item'] ?? ($totalItems > 0 ? 1 : 0));
$toItem = (int) ($pagination['to_item'] ?? ($fromItem > 0 ? ($fromItem + count($backups) - 1) : 0));

if ($currentPage < 1) {
    $currentPage = 1;
}

if ($totalPages < 1) {
    $totalPages = 1;
}

$windowStart = max(1, $currentPage - 2);
$windowEnd = min($totalPages, $currentPage + 2);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Settings - Database Backup</title>
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="app-page">
<?php require base_path('resources/views/partials/nav.php'); ?>
<main class="container">
    <?php require base_path('resources/views/partials/flash.php'); ?>

    <section class="page-hero">
        <p class="eyebrow">Administration</p>
        <h1>Database Backup Settings</h1>
        <p>Create static SQL backups for safekeeping and recovery. A month-end backup is auto-generated once per month.</p>
    </section>

    <section class="panel settings-shell">
        <?php require base_path('resources/views/settings/partials/section_nav.php'); ?>

        <section class="settings-panel is-active">
            <div class="settings-panel-head">
                <h2>Static Database Backup</h2>
                <p>Create a point-in-time SQL file anytime, then download any backup directly from the list below.</p>
            </div>

            <form method="post" action="/settings/backup" class="settings-inline-form">
                <?= Csrf::field() ?>
                <button type="submit">Create Static Backup</button>
            </form>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>File</th>
                            <th>Created At</th>
                            <th>Size</th>
                            <th>Path</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($backups === []): ?>
                            <tr>
                                <td colspan="5">No backups yet.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($backups as $backup): ?>
                                <tr>
                                    <td><?= e((string) ($backup['file_name'] ?? '')) ?></td>
                                    <td><?= e((string) ($backup['created_at'] ?? '')) ?></td>
                                    <td><?= e((string) ($backup['size_human'] ?? '')) ?></td>
                                    <td><?= e((string) ($backup['path'] ?? '')) ?></td>
                                    <td>
                                        <div class="backup-table-actions">
                                            <a
                                                class="link-button btn btn-outline"
                                                href="/settings/backup/download?file=<?= rawurlencode((string) ($backup['file_name'] ?? '')) ?>"
                                            >
                                                Download
                                            </a>

                                            <form
                                                method="post"
                                                action="/settings/backup/delete"
                                                onsubmit="return confirm('Delete this backup file? This cannot be undone.');"
                                            >
                                                <?= Csrf::field() ?>
                                                <input type="hidden" name="file_name" value="<?= e((string) ($backup['file_name'] ?? '')) ?>">
                                                <input type="hidden" name="page" value="<?= e((string) $currentPage) ?>">
                                                <button type="submit" class="btn-ghost backup-delete-button">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="settings-pagination">
                <p class="settings-pagination-meta">
                    Showing <?= e((string) $fromItem) ?> to <?= e((string) $toItem) ?> of <?= e((string) $totalItems) ?> backups.
                </p>

                <?php if ($totalPages > 1): ?>
                    <nav class="settings-pagination-links" aria-label="Backup pagination">
                        <?php if ($currentPage > 1): ?>
                            <a class="settings-page-link" href="/settings/backup?page=<?= $currentPage - 1 ?>">Previous</a>
                        <?php endif; ?>

                        <?php if ($windowStart > 1): ?>
                            <a class="settings-page-link" href="/settings/backup?page=1">1</a>
                            <?php if ($windowStart > 2): ?>
                                <span class="settings-page-ellipsis" aria-hidden="true">...</span>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php for ($pageNumber = $windowStart; $pageNumber <= $windowEnd; $pageNumber++): ?>
                            <a
                                class="settings-page-link<?= $pageNumber === $currentPage ? ' is-active' : '' ?>"
                                href="/settings/backup?page=<?= $pageNumber ?>"
                            >
                                <?= $pageNumber ?>
                            </a>
                        <?php endfor; ?>

                        <?php if ($windowEnd < $totalPages): ?>
                            <?php if ($windowEnd < ($totalPages - 1)): ?>
                                <span class="settings-page-ellipsis" aria-hidden="true">...</span>
                            <?php endif; ?>
                            <a class="settings-page-link" href="/settings/backup?page=<?= $totalPages ?>"><?= $totalPages ?></a>
                        <?php endif; ?>

                        <?php if ($currentPage < $totalPages): ?>
                            <a class="settings-page-link" href="/settings/backup?page=<?= $currentPage + 1 ?>">Next</a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            </div>
        </section>
    </section>
</main>
</body>
</html>
