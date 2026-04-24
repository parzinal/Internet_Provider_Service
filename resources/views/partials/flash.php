<?php

declare(strict_types=1);
?>
<?php if (isset($success) && is_string($success) && $success !== ''): ?>
    <div class="alert alert-success">
        <?= e($success) ?>
    </div>
<?php endif; ?>

<?php if (isset($error) && is_string($error) && $error !== ''): ?>
    <div class="alert alert-error">
        <?= e($error) ?>
    </div>
<?php endif; ?>
