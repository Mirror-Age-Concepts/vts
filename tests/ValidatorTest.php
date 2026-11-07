<?php

declare(strict_types=1);

namespace VtsTest;

use Vts\Core\Validator;

final class ValidatorTest extends TestCase
{
    public function testRequiredRejectsEmptyAndWhitespace(): void
    {
        $errors = Validator::validate(['a' => '  '], ['a' => 'required']);
        $this->assertCount(1, $errors, 'whitespace-only must not satisfy required');
        $errors = Validator::validate(['a' => 'x'], ['a' => 'required']);
        $this->assertCount(0, $errors);
    }

    public function testEmailRule(): void
    {
        $this->assertCount(0, Validator::validate(['e' => 'a.b@example.com'], ['e' => 'email']));
        $this->assertCount(1, Validator::validate(['e' => 'not-an-email'], ['e' => 'email']));
    }

    public function testMinAndMaxRules(): void
    {
        $this->assertCount(1, Validator::validate(['p' => 'short'], ['p' => 'min:10']));
        $this->assertCount(0, Validator::validate(['p' => '0123456789'], ['p' => 'min:10']));
        $this->assertCount(1, Validator::validate(['t' => 'way too long string'], ['t' => 'max:5']));
    }

    public function testNumericRule(): void
    {
        $this->assertCount(0, Validator::validate(['n' => '42'], ['n' => 'numeric']));
        $this->assertCount(1, Validator::validate(['n' => 'abc'], ['n' => 'numeric']));
    }

    public function testFirstFailingRuleWinsPerField(): void
    {
        $errors = Validator::validate(['a' => ''], ['a' => 'required|min:3|email']);
        $this->assertCount(1, $errors, 'one error per field maximum');
    }

    public function testUnvalidatedFieldsDoNotAppearInErrors(): void
    {
        $errors = Validator::validate(['a' => '', 'b' => ''], ['a' => 'required']);
        $this->assertFalse(array_key_exists('b', $errors));
    }
}
