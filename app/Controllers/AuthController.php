<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Services\AuthService;
use App\Services\LoginRateLimiterService;

final class AuthController extends Controller
{
    private AuthService $auth;
    private LoginRateLimiterService $loginRateLimiter;

    private const STAFF_HOME_ROLE_MAP = [
        'supervisor' => '/subscribers',
        'front_desk' => '/subscribers',
    ];

    public function __construct()
    {
        $this->auth = new AuthService();
        $this->loginRateLimiter = new LoginRateLimiterService();
    }

    public function showLogin(Request $request)
    {
        if ($this->actorUserId() > 0) {
            return $this->redirect($this->resolveHomePathByRole());
        }

        return $this->view('auth.login', [
            'csrf_field' => Csrf::field(),
            'error' => Session::pullFlash('error'),
            'success' => Session::pullFlash('success'),
            'old_email' => Session::pullFlash('old_email', ''),
        ]);
    }

    public function login(Request $request)
    {
        $ipAddress = trim((string) $request->ip());

        $input = [
            'email' => trim((string) $request->input('email', '')),
            'password' => (string) $request->input('password', ''),
        ];
        $normalizedEmail = strtolower($input['email']);

        $preCheck = $this->loginRateLimiter->checkLoginAttempt($ipAddress, $normalizedEmail);
        if ((bool) ($preCheck['blocked'] ?? false)) {
            Session::flash('error', $this->buildRateLimitMessage((int) ($preCheck['retry_after_seconds'] ?? 0)));
            Session::flash('old_email', $input['email']);
            return $this->redirect('/');
        }

        $validation = Validator::validate($input, [
            'email' => 'required|email|max:100',
            'password' => 'required|min:8|max:72',
        ]);

        if (!$validation['valid']) {
            $this->loginRateLimiter->registerFailedAttempt($ipAddress, '');
            Session::flash('error', 'Invalid credentials input.');
            Session::flash('old_email', $input['email']);
            return $this->redirect('/');
        }

        $success = $this->auth->attemptLogin(
            $input['email'],
            $input['password'],
            $request
        );

        if (!$success) {
            $postCheck = $this->loginRateLimiter->registerFailedAttempt($ipAddress, $normalizedEmail);
            if ((bool) ($postCheck['blocked'] ?? false)) {
                Session::flash('error', $this->buildRateLimitMessage((int) ($postCheck['retry_after_seconds'] ?? 0)));
            } else {
                Session::flash('error', 'Login failed. Check email/password or account lock state.');
            }
            Session::flash('old_email', $input['email']);
            return $this->redirect('/');
        }

        $this->loginRateLimiter->clearLoginAttempts($ipAddress, $normalizedEmail);

        Session::flash('success', 'Login successful.');
        return $this->redirect($this->resolveHomePathByRole());
    }

    public function logout(Request $request)
    {
        $this->auth->logout($request);
        return $this->redirect('/');
    }

    private function resolveHomePathByRole(): string
    {
        $role = strtolower((string) Session::get('auth.role', ''));
        return self::STAFF_HOME_ROLE_MAP[$role] ?? '/dashboard';
    }

    private function buildRateLimitMessage(int $retryAfterSeconds): string
    {
        $safeSeconds = max(1, $retryAfterSeconds);
        $retryAfterMinutes = max(1, (int) ceil($safeSeconds / 60));

        return 'Too many login attempts. Please try again in ' . $retryAfterMinutes . ' minute(s).';
    }
}
