<?php

declare(strict_types=1);

namespace Vts\Controllers;

use Vts\Core\Auth;
use Vts\Core\Controller;
use Vts\Core\Database;
use Vts\Core\Request;
use Vts\Core\View;

class AuthController extends Controller
{
    public function showLogin(): void
    {
        if (Auth::check()) {
            $this->redirect('dashboard');
        }
        View::render('auth/login', ['csrf' => \Vts\Core\Csrf::token()], false);
    }

    public function login(): void
    {
        $email = (string) Request::input('email');
        $password = (string) Request::input('password');

        if ($email === '' || $password === '') {
            $this->errorJson('Email and password are required.');
        }

        $result = Auth::attempt($email, $password);

        if (!empty($result['locked'])) {
            if (Request::wantsJson() || Request::isAjax()) {
                header('Retry-After: ' . max(1, (int) ($result['retry_after'] ?? 0)));
                $this->errorJson($result['message'] ?? 'Too many login attempts.', 429);
            }
            $this->flash('error', $result['message'] ?? 'Too many login attempts.');
            $this->redirect('login');
        }

        if (!empty($result['needs_2fa'])) {
            Auth::startSession();
            $_SESSION['vts_2fa_user'] = (int) $result['pending_user'];
            $this->successJson(['needs_2fa' => true, 'user_id' => $result['pending_user']],
                'Two-factor verification required.');
        }

        if (!empty($result['success'])) {
            if (Request::wantsJson() || Request::isAjax()) {
                $token = Auth::issueToken((int)($result['user']['id']), 'mobile');
                $payload = Auth::public($result['user'] ?? []);
                $payload['token'] = $token;
                $this->successJson($payload, $result['message'] ?? 'Login successful.');
            }
            $this->flash('success', $result['message'] ?? 'Login successful.');
            $this->redirect('dashboard');
        }

        unset($_SESSION['vts_2fa_user']);

        if (Request::wantsJson() || Request::isAjax()) {
            $this->errorJson($result['message'] ?? 'Login failed.', 401);
        }

        $this->flash('error', $result['message'] ?? 'Login failed.');
        $this->redirect('login');
    }

    public function show2fa(): void
    {
        Auth::startSession();
        $pending = $_SESSION['vts_2fa_user'] ?? null;
        if (!$pending) {
            $this->redirect('login');
        }
        View::render('auth/2fa', ['csrf' => \Vts\Core\Csrf::token(), 'user_id' => $pending], false);
    }

    public function verify2fa(): void
    {
        $userId = (int) Request::input('user_id');
        $code = (string) Request::input('code');
        $result = Auth::verify2fa($userId, $code);
        if (!$result['success']) {
            $this->errorJson($result['message'], 401);
        }
        $this->successJson(Auth::public($result['user']), 'Login successful.');
    }

    public function logout(): void
    {
        if (Request::hasToken()) {
            Auth::revokeToken();
            $this->successJson([], 'Logged out.');
        }
        Auth::logout();
        $this->redirect('login');
    }

    public function showForgot(): void
    {
        View::render('auth/forgot', ['csrf' => \Vts\Core\Csrf::token()], false);
    }

    public function forgotPassword(): void
    {
        $email = strtolower(trim((string) Request::input('email')));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->errorJson('A valid email address is required.');
        }

        $user = Database::fetch('SELECT id FROM users WHERE email = :e AND deleted_at IS NULL', ['e' => $email]);
        if (!$user) {
            // Do not disclose whether the account exists.
            $this->successJson([], 'If that email exists, a reset link has been sent.');
        }

        // Invalidate previous resets for this user.
        Database::run('DELETE FROM password_resets WHERE user_id = :u', ['u' => $user['id']]);

        $plain = generate_token(32);
        Database::insert('password_resets', [
            'user_id' => $user['id'],
            'email' => $email,
            'token_hash' => hash('sha256', $plain),
            'expires_at' => date('Y-m-d H:i:s', time() + 3600),
        ]);

        $resetUrl = url('reset-password/' . $plain);
        // Development mode: echo the link. Production would dispatch email.
        $devNote = config('app.env') !== 'production'
            ? "\n[DEV ONLY] Reset link: {$resetUrl}"
            : '';

