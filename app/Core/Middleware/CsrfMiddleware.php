<?php

declare(strict_types=1);

namespace App\Core\Middleware;

use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;

final class CsrfMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next, mixed ...$params): Response
    {
        if (!in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return $next($request);
        }

        $field = (string) config('security.csrf.field', '_token');
        $token = $request->input($field);
        if (!is_string($token) || $token === '') {
            $headerToken = $request->header('X-CSRF-TOKEN');
            $token = is_string($headerToken) ? $headerToken : null;
        }

        if (!Csrf::validate($token)) {
            return Response::html('<h1>419 CSRF Token Mismatch</h1>', 419);
        }

        return $next($request);
    }
}
