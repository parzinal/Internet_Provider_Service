<?php

declare(strict_types=1);

$projectRoot = dirname(__DIR__);
$envPath = $projectRoot . DIRECTORY_SEPARATOR . '.env';
$examplePath = $projectRoot . DIRECTORY_SEPARATOR . '.env.example';

if (!is_file($envPath) && is_file($examplePath)) {
    copy($examplePath, $envPath);
}

if (!is_file($envPath)) {
    fwrite(STDERR, ".env file is missing.\n");
    exit(1);
}

$key = base64_encode(random_bytes(32));
$content = file_get_contents($envPath);
if ($content === false) {
    fwrite(STDERR, "Cannot read .env file.\n");
    exit(1);
}

if (preg_match('/^APP_KEY=.*$/m', $content) === 1) {
    $content = preg_replace('/^APP_KEY=.*$/m', 'APP_KEY=' . $key, $content);
} else {
    $content .= PHP_EOL . 'APP_KEY=' . $key . PHP_EOL;
}

file_put_contents($envPath, $content);
fwrite(STDOUT, "APP_KEY updated in .env\n");
