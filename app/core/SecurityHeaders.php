<?php

declare(strict_types=1);

namespace Vts\Core;

/**
 * Baseline response headers.
 *
 * The CSP keeps 'unsafe-inline' for scripts and styles because views still
 * embed inline handlers/blocks; removing it requires the nonce migration.
 */
final class SecurityHeaders
{
    public static function policy(): string
    {
        return "default-src 'self'; "
            . "base-uri 'self'; "
            . "object-src 'none'; "
            . "frame-ancestors 'self'; "
            . "form-action 'self'; "
            . "script-src 'self' 'unsafe-inline'; "
            . "style-src 'self' 'unsafe-inline'; "
            . "img-src 'self' data:; "
            . "font-src 'self'; "
            . "connect-src 'self'";
    }

    public static function emit(bool $enforce): void
    {
        header_remove('X-Powered-By');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');

        $name = $enforce ? 'Content-Security-Policy' : 'Content-Security-Policy-Report-Only';
        header($name . ': ' . self::policy());
    }
}
