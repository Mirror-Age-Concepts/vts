<?php

declare(strict_types=1);

namespace VtsTest;

/**
 * Marker failure exception for the zero-dependency fallback runner.
 * PHPUnit mode never uses it (PHPUnit's assertion exceptions win).
 */
final class AssertionFailure extends \Exception
{
}
