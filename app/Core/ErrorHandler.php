<?php

declare(strict_types=1);

namespace App\Core;

use ErrorException;
use Throwable;

final class ErrorHandler
{
    public static function register(bool $debug): void
    {
        set_error_handler(static function (int $severity, string $message, string $file, int $line): void {
            throw new ErrorException($message, 0, $severity, $file, $line);
        });

        set_exception_handler(static function (Throwable $exception) use ($debug): void {
            self::log($exception);

            http_response_code(500);
            header('Content-Type: text/html; charset=UTF-8');

            if ($debug) {
                echo '<h1>Unhandled Exception</h1>';
                echo '<pre>' . e($exception->getMessage() . "\n" . $exception->getTraceAsString()) . '</pre>';
                return;
            }

            echo '<h1>Server Error</h1><p>The request could not be completed.</p>';
        });
    }

    private static function log(Throwable $exception): void
    {
        $line = sprintf(
            "[%s] %s in %s:%d\n",
            date('Y-m-d H:i:s'),
            $exception->getMessage(),
            $exception->getFile(),
            $exception->getLine()
        );

        $logPath = base_path('storage/logs/app.log');
        file_put_contents($logPath, $line, FILE_APPEND | LOCK_EX);
    }
}
