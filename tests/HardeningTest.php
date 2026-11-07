<?php

declare(strict_types=1);

namespace VtsTest;

use Vts\Core\SecurityHeaders;

/**
 * Module 04 hardening: CSP policy, log rotation, dotenv comment parsing,
 * uploads execution guard.
 */
final class HardeningTest extends TestCase
{
    private function tempDir(string $prefix): string
    {
        $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $prefix . bin2hex(random_bytes(4));
        mkdir($dir, 0775, true);
        return $dir;
    }

    private function removeFiles(string $dir): void
    {
        foreach (glob($dir . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($dir);
    }

    public function testContentSecurityPolicyIsLocalOnlyAndHardened(): void
    {
        $policy = SecurityHeaders::policy();
        $this->assertStringNotContainsString('cdn.jsdelivr.net', $policy, 'vendored assets only');
        $this->assertStringNotContainsString('http://', $policy);
        $this->assertStringNotContainsString('https://', $policy);
        foreach ([
            "default-src 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "frame-ancestors 'self'",
            "form-action 'self'",
            "connect-src 'self'",
        ] as $directive) {
            $this->assertStringContainsString($directive, $policy);
        }
        $this->assertStringContainsString("'unsafe-inline'", $policy, 'pre-nonce views still require it');
    }

    public function testLogDoesNotRotateBelowThreshold(): void
    {
        $dir = $this->tempDir('vts-log-');
        $log = $dir . DIRECTORY_SEPARATOR . 'app.log';
        file_put_contents($log, str_repeat('A', 50));

        $this->assertFalse(vts_log_rotate($log, 100, 3));
        $this->assertTrue(is_file($log));
        $this->assertFalse(is_file($log . '.1'));

        $this->removeFiles($dir);
    }

    public function testLogRotationShiftsAndKeepsConfiguredCopies(): void
    {
        $dir = $this->tempDir('vts-log-');
        $log = $dir . DIRECTORY_SEPARATOR . 'app.log';

        file_put_contents($log, str_repeat('A', 200));
        $this->assertTrue(vts_log_rotate($log, 100, 2));
        $this->assertFalse(is_file($log));
        $this->assertSame(str_repeat('A', 200), file_get_contents($log . '.1'));

        file_put_contents($log, str_repeat('B', 200));
        $this->assertTrue(vts_log_rotate($log, 100, 2));
        $this->assertSame(str_repeat('A', 200), file_get_contents($log . '.2'));
        $this->assertSame(str_repeat('B', 200), file_get_contents($log . '.1'));

        file_put_contents($log, str_repeat('C', 200));
        $this->assertTrue(vts_log_rotate($log, 100, 2));
        $this->assertFalse(is_file($log . '.3'), 'retention keeps at most 2 copies');
        $this->assertSame(str_repeat('B', 200), file_get_contents($log . '.2'));
        $this->assertSame(str_repeat('C', 200), file_get_contents($log . '.1'));

        $this->removeFiles($dir);
    }

    public function testEnvLoaderStripsInlineCommentsOutsideQuotes(): void
    {
        $dir = $this->tempDir('vts-env-');
        $keys = ['VTS_HARDEN_UNQUOTED', 'VTS_HARDEN_QUOTED', 'VTS_HARDEN_QUOTED_TRAIL', 'VTS_HARDEN_UNTERMINATED'];
        foreach ($keys as $key) {
            putenv($key);
            unset($_ENV[$key]);
        }

        file_put_contents($dir . DIRECTORY_SEPARATOR . '.env', implode("\n", [
            'VTS_HARDEN_UNQUOTED=alpha   # trailing note',
            'VTS_HARDEN_QUOTED="a # b"',
            'VTS_HARDEN_QUOTED_TRAIL="value"    # note',
            'VTS_HARDEN_UNTERMINATED="unclosed # x',
        ]));

        vts_load_env($dir);

        $this->assertSame('alpha', getenv('VTS_HARDEN_UNQUOTED'));
        $this->assertSame('a # b', getenv('VTS_HARDEN_QUOTED'));
        $this->assertSame('value', getenv('VTS_HARDEN_QUOTED_TRAIL'));
        $this->assertSame('unclosed # x', getenv('VTS_HARDEN_UNTERMINATED'));

        foreach ($keys as $key) {
            putenv($key);
            unset($_ENV[$key]);
        }
        $this->removeFiles($dir);
    }

    public function testUploadsDirectoryRefusesExecutableTypes(): void
    {
        $guard = dirname(__DIR__) . '/public/uploads/.htaccess';
        $this->assertTrue(is_file($guard), 'uploads guard must exist');
        $content = (string) file_get_contents($guard);
        $this->assertStringContainsString('Require all denied', $content);
        $this->assertStringContainsString('SetHandler none', $content);
        $this->assertStringContainsString('php_flag engine off', $content);
        $this->assertStringContainsString('Options -Indexes', $content);
        $this->assertStringContainsString('X-Content-Type-Options', $content);
    }
}