        $this->successJson(['reset_url' => $resetUrl], 'Password reset initiated.' . $devNote);
    }

    public function showReset(string $token): void
    {
        $reset = Database::fetch(
            'SELECT * FROM password_resets WHERE token_hash = :h AND expires_at > NOW() AND used_at IS NULL LIMIT 1',
            ['h' => hash('sha256', $token)]
        );
        if (!$reset) {
            View::render('errors/404', ['message' => 'This password reset link is invalid or has expired.'], false);
            return;
        }
        View::render('auth/reset', ['csrf' => \Vts\Core\Csrf::token(), 'token' => $token], false);
    }

    public function resetPassword(): void
    {
        $token = (string) Request::input('token');
        $password = (string) Request::input('password');
        $confirm = (string) Request::input('password_confirmation');

        if (mb_strlen($password) < config('auth.password_min_length')) {
            $this->errorJson('Password must be at least ' . config('auth.password_min_length') . ' characters.');
        }
        if ($password !== $confirm) {
            $this->errorJson('Passwords do not match.');
        }

        $reset = Database::fetch(
            'SELECT * FROM password_resets WHERE token_hash = :h AND expires_at > NOW() AND used_at IS NULL LIMIT 1',
            ['h' => hash('sha256', $token)]
        );
        if (!$reset) {
            $this->errorJson('This reset link is invalid or has expired.', 422);
        }

        $userId = (int) $reset['user_id'];
        Database::update('users', [
            'password_hash' => Auth::hashPassword($password),
            'must_change_password' => 0,
            'two_factor_secret' => null,
        ], 'id = :id', ['id' => $userId]);
        Database::update('password_resets', ['used_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => $reset['id']]);

        \Vts\Core\Audit::record($userId, 'password_reset', 'auth', 'user', $userId, 'Password reset via email link');
        $this->successJson([], 'Password reset successful. You can now log in.');
    }

    // -----------------------------------------------------------------------
    // Public registration (prospective agents)
    // -----------------------------------------------------------------------

    public function showRegister(): void
    {
        if (Auth::check()) {
            $this->redirect('dashboard');
        }
        View::render('auth/register', ['csrf' => \Vts\Core\Csrf::token()], false);
    }

    public function register(): void
    {
        $firstName = trim((string) Request::input('first_name'));
        $lastName  = trim((string) Request::input('last_name'));
        $email     = strtolower(trim((string) Request::input('email')));
        $phone     = trim((string) Request::input('phone'));
        $stateId   = (int) Request::input('state_id');
        $lgaId     = (int) Request::input('lga_id');
        $password  = (string) Request::input('password');
        $confirm   = (string) Request::input('password_confirmation');

        if ($firstName === '' || $lastName === '') {
            $this->errorJson('First name and last name are required.');
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->errorJson('A valid email address is required.');
        }
        if ($phone === '') {
            $this->errorJson('Phone number is required.');
        }
        if ($stateId < 1) {
            $this->errorJson('Please select your state.');
        }
        if ($lgaId < 1) {
            $this->errorJson('Please select your LGA.');
        }
        if (mb_strlen($password) < config('auth.password_min_length')) {
            $this->errorJson('Password must be at least ' . config('auth.password_min_length') . ' characters.');
        }
        if ($password !== $confirm) {
            $this->errorJson('Passwords do not match.');
        }

        // Check duplicate email
        $existing = Database::fetch('SELECT id FROM users WHERE email = :e AND deleted_at IS NULL', ['e' => $email]);
        if ($existing) {
            $this->errorJson('An account with this email already exists.');
        }

        // Create user
        $userId = Database::insert('users', [
            'first_name'           => $firstName,
            'last_name'            => $lastName,
            'email'                => $email,
            'phone'                => $phone,
            'password_hash'        => Auth::hashPassword($password),
            'status'               => 0,  // pending approval
            'must_change_password' => 1,
        ]);

        // Assign field_agent role
        $role = Database::fetch("SELECT id FROM roles WHERE `key` = 'field_agent'");
        if ($role) {
            Database::insert('user_roles', [
                'user_id' => $userId,
                'role_id' => (int) $role['id'],
            ]);
        }

        \Vts\Core\Audit::record($userId, 'register', 'auth', 'user', $userId,
            "Self-registration: {$firstName} {$lastName} ({$email})");

        $this->successJson([], 'Registration successful! Your account is pending administrator approval. You will be able to sign in once approved.');
    }

    // -----------------------------------------------------------------------
    // Public geography lookups (for registration form)
    // -----------------------------------------------------------------------

    public function publicStates(): void
    {
        $this->successJson(Database::fetchAll('SELECT id, name, code FROM states ORDER BY name'));
    }

    public function publicLgas(string $state): void
    {
        $this->successJson(Database::fetchAll('SELECT id, name FROM lgas WHERE state_id = :s ORDER BY name', ['s' => (int)$state]));
    }
}
