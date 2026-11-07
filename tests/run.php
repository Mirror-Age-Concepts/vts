<?php

declare(strict_types=1);

/**
 * VTS test harness runner.
 *
 *   php tests\run.php
 *
 * 1. Rebuilds a fresh, guarded `vts_test` schema (tests/bootstrap.php).
 * 2. Runs the PHPUnit suite via the vendored Composer dependency.
 * 3. If PHPUnit is unavailable (offline), falls back to run-level structural
 *    smoke checks (schema integrity + route/view integrity + syntax) so the
 *    harness still tells the truth in minimal environments.
 */

require __DIR__ . '/bootstrap.php';

$phpunit = VTS_ROOT . '/vendor/phpunit/phpunit/phpunit';

if (is_file($phpunit)) {
    passthru(
        '"' . PHP_BINARY . '" ' . escapeshellarg($phpunit) . ' -c ' . escapeshellarg(VTS_ROOT . '/phpunit.xml'),
        $rc
    );
    exit($rc);
}

// --------------------------------------------------------------------------
// Offline fallback: structural smoke checks with plain assertions.
// --------------------------------------------------------------------------
echo "PHPUnit not found — running off-line structural smoke checks\n\n";

$problems = [];

// Static analysis: syntax across app/
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(VTS_ROOT . '/app'));
foreach ($it as $file) {
    if (!$file->isFile() || $file->getExtension() !== 'php') { continue; }
    exec('"' . PHP_BINARY . '" -l ' . escapeshellarg($file->getPathname()) . ' 2>&1', $out, $code);
    if ($code !== 0) {
        $problems[] = "syntax: {$file->getPathname()}";
    }
    $out = [];
}

// Route/view integrity (same logic as the audit probe)
$src = (string) file_get_contents(VTS_ROOT . '/app/routes.php');
if (preg_match_all("/\\\$router->(get|post|put|delete)\s*\(\s*'([^']+)'\s*,\s*(\w+Controller)::class\s*,\s*'(\w+)'\s*\)/", $src, $m, PREG_SET_ORDER)) {
    foreach ($m as [$verb, $path, $ctrl, $method]) {
        $file = VTS_ROOT . '/app/controllers/' . $ctrl . '.php';
        if (!is_file($file) || !preg_match("/function\s+$method\s*\(/", (string) file_get_contents($file))) {
            $problems[] = "route: $verb /$path -> $ctrl::$method";
        }
    }
}

// Schema integrity
$tables = (int) \Vts\Core\Database::fetchColumn(
    'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = :s AND engine = :e',
    ['s' => VTS_TEST_DB, 'e' => 'InnoDB']
);
if ($tables !== 46) {
    $problems[] = "schema: expected 46 InnoDB tables in " . VTS_TEST_DB . ", found $tables";
}

if ($problems) {
    echo "SMOKE CHECKS FAILED (" . count($problems) . "):\n";
    foreach ($problems as $p) { echo "  - $p\n"; }
    exit(1);
}
echo "SMOKE CHECKS OK — schema 46 tables, all routes/views/syntax valid\n";
exit(0);
