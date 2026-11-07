<?php

declare(strict_types=1);

namespace VtsTest;

use Vts\Core\Database;

/**
 * Helpers, config and environment-loader behavior.
 */
final class HelpersTest extends TestCase
{
    public function testNormalizePhoneConvertsLocalPrefixToE164(): void
    {
        $this->assertSame('+2348031234567', normalize_phone('08031234567'));
    }

    public function testNormalizePhoneKeepsAlreadyInternational(): void
    {
        $this->assertSame('+2348031234567', normalize_phone('+2348031234567'));
    }

    public function testNormalizePhoneStripsFormattingCharacters(): void
    {
        $this->assertSame('+2348031234567', normalize_phone('0803 123-4567'));
    }

    public function testNormalizePhoneReturnsNullForEmptyAndNull(): void
    {
        $this->assertNull(normalize_phone(null));
        $this->assertNull(normalize_phone('   '));
    }

    public function testNormalizePhoneLeavesUnmatchableInputIntact(): void
    {
        $this->assertSame('12345', normalize_phone('12 34-5'));
    }

    public function testOutputHelperEscapesHtml(): void
    {
        $this->assertSame('&lt;b&gt;&amp;&quot;x&quot;', e('<b>&"x"'));
    }

    public function testGenerateTokenIsHexOfRequestedBytesAndUnique(): void
    {
        $a = generate_token(16);
        $b = generate_token(16);
        $this->assertSame(32, strlen($a));
        $this->assertTrue(ctype_xdigit($a), 'token must be purely hexadecimal');
        $this->assertNotSame($a, $b, 'two tokens must never collide');
    }

    public function testConfigDotAccessDrillsAndHonorsDefaults(): void
    {
        $this->assertSame('_token', config('security.csrf_token_name'));
        $this->assertNull(config('security.no.such.key', null));
        $this->assertSame(7, config('security.no.such.key', 7), 'default must be returned for missing keys');
    }

    public function testUrlAndAssetComposeFromAppUrl(): void
    {
        $base = rtrim(config('app.url'), '/');
        $this->assertSame($base . '/login', url('login'));
        $this->assertSame($base . '/assets/css/app.css', asset('css/app.css'));
    }

    public function testEnvLoaderGivesRealEnvironmentPrecedence(): void
    {
        // tests/bootstrap.php forces DB_DATABASE=vts_test through putenv BEFORE
        // the loader runs — the .env value must have precedence loss.
        $this->assertSame('vts_test', config('db.database'));
    }

    public function testDatabaseConnectionIsActiveAgainstTestSchema(): void
    {
        $this->assertSame(VTS_TEST_DB, Database::connection()->query('SELECT DATABASE()')->fetchColumn());
    }
}
