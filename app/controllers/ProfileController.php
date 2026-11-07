<?php

declare(strict_types=1);

namespace Vts\Controllers;

use Vts\Core\Auth;
use Vts\Core\Controller;
use Vts\Core\Database;
use Vts\Core\Request;
use Vts\Core\View;

class ProfileController extends Controller
{
    public function index(): void
    {
        Auth::requireAuth();
        $user = Auth::user();
        $sessions = Database::fetchAll(
            'SELECT * FROM audit_logs WHERE user_id = :id AND action IN ("login_success","login_failed","logout") ORDER BY created_at DESC LIMIT 20',
            ['id' => (int)$user['id']]);
        $devices = Database::fetchAll(
            'SELECT id, device, last_used_at, created_at, expires_at FROM api_tokens
              WHERE user_id = :id ORDER BY created_at DESC',
            ['id' => (int)$user['id']]);
        View::render('profile/index', [
            'pageTitle' => 'My Profile',
            'user' => $user,
            'sessions' => $sessions,
            'devices' => $devices,
        ]);
    }

    public function update(): void
    {
        Auth::requireAuth();
        $user = Auth::user();
        $data = Request::all();
        if ($data['first_name'] === '' || $data['last_name'] === '') {
            $this->errorJson('First and last names are required.');
        }
        $email = strtolower(trim($data['email']));
        $dup = Database::fetch('SELECT id FROM users WHERE email = :e AND id <> :id', ['e' => $email, 'id' => (int)$user['id']]);
        if ($dup) {
            $this->errorJson('That email is already in use.', 422);
        }
        Database::update('users', [
            'first_name' => trim($data['first_name']),
            'last_name' => trim($data['last_name']),
            'email' => $email,
            'phone' => normalize_phone($data['phone'] ?? null),
        ], 'id = :id', ['id' => (int)$user['id']]);
        $this->audit('profile_update', 'user', 'user', (int)$user['id'], 'Updated own profile');
        $this->successJson([], 'Profile updated.');
    }

    public function changePassword(): void
    {
        Auth::requireAuth();
        $user = Auth::user();
        $current = (string) Request::input('current_password');
        $new = (string) Request::input('new_password');
        $confirm = (string) Request::input('new_password_confirmation');

        if (!Auth::verifyPassword($current, $user['password_hash'])) {
            $this->errorJson('Current password is incorrect.');
        }
        if (mb_strlen($new) < config('auth.password_min_length')) {
            $this->errorJson('New password must be at least ' . config('auth.password_min_length') . ' characters.');
        }
        if ($new !== $confirm) {
            $this->errorJson('New passwords do not match.');
        }
        Database::update('users', [
            'password_hash' => Auth::hashPassword($new),
            'must_change_password' => 0,
        ], 'id = :id', ['id' => (int)$user['id']]);
        $this->audit('password_change', 'user', 'user', (int)$user['id'], 'Changed own password');
        $this->successJson([], 'Password updated successfully.');
    }

    public function toggle2fa(): void
    {
        Auth::requireAuth();
        $user = Auth::user();
        $enabled = (int)$user['two_factor_enabled'] === 1 ? 0 : 1;
        $secret = $enabled ? generate_token(8) : null;
        Database::update('users', [
            'two_factor_enabled' => $enabled,
            'two_factor_secret' => $secret ? Auth::hash2fa($secret) : null,
        ], 'id = :id', ['id' => (int)$user['id']]);
        $this->audit('2fa_' . ($enabled ? 'enable' : 'disable'), 'user', 'user', (int)$user['id'], 'Toggled 2FA');
        $this->successJson(['enabled' => $enabled === 1, 'secret' => $secret ?: null],
            $enabled ? 'Two-factor authentication enabled.' : 'Two-factor authentication disabled.');
    }

    public function issueToken(): void
    {
        Auth::requireAuth();
        $device = trim((string) Request::input('device'));
        $device = mb_substr($device !== '' ? $device : Request::userAgent(), 0, 120) ?: 'web';
        $plain = Auth::issueToken((int)Auth::id(), $device);
        $this->successJson(['token' => $plain], 'API token issued. Copy it now — it is shown only once.');
    }

    public function revokeToken(string $id): void
    {
        Auth::requireAuth();
        $uid = (int) Auth::id();
        $token = Database::fetch('SELECT id FROM api_tokens WHERE id = :id AND user_id = :u', ['id' => (int)$id, 'u' => $uid]);
        if (!$token) {
            $this->errorJson('Device not found.', 404);
        }
        Database::delete('api_tokens', 'id = :id', ['id' => (int)$id]);
        $this->audit('token_revoke', 'user', 'api_tokens', (int)$uid, 'Revoked API token #' . $id);
        $this->successJson([], 'Device access revoked.');
    }
}
