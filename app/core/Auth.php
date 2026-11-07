<?php

declare(strict_types=1);

namespace Vts\Core;

use Vts\Core\Database;
use Vts\Core\RateLimit;
use Vts\Core\Request;

/**
 * Authentication & authorization facade.
 *
 * Web sessions use HttpOnly + SameSite cookies. Mobile/API clients use
 * opaque bearer tokens stored hashed in the database.
 */
class Auth
{
    public const SESSION_USER_KEY = 'vts_user_id';

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        // Hardened session configuration (Module 04): strict mode refuses
        // attacker-chosen session ids, cookie-only ids block URL/proxy leakage.
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');
        ini_set('session.gc_maxlifetime', (string) config('auth.session_lifetime'));
        session_name(config('auth.session_name'));
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        session_set_cookie_params([
            'lifetime' => config('auth.session_lifetime'),
            'path' => '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    /**
     * Attempt login by email + password (with pepper + bcrypt).
     */
    public static function attempt(string $email, string $password): array
    {
        $fail = ['success' => false, 'message' => 'Invalid email or password.'];
        $throttle = 'login:' . self::keyForIp();

        // Count first (exceeded() is strictly greater-than), so the 6th attempt
        // after 5 failures is refused. Blocked retries bump the count but never
        // move window_end, so they cannot extend the lockout.
        RateLimit::hit($throttle);
        if (RateLimit::exceeded($throttle)) {
            return [
                'success' => false,
                'message' => 'Too many login attempts. Please try again later.',
                'locked' => true,
                'retry_after' => RateLimit::retryAfter($throttle),
            ];
        }

        $user = Database::fetch(
            'SELECT * FROM users WHERE email = :email AND deleted_at IS NULL LIMIT 1',
            ['email' => strtolower(trim($email))]
        );
        if (!$user) {
            return $fail;
        }
        if ((int)$user['status'] !== 1) {
            return ['success' => false, 'message' => 'Account is inactive. Contact the administrator.'];
        }

        if (!self::verifyPassword($password, $user['password_hash'])) {
            Audit::record($user['id'], 'login_failed', 'auth', 'user', $user['id'], 'Invalid password');
            return $fail;
        }

        // A valid password clears the failure budget for this IP.
        RateLimit::reset($throttle);

        // 2FA gate for privileged roles
        $roleKeys = self::roleKeys((int)$user['id']);
        $needs2fa = array_intersect($roleKeys, config('auth.require_2fa_roles')) !== [];
        if ($needs2fa && !empty($user['two_factor_enabled'])) {
            return [
                'success' => false,
                'needs_2fa' => true,
                'message' => 'Two-factor verification required.',
                'pending_user' => $user['id'],
            ];
        }

        return self::establishSession($user);
    }

    public static function verify2fa(int $userId, string $code): array
    {
        $user = Database::fetch('SELECT * FROM users WHERE id = :id LIMIT 1', ['id' => $userId]);
        if (!$user) {
            return ['success' => false, 'message' => 'Invalid verification request.'];
        }
        if (!hash_equals((string)$user['two_factor_secret'], self::hash2fa($code))) {
            Audit::record($userId, '2fa_failed', 'auth', 'user', $userId, 'Invalid 2FA code');
            return ['success' => false, 'message' => 'Invalid verification code.'];
        }
        return self::establishSession($user);
    }

    private static function establishSession(array $user): array
    {
        self::startSession();
        session_regenerate_id(true);
        $_SESSION[self::SESSION_USER_KEY] = (int)$user['id'];
        Database::update('users', [
            'last_login_at' => date('Y-m-d H:i:s'),
            'last_login_ip' => Request::ip(),
        ], 'id = :id', ['id' => (int)$user['id']]);

        Audit::record($user['id'], 'login_success', 'auth', 'user', $user['id'], 'Login successful');

        return [
            'success' => true,
            'message' => 'Login successful.',
            'user' => self::user(),
        ];
    }

    public static function logout(): void
    {
        $user = self::user();
        if ($user) {
            Audit::record($user['id'], 'logout', 'auth', 'user', $user['id'], 'Logout');
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'],
                    $params['secure'], $params['httponly']);
            }
            session_destroy();
        }
    }

    /** Resolve the current authenticated user (session or bearer token). */
    public static function user(): ?array
    {
        if (Request::hasToken()) {
            return self::userFromToken(Request::bearerToken());
        }
        self::startSession();
        if (!isset($_SESSION[self::SESSION_USER_KEY])) {
            return null;
        }
        $user = Database::fetch(
            'SELECT u.*, GROUP_CONCAT(r.key) AS role_keys
               FROM users u
               LEFT JOIN user_roles ur ON ur.user_id = u.id
               LEFT JOIN roles r ON r.id = ur.role_id
              WHERE u.id = :id AND u.deleted_at IS NULL AND u.status = 1
              GROUP BY u.id LIMIT 1',
            ['id' => (int)$_SESSION[self::SESSION_USER_KEY]]
        );
        return $user ?: null;
    }

