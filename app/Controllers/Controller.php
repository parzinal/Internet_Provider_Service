<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Response;
use App\Core\Session;

abstract class Controller
{
    protected function view(string $template, array $data = [], int $status = 200): Response
    {
        return Response::view($template, $data, $status);
    }

    protected function redirect(string $path): Response
    {
        return Response::redirect($path);
    }

    protected function actorUserId(): int
    {
        $userId = Session::get('auth.user_id', 0);
        if (is_int($userId)) {
            return $userId;
        }

        return is_string($userId) && ctype_digit($userId) ? (int) $userId : 0;
    }
}
