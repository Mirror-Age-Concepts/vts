<?php

declare(strict_types=1);

namespace Vts\Core;

/**
 * Request wrapper — safe access to input with sanitisation.
 */
class Request
{
    public static function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    public static function path(): string
    {
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $base = config('app.base_path', '');
        if ($base !== '' && str_starts_with($uri, $base)) {
            $uri = substr($uri, strlen($base));
        }
        return ltrim(rtrim($uri, '/'), '/') ?: '/';
    }

    public static function isPost(): bool
    {
        return self::method() === 'POST';
    }

    public static function isAjax(): bool
    {
        return strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
    }

    /** Expects JSON body. */
    public static function wantsJson(): bool
    {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        return str_contains($accept, 'application/json')
            || (self::method() === 'POST' && str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'application/json'));
    }

    public static function input(?string $key = null, $default = null)
    {
        $raw = file_get_contents('php://input');
        $body = [];
        if (str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') && $raw !== '' && $raw !== false) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $body = $decoded;
            }
        }
        $data = array_replace($body, $_GET, $_POST);

        if ($key === null) {
            return $data;
        }
        return array_key_exists($key, $data) ? $data[$key] : $default;
    }

    public static function all(): array
    {
        return self::input();
    }

    /** Raw uploaded file entry. */
    public static function file(string $key): ?array
    {
        return $_FILES[$key] ?? null;
    }

    public static function ip(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    public static function userAgent(): string
    {
        return substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255);
    }

    public static function hasToken(): bool
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        return str_starts_with($header, 'Bearer ');
    }

    public static function bearerToken(): ?string
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if (str_starts_with($header, 'Bearer ')) {
            return trim(substr($header, 7));
        }
        return null;
    }
}