    /** A user array stripped of sensitive fields, safe for JSON responses. */
    public static function public(array $user): array
    {
        unset($user['password_hash'], $user['two_factor_secret']);
        return $user;
    }

    // -----------------------------------------------------------------------
    // API bearer tokens
    // -----------------------------------------------------------------------

    public static function issueToken(int $userId, string $device = 'web'): string
    {
        $plain = generate_token(32);
        $hash = hash('sha256', $plain);
        $expires = date('Y-m-d H:i:s', time() + config('auth.token_lifetime'));
        Database::insert('api_tokens', [
            'user_id' => $userId,
            'token_hash' => $hash,
            'device' => $device,
            'expires_at' => $expires,
            'last_used_at' => date('Y-m-d H:i:s'),
        ]);
        Audit::record($userId, 'token_issued', 'auth', 'user', $userId, "API token issued ($device)");
        return $plain;
    }

    public static function revokeToken(?string $plain = null): void
    {
        if ($plain === null) {
            $plain = Request::bearerToken();
        }
        if (!$plain) {
            return;
        }
        Database::delete('api_tokens', 'token_hash = :h', ['h' => hash('sha256', $plain)]);
    }

    private static function userFromToken(?string $plain): ?array
    {
        if (!$plain) {
            return null;
        }
        $token = Database::fetch(
            'SELECT t.user_id FROM api_tokens t
              WHERE t.token_hash = :h AND t.expires_at > NOW() LIMIT 1',
            ['h' => hash('sha256', $plain)]
        );
        if (!$token) {
            return null;
        }
        $user = Database::fetch(
            'SELECT u.*, GROUP_CONCAT(r.key) AS role_keys
               FROM users u
               LEFT JOIN user_roles ur ON ur.user_id = u.id
               LEFT JOIN roles r ON r.id = ur.role_id
              WHERE u.id = :id AND u.deleted_at IS NULL AND u.status = 1
              GROUP BY u.id LIMIT 1',
            ['id' => (int)$token['user_id']]
        );
        if (!$user) {
            return null;
        }
        Database::update('api_tokens', ['last_used_at' => date('Y-m-d H:i:s')], 'token_hash = :h', ['h' => hash('sha256', $plain)]);
        return $user;
    }

    // -----------------------------------------------------------------------
    // Authorization (RBAC)
    // -----------------------------------------------------------------------

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function requireAuth(): ?array
    {
        $user = self::user();
        if (!$user) {
            if (Request::hasToken() || Request::wantsJson()) {
                Response::error('Unauthenticated.', 401);
            }
            Response::redirect('login');
        }
        return $user;
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user ? (int)$user['id'] : null;
    }

    public static function hasRole(...$keys): bool
    {
        $user = self::user();
        if (!$user) {
            return false;
        }
        $userKeys = array_filter(explode(',', (string)$user['role_keys']));
        return array_intersect($userKeys, $keys) !== [];
    }

    public static function roleKeys(int $userId): array
    {
        $rows = Database::fetchAll(
            'SELECT r.key FROM user_roles ur JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = :id',
            ['id' => $userId]
        );
        return array_column($rows, 'key');
    }

    public static function roleNames(int $userId): array
    {
        $rows = Database::fetchAll(
            'SELECT r.name FROM user_roles ur JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = :id',
            ['id' => $userId]
        );
        return array_column($rows, 'name');
    }

    /**
     * Guard: require at least one of the given role keys.
     * Redirects (web) or 403 (API) when unauthorized.
     */
    public static function requireRole(...$keys): void
    {
        self::requireAuth();
        if (!self::hasRole(...$keys)) {
            if (Request::hasToken() || Request::wantsJson()) {
                Response::error('Forbidden: insufficient privileges.', 403);
            }
            http_response_code(403);
            $GLOBALS['vts_error'] = 'Forbidden: insufficient privileges.';
            require View::dir() . '/errors/403.php';
            exit;
        }
    }

    // -----------------------------------------------------------------------
    // Password hashing (bcrypt + application pepper)
    // -----------------------------------------------------------------------

    public static function hashPassword(string $password): string
    {
        $peppered = $password . config('security.password_pepper');
        return password_hash($peppered, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    public static function verifyPassword(string $password, string $hash): bool
    {
        $peppered = $password . config('security.password_pepper');
        return password_verify($peppered, $hash);
    }

    public static function hash2fa(string $code): string
    {
        return hash('sha256', strtoupper(trim($code)) . config('security.password_pepper'));
    }

    // -----------------------------------------------------------------------
    // Internal helpers
    // -----------------------------------------------------------------------

    private static function keyForIp(): string
    {
        return str_replace('.', '_', Request::ip());
    }
}
