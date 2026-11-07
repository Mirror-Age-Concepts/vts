<?php

declare(strict_types=1);

namespace VtsTest;

use Vts\Core\Auth;
use Vts\Core\Database;
use Vts\Core\RateLimit;

/**
 * Authentication primitives against the real hashing scheme (bcrypt + pepper)
 * and the real users schema.
 */
final class AuthTest extends TestCase
{
    private string $email = 'tester@example.test';
    private string $password = 'Testing@9780!';

    public function testHashPasswordProducesBcryptWithPepper(): void
    {
        $hash = Auth::hashPassword($this->password);
        $this->assertTrue(str_starts_with($hash, '$2y$'), 'bcrypt prefix expected');
        $this->assertTrue(password_verify($this->password . (string) config('security.password_pepper'), $hash));
        // Pepper sensitivity: verifying against a different pepper input must fail
        $this->assertFalse(password_verify($this->password . 'WRONG-PEPPER', $hash));
    }

    public function testVerifyPasswordAcceptsAndRejects(): void
    {
        $hash = Auth::hashPassword($this->password);
        $this->assertTrue(Auth::verifyPassword($this->password, $hash));
        $this->assertFalse(Auth::verifyPassword($this->password . 'x', $hash));
    }

    public function testUpgradeableHashCostIsAtLeastTwelve(): void
    {
        $hash = Auth::hashPassword($this->password);
        $info = password_get_info($hash);
        $this->assertGreaterThan(11, (int) $info['options']['cost'], 'cost must be >= 12');
    }

    public function testAttemptRejectsUnknownUser(): void
    {
        $result = Auth::attempt('nobody-here@example.test', 'whatever-password');
        $this->assertFalse($result['success']);
        $this->assertArrayNotHasKey('needs_2fa', $result);
    }

    public function testAttemptRejectsWrongPasswordAndAuditsIt(): void
    {
        $id = $this->createTestUser();
        $result = Auth::attempt($this->email, $this->password . '-wrong');
        $this->assertFalse($result['success']);
        $row = Database::fetchColumn(
            "SELECT COUNT(*) FROM audit_logs WHERE action = 'login_failed' AND entity_id = :id",
            ['id' => $id]
        );
        $this->assertGreaterThan(0, (int) $row, 'failed logins must be audited');
    }

    public function testAttemptSucceedsWithCorrectPassword(): void
    {
        $this->createTestUser();
        $result = Auth::attempt($this->email, $this->password);
        $this->assertTrue($result['success']);
        $this->assertNotNull($result['user']);
        $this->assertSame(strtolower($this->email), (string) $result['user']['email']);
    }

    public function testAttemptTreatsEmailCaseAndWhitespaceUniformly(): void
    {
        $this->createTestUser();
        $result = Auth::attempt(' ' . strtoupper($this->email), $this->password);
        $this->assertTrue($result['success'], 'login must trim and lowercase the email');
    }

    public function testLoginThrottleLocksAfterRepeatedFailuresAndReleasesOnReset(): void
    {
        $this->createTestUser();
        $throttle = $this->loginThrottleKey();
        RateLimit::reset($throttle);

        try {
            $max = (int) config('security.rate_limit.login.max');
            for ($i = 0; $i < $max; $i++) {
                $result = Auth::attempt($this->email, 'wrong-' . $i);
                $this->assertFalse($result['success']);
                $this->assertArrayNotHasKey('locked', $result, 'attempt ' . ($i + 1) . ' is still within budget');
            }

            $locked = Auth::attempt($this->email, 'wrong-final');
            $this->assertFalse($locked['success']);
            $this->assertTrue($locked['locked'] ?? false, 'attempt ' . ($max + 1) . ' must be locked');
            $this->assertGreaterThan(0, (int) $locked['retry_after']);

            RateLimit::reset($throttle);
            $this->assertTrue(Auth::attempt($this->email, $this->password)['success'], 'reset must restore access');
        } finally {
            RateLimit::reset($throttle);
        }
    }

    public function testSuccessfulLoginsDoNotSpendThrottleBudget(): void
    {
        $this->createTestUser();
        $throttle = $this->loginThrottleKey();
        RateLimit::reset($throttle);

        try {
            $max = (int) config('security.rate_limit.login.max');
            for ($i = 0; $i <= $max; $i++) {
                $this->assertTrue(Auth::attempt($this->email, $this->password)['success'], 'login ' . ($i + 1) . ' must succeed');
            }
            $this->assertNull(
                Database::fetch('SELECT bucket FROM rate_limits WHERE bucket = :k', ['k' => $throttle]),
                'successful logins must not accumulate failure budget'
            );
        } finally {
            RateLimit::reset($throttle);
        }
    }

    /** Mirrors Auth's private throttle key (login:<ip with dots replaced>). */
    private function loginThrottleKey(): string
    {
        return 'login:' . str_replace('.', '_', $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    /** helper: create an active non-privileged user (fresh row per test) */
    private function createTestUser(): int
    {
        Database::delete('user_roles', 'user_id IN (SELECT id FROM users WHERE email = :e)', ['e' => $this->email]);
        Database::delete('users', 'email = :e', ['e' => $this->email]);
        $id = Database::insert('users', [
            'first_name' => 'Test',
            'last_name' => 'User',
            'email' => strtolower($this->email),
            'phone' => null,
            'password_hash' => Auth::hashPassword($this->password),
            'status' => 1,
            'two_factor_enabled' => 0,
            'created_at' => now_sql(),
            'updated_at' => now_sql(),
        ]);
        return (int) $id;
    }
}
