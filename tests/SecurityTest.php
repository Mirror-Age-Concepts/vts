<?php

declare(strict_types=1);

namespace VtsTest;

use Vts\Core\Audit;
use Vts\Core\Auth;
use Vts\Core\Csrf;
use Vts\Core\Database;
use Vts\Core\RateLimit;

/**
 * Security primitives: rate limiting windows, CSRF verification discipline,
 * audit logging, 2FA code hashing determinism.
 */
final class SecurityTest extends TestCase
{
    public function testRateLimitCountsHitsInsideWindow(): void
    {
        $bucket = 'test:' . uniqid('', true);
        RateLimit::hit($bucket, 3, 60);
        RateLimit::hit($bucket, 3, 60);
        RateLimit::hit($bucket, 3, 60);
        $row = Database::fetch('SELECT * FROM rate_limits WHERE bucket = :b', ['b' => $bucket]);
        $this->assertEquals(3, (int) $row['count']);
        $this->assertFalse(RateLimit::exceeded($bucket), '3 hits against max 3 must not exceed');
    }

    public function testRateLimitExceedsAfterAllowedBudgetIsSpent(): void
    {
        $bucket = 'test:' . uniqid('', true);
        RateLimit::hit($bucket, 1, 60); // 1st hit: budget consumed
        $this->assertFalse(RateLimit::exceeded($bucket, 1), 'exceed() is strictly greater-than semantics');
        RateLimit::hit($bucket, 1, 60); // 2nd hit: over budget
        $this->assertTrue(RateLimit::exceeded($bucket, 1), '2 hits against max 1 must exceed');
        // cleanup
        Database::delete('rate_limits', 'bucket = :b', ['b' => $bucket]);
    }

    public function testRateLimitResetClearsASpentBudget(): void
    {
        $bucket = 'test:' . uniqid('', true);
        RateLimit::hit($bucket, 1, 60);
        RateLimit::hit($bucket, 1, 60);
        $this->assertTrue(RateLimit::exceeded($bucket, 1));

        RateLimit::reset($bucket);
        $this->assertFalse(RateLimit::exceeded($bucket, 1));
        $this->assertNull(Database::fetch('SELECT bucket FROM rate_limits WHERE bucket = :b', ['b' => $bucket]));
    }

    public function testRateLimitRetryAfterStaysInsideTheWindow(): void
    {
        $bucket = 'test:' . uniqid('', true);
        RateLimit::hit($bucket, 5, 60);
        $retry = RateLimit::retryAfter($bucket);
        $this->assertGreaterThan(0, $retry);
        $this->assertLessThanOrEqual(60, $retry);

        RateLimit::reset($bucket);
        $this->assertSame(0, RateLimit::retryAfter($bucket));
    }

    public function testAuditRecordWritesAgentIpAndDevice(): void
    {
        $marker = 'audit_test_' . bin2hex(random_bytes(4));
        Audit::record(null, $marker, 'test', 'synthetic', null, 'integrity check');
        $row = Database::fetch(
            'SELECT * FROM audit_logs WHERE action = :a ORDER BY id DESC LIMIT 1',
            ['a' => substr($marker, 0, 50)]
        );
        $this->assertNotNull($row, 'audit row must exist');
        $this->assertArrayHasKey('ip_address', $row);
        $this->assertArrayHasKey('device', $row);
    }

