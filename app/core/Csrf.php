<?php

declare(strict_types=1);

namespace Vts\Core;

use Vts\Core\Request;
use Vts\Core\Response;

/**
 * CSRF protection via synchronizer tokens.
 */
class Csrf
{
    public static function token(): string
    {
        Auth::startSession();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = generate_token(32);
        }
        return $_SESSION['csrf_token'];
    }

    /** Hidden input field for forms. */
    public static function field(): string
    {
        return '<input type="hidden" name="' . config('security.csrf_token_name') . '" value="'
            . e(self::token()) . '">';
    }

    public static function verify(?string $token = null): bool
    {
        Auth::startSession();
        $provided = $token ?? Request::input(config('security.csrf_token_name'));
        $expected = $_SESSION['csrf_token'] ?? null;
        return is_string($provided) && is_string($expected) && hash_equals($expected, $provided);
    }

    /** Enforce CSRF on state-changing requests. */
    public static function protect(): void
    {
        if (!in_array(Request::method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return;
        }
        if (Request::hasToken()) {
            return; // bearer-token APIs are stateless and validated separately
        }
        if (Request::wantsJson()) {
            return; // mobile/SPA clients use bearer tokens, not CSRF
        }
        if (!self::verify()) {
            // 403, not Laravel-style 419: this Apache/mod_php build maps
            // unknown status codes to 500; 403 is both standard and safe.
            Response::error('CSRF token mismatch. Please refresh and try again.', 403);
        }
    }
}
