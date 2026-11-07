<?php

declare(strict_types=1);

/**
 * VTS bootstrap — autoloader, config, helpers and global error handling.
 */

// ---------------------------------------------------------------------------
// Environment (.env loader)
// ---------------------------------------------------------------------------
function vts_load_env(string $dir): void
{
    $file = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . '.env';
    if (!is_file($file)) {
        return;
    }
    $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || str_starts_with($line, ';')) {
            continue;
        }
        $pos = strpos($line, '=');
        if ($pos === false) {
            continue;
        }
        $key = trim(substr($line, 0, $pos));
        $value = trim(substr($line, $pos + 1));
        if ($key === '' || getenv($key) !== false) {
            continue; // real environment variables take precedence
        }
        if ($value !== '' && ($value[0] === '"' || $value[0] === "'")) {
            $quote = $value[0];
            $end = strpos($value, $quote, 1);
            // Quoted values may contain '#', so stop at the closing quote; the rest is a comment.
            $value = $end === false ? substr($value, 1) : substr($value, 1, $end - 1);
        } else {
            // Unquoted values end at the first whitespace-preceded '#'.
            $value = trim((string) preg_replace('/\s+#.*$/', '', $value));
        }
        putenv($key . '=' . $value);
        $_ENV[$key] = $value;
    }
}

vts_load_env(dirname(__DIR__));

// ---------------------------------------------------------------------------
// Config
// ---------------------------------------------------------------------------
$GLOBALS['vts_config'] = require __DIR__ . '/config.php';

function config(?string $key = null, $default = null)
{
    $cfg = $GLOBALS['vts_config'];
    if ($key === null) {
        return $cfg;
    }
    foreach (explode('.', $key) as $segment) {
        if (!is_array($cfg) || !array_key_exists($segment, $cfg)) {
            return $default;
        }
        $cfg = $cfg[$segment];
    }
    return $cfg;
}

// ---------------------------------------------------------------------------
// Environment helper
// ---------------------------------------------------------------------------
function env(string $key, $default = null)
{
    $value = getenv($key);
    if ($value === false) {
        return $default;
    }
    $lower = strtolower($value);
    if ($lower === 'true' || $lower === '(true)' || $lower === '1') {
        return true;
    }
    if ($lower === 'false' || $lower === '(false)' || $lower === '0') {
        return false;
    }
    if ($lower === 'null' || $lower === '(null)') {
        return null;
    }
    return $value;
}

// ---------------------------------------------------------------------------
// Autoloader (PSR-4 style: Vts\ namespace -> app/ subfolders)
// ---------------------------------------------------------------------------
spl_autoload_register(function (string $class): void {
    $prefix = 'Vts\\';
    if (str_starts_with($class, $prefix)) {
        $relative = substr($class, strlen($prefix));
        $file = __DIR__ . '/' . str_replace('\\', '/', $relative) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

// ---------------------------------------------------------------------------
// Logging (size-based rotation; must never throw)
// ---------------------------------------------------------------------------
function vts_log_file(): string
{
    return rtrim(config('storage.log_dir'), '/\\') . '/' . config('storage.log_file', 'app.log');
}

function vts_log_rotate(string $path, int $maxBytes, int $keep): bool
{
    if ($maxBytes <= 0 || $keep < 1 || !is_file($path)) {
        return false;
    }
    clearstatcache(true, $path);
    $size = @filesize($path);
    if ($size === false || $size < $maxBytes) {
        return false;
    }
    @unlink($path . '.' . $keep);
    for ($i = $keep - 1; $i >= 1; $i--) {
        if (is_file($path . '.' . $i)) {
            @rename($path . '.' . $i, $path . '.' . ($i + 1));
        }
    }
    return @rename($path, $path . '.1');
}

/** Rotation is best-effort: if it fails, the entry still appends to the current file. */
function vts_log(string $line): void
{
    $path = vts_log_file();
    vts_log_rotate(
        $path,
        (int) config('storage.rotate_bytes', 5 * 1024 * 1024),
        (int) config('storage.keep', 5)
    );
    @file_put_contents($path, $line, FILE_APPEND | LOCK_EX);
}

// ---------------------------------------------------------------------------
// Global exception handler
// ---------------------------------------------------------------------------
function vts_exception_handler(Throwable $e): void
{
    vts_log('[' . date('Y-m-d H:i:s') . '] '
        . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() . PHP_EOL
        . $e->getTraceAsString() . PHP_EOL);

    if (config('app.debug')) {
        echo '<pre style="background:#f2f2f2;padding:12px;font-family:monospace;font-size:12px">'
            . htmlspecialchars((string)$e, ENT_QUOTES, 'UTF-8') . '</pre>';
        return;
    }

    // Production: log only; respond with a correct status + appropriate surface.
    http_response_code(500);
    if (\Vts\Core\Request::hasToken() || \Vts\Core\Request::wantsJson()) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'An unexpected error occurred.'], JSON_UNESCAPED_UNICODE);
    } else {
        try {
            require \Vts\Core\View::dir() . '/errors/500.php';
        } catch (\Throwable $t) {
            // View layer itself failed — fall back to the static message.
            echo 'An unexpected error occurred. Please contact the system administrator.';
        }
    }
    exit(1);
}

function vts_error_handler(int $severity, string $message, string $file, int $line): bool
{
    vts_log('[' . date('Y-m-d H:i:s') . "] $message @ $file:$line" . PHP_EOL);
    return false;
}

set_exception_handler('vts_exception_handler');
set_error_handler('vts_error_handler');

date_default_timezone_set(config('app.timezone', 'UTC'));

// ---------------------------------------------------------------------------
// Generic helpers
// ---------------------------------------------------------------------------

/** Escape output for HTML (XSS protection). */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/** Generate a cryptographically secure random token. */
function generate_token(int $bytes = 32): string
{
    return bin2hex(random_bytes($bytes));
}

/** Current user via Auth facade (web session or bearer token). */
function current_user(): ?array
{
    return \Vts\Core\Auth::user();
}

/** Full URL to a public asset. */
function asset(string $path): string
{
    return rtrim(config('app.url'), '/') . '/assets/' . ltrim($path, '/');
}

/** Full URL to an app route. */
function url(string $path = ''): string
{
    return rtrim(config('app.url'), '/') . '/' . ltrim($path, '/');
}

/** Format a phone number for storage (E.164-ish local format). */
function normalize_phone(?string $phone): ?string
{
    if ($phone === null || trim($phone) === '') {
        return null;
    }
    $phone = preg_replace('/[^0-9+]/', '', $phone);
    if (preg_match('/^\+234(7|8|9)\d{9}$/', $phone)) {
        return $phone;
    }
    if (preg_match('/^0(7|8|9)\d{9}$/', $phone)) {
        return '+234' . substr($phone, 1);
    }
    return $phone;
}

/** Flash message helpers (session-based). */
function flash_set(string $type, string $message): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $_SESSION['vts_flash'] = ['type' => $type, 'message' => $message];
}

function flash_consume(): ?array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $flash = $_SESSION['vts_flash'] ?? null;
    unset($_SESSION['vts_flash']);
    return $flash;
}

/** Current date helpers. */
function now_sql(): string
{
    return date('Y-m-d H:i:s');
}

function today_sql(): string
{
    return date('Y-m-d');
}