    public function testCsrfTokenIsSessionStable(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            Auth::startSession();
        }
        $a = Csrf::token();
        $b = Csrf::token();
        $this->assertSame($a, $b, 'token must remain identical within one session');
        $this->assertGreaterThan(20, strlen($a), '32 raw bytes => 64 hex chars expected');
    }

    public function testCsrfVerifyRejectsMismatchAndProvidesFieldHtml(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            Auth::startSession();
        }
        $token = Csrf::token();
        $this->assertTrue(Csrf::verify($token));
        $this->assertFalse(Csrf::verify($token . 'tampered'));
        $this->assertFalse(Csrf::verify(''));
        $this->assertFalse(Csrf::verify(null), 'null token must not verify');
        $field = Csrf::field();
        $this->assertStringContainsString('name="_token"', $field);
        $this->assertStringContainsString('value="' . $token . '"', $field);
        unset($_SESSION['csrf_token']);
    }

    public function testTwoFactorCodeHashIsDeterministicAndCaseInsensitive(): void
    {
        $h1 = Auth::hash2fa('abc123');
        $h2 = Auth::hash2fa('ABC123');
        $this->assertSame($h1, $h2, '2FA hashing must be case-insensitive');
        $this->assertSame(64, strlen($h1), 'sha256 hex digest expected');
    }

    public function testSessionCookieConfigurationMatchesPolicy(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            Auth::startSession(); // applies the hardened cookie parameters
        }
        $params = session_get_cookie_params();
        $this->assertSame('Lax', $params['samesite'] ?? null, 'SameSite must be Lax');
        $this->assertTrue((bool) $params['httponly'], 'cookie must be HttpOnly');
        // secure flag is environment-dependent (HTTPS-only); do not assert here
    }

    /**
     * D-01 REGRESSION SENTINEL (fixed in Module 02): identifiers are now
     * backticked after strict validation, so reserved-word columns succeed.
     */
    public function testDefectD01ReservedWordColumnIsNowWritable(): void
    {
        $key = 'd01_' . bin2hex(random_bytes(4));
        Database::insert('settings', ['key' => $key, 'value' => 'sentinel']);
        $row = Database::fetch('SELECT * FROM settings WHERE `key` = :k', ['k' => $key]);
        $this->assertNotNull($row, 'reserved-word column `key` must now be insertable');

        Database::update('settings', ['value' => 'sentinel-2'], '`key` = :k', ['k' => $key]);
        $row = Database::fetch('SELECT value FROM settings WHERE `key` = :k', ['k' => $key]);
        $this->assertSame('sentinel-2', $row['value']);

        Database::delete('settings', '`key` = :k', ['k' => $key]);
        $this->assertNull(Database::fetch('SELECT id FROM settings WHERE `key` = :k', ['k' => $key]));
    }

    /**
     * Identifier allowlisting (Module 02): malformed identifiers are rejected
     * outright, and unknown tables cannot be written even from trusted code.
     */
    public function testWriteHelpersRejectInvalidIdentifiers(): void
    {
        $threw = false;
        try {
            Database::insert('parties', ['acronym; DROP TABLE x' => 'oops']);
        } catch (\RuntimeException $e) {
            $threw = true;
        }
        $this->assertTrue($threw, 'malformed identifier must be rejected');
    }

    public function testWriteHelpersRejectUnknownTables(): void
    {
        $threw = false;
        try {
            Database::insert('definitely_not_a_real_table', ['x' => 1]);
        } catch (\RuntimeException $e) {
            $this->assertTrue(str_contains($e->getMessage(), 'Unknown table'));
            $threw = true;
        }
        $this->assertTrue($threw, 'writes to non-existent tables must be rejected');
    }

    /**
     * Module 02: Database::transaction() rethrows and rolls back on failure,
     * commits and returns on success.
     */
    public function testTransactionHelperRollsBackOnThrow(): void
    {
        $acr = 'T' . substr(bin2hex(random_bytes(3)), 0, 6);
        Database::delete('parties', 'acronym = :a', ['a' => $acr]);
        try {
            Database::transaction(function () use ($acr) {
                Database::insert('parties', ['name' => 'Rollback Helper', 'acronym' => $acr]);
                throw new \RuntimeException('trigger rollback');
            });
            $this->assertTrue(false, 'transaction() must rethrow callback exceptions');
        } catch (\RuntimeException $e) {
            // expected
        }
        $this->assertNull(Database::fetch('SELECT id FROM parties WHERE acronym = :a', ['a' => $acr]),
            'row inserted inside a thrown transaction must be rolled back');
    }

    public function testTransactionHelperCommitsOnSuccess(): void
    {
        $acr = 'T' . substr(bin2hex(random_bytes(3)), 0, 6);
        Database::delete('parties', 'acronym = :a', ['a' => $acr]);
        $returned = Database::transaction(function () use ($acr) {
            Database::insert('parties', ['name' => 'Commit Helper', 'acronym' => $acr]);
            return 'payload-ok';
        });
        $this->assertSame('payload-ok', $returned, 'transaction() must return the callback value');
        $this->assertNotNull(Database::fetch('SELECT id FROM parties WHERE acronym = :a', ['a' => $acr]));
        Database::delete('parties', 'acronym = :a', ['a' => $acr]);
    }
}
