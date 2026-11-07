<?php

declare(strict_types=1);

namespace Vts\Core;

/**
 * Simple in-memory/DB rate limiter keyed by identifier.
 * Persists windows in the database so it survives across requests.
 */
class RateLimit
{
    public static function hit(string $key, int $max = 0, int $window = 0): void
    {
        if ($max === 0) {
            $max = config('security.rate_limit.login.max');
            $window = config('security.rate_limit.login.window');
        }
        $now = time();
        $row = Database::fetch('SELECT * FROM rate_limits WHERE bucket = :k LIMIT 1', ['k' => $key]);
        if (!$row) {
            Database::insert('rate_limits', [
                'bucket' => $key,
                'count' => 1,
                'window_start' => $now,
                'window_end' => $now + $window,
            ]);
            return;
        }
        if ((int)$row['window_end'] < $now) {
            Database::update('rate_limits', ['count' => 1, 'window_start' => $now, 'window_end' => $now + $window],
                'bucket = :k', ['k' => $key]);
            return;
        }
        Database::update('rate_limits', ['count' => (int)$row['count'] + 1], 'bucket = :k', ['k' => $key]);
    }

    public static function exceeded(string $key, int $max = 0): bool
    {
        if ($max === 0) {
            $max = config('security.rate_limit.login.max');
        }
        $row = Database::fetch('SELECT * FROM rate_limits WHERE bucket = :k LIMIT 1', ['k' => $key]);
        if (!$row || (int)$row['window_end'] < time()) {
            return false;
        }
        return (int)$row['count'] > $max;
    }

    /** Clear a bucket, e.g. after a successful login. */
    public static function reset(string $key): void
    {
        Database::delete('rate_limits', 'bucket = :k', ['k' => $key]);
    }

    /** Seconds until the current window closes (0 when no bucket exists). */
    public static function retryAfter(string $key): int
    {
        $row = Database::fetch('SELECT window_end FROM rate_limits WHERE bucket = :k LIMIT 1', ['k' => $key]);
        return $row ? max(0, (int) $row['window_end'] - time()) : 0;
    }

    /** Prune expired buckets periodically. */
    public static function prune(): void
    {
        Database::run('DELETE FROM rate_limits WHERE window_end < :t', ['t' => time() - 86400]);
    }
}
