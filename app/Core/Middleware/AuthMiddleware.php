<?php

declare(strict_types=1);

namespace App\Core\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

final class AuthMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next, mixed ...$params): Response
    {
        $userId = Session::get('auth.user_id');
        if (!is_int($userId) && !ctype_digit((string) $userId)) {
            Session::flash('error', 'Please login first.');
            return Response::redirect('/');
        }

        $maxIdleSeconds = ((int) config('security.session.lifetime_minutes', 120)) * 60;
        $lastActivity = (int) Session::get('auth.last_activity', time());

        if ((time() - $lastActivity) > $maxIdleSeconds) {
            Session::forget('auth');
            Session::regenerate();
            Session::flash('error', 'Session expired. Please login again.');
            return Response::redirect('/');
        }

        Session::put('auth.last_activity', time());
        return $next($request);
    }
}
