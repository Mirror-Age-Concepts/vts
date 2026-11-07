<?php

declare(strict_types=1);

/**
 * VTS test framework — dual-mode TestCase.
 *
 * When PHPUnit is available (composer), classes extending VtsTest\TestCase run
 * under PHPUnit as normal. When it is not (offline environments), the fallback
 * base provides the same assertion surface and tests/run.php executes them
 * directly. No production code depends on this package.
 */

namespace VtsTest;

if (class_exists(\PHPUnit\Framework\TestCase::class)) {
    /** PHPUnit mode — inherits the full assertion API verbatim. */
    abstract class TestCase extends \PHPUnit\Framework\TestCase
    {
    }

    return;
}