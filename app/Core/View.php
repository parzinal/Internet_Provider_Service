<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class View
{
    public static function render(string $template, array $data = []): string
    {
        $path = base_path('resources/views/' . str_replace('.', '/', $template) . '.php');

        if (!is_file($path)) {
            throw new RuntimeException('View not found: ' . $template);
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $path;
        $content = ob_get_clean();

        return $content !== false ? $content : '';
    }
}
