<?php

declare(strict_types=1);

namespace Vts\Core;

/**
 * Response helpers for JSON and HTTP redirects.
 */
class Response
{
    public static function json($data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /**
     * JSON with private client caching + ETag validation (read-only APIs).
     * A matching If-None-Match returns 304 with no body.
     */
    public static function jsonCached($data, int $ttl = 60, ?string $etag = null): void
    {
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $etag = $etag ?: '"' . hash('sha256', (string) $json) . '"';
        header('Cache-Control: private, max-age=' . max(0, $ttl));
        header('ETag: ' . $etag);
        $clientTag = trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? ''));
        if ($clientTag !== '' && $clientTag === $etag) {
            http_response_code(304);
            exit;
        }
        http_response_code(200);
        header('Content-Type: application/json; charset=utf-8');
        echo $json;
        exit;
    }

    public static function error(string $message, int $status = 400, array $errors = []): void
    {
        self::json(['success' => false, 'message' => $message, 'errors' => $errors], $status);
    }

    public static function success($data = [], string $message = 'OK', int $status = 200): void
    {
        self::json(['success' => true, 'message' => $message, 'data' => $data], $status);
    }

    /** Send a generated file (CSV/XLSX) as a private download. */
    public static function download(string $content, string $filename, string $contentType): void
    {
        $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', basename($filename)) ?: 'download';
        header('Content-Type: ' . $contentType);
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($content));
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');
        echo $content;
        exit;
    }

    public static function redirect(string $path): void
    {
        header('Location: ' . url($path));
        exit;
    }

    public static function status(int $code): void
    {
        http_response_code($code);
    }

    public static function notFound(): void
    {
        if (Request::hasToken() || Request::wantsJson()) {
            self::json(['success' => false, 'message' => 'Not found'], 404);
        }
        http_response_code(404);
        require View::dir() . '/errors/404.php';
        exit;
    }

    /** Unsupported HTTP verb on an existing path (Module 02). */
    public static function methodNotAllowed(array $allowed): void
    {
        if ($allowed) {
            header('Allow: ' . implode(', ', array_unique($allowed)));
        }
        if (Request::hasToken() || Request::wantsJson()) {
            self::json(['success' => false, 'message' => 'Method not allowed'], 405);
        }
        http_response_code(405);
        require View::dir() . '/errors/405.php';
        exit;
    }
}
