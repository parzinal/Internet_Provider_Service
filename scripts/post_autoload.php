<?php

declare(strict_types=1);

$directories = [
    dirname(__DIR__) . '/storage/logs',
    dirname(__DIR__) . '/storage/cache',
    dirname(__DIR__) . '/storage/exports',
    dirname(__DIR__) . '/storage/keys',
];

foreach ($directories as $directory) {
    if (!is_dir($directory)) {
        mkdir($directory, 0775, true);
    }
}

fwrite(STDOUT, "Storage directories verified.\n");
