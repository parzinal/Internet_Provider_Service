<?php

declare(strict_types=1);

namespace App\Core\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

final class RoleMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next, mixed ...$params): Response
    {
        $allowedRoles = [];
        if (isset($params[0]) && is_array($params[0])) {
            $allowedRoles = $params[0];
        }

        $role = Session::get('auth.role');
        if (!is_string($role) || !in_array($role, $allowedRoles, true)) {
            return Response::html('<h1>403 Forbidden</h1>', 403);
        }

        return $next($request);
    }
}
