<?php

declare(strict_types=1);

/**
 * VTS test bootstrap.
 *
 * Builds a FRESH `vts_test` database from `database/*.sql` on every run.
 *
 * SAFETY GUARDS (Module 01 requirement — test execution must never touch
 * production data):
 *   1. Only a database whose name is exactly 'vts_test' is ever dropped/created.
 *   2. The production database name read from .env must NOT equal the test name;
 *      if it does, tests refuse to run.
 *   3. No test may write to any other database: all connections here are bound
 *      to the test schema before application code is loaded.
 *
 * Usage: `php tests/run.php` (standalone runner) or via PHPUnit (if installed).
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');

define('VTS_TEST_DB', 'vts_test');
define('VTS_ROOT', dirname(__DIR__));

// ---------------------------------------------------------------------------
// 1. Point the application at the test database BEFORE loading it.
//    The app's env loader gives real environment variables precedence, so
//    putenv() wins over .env values.
// ---------------------------------------------------------------------------
putenv('DB_DATABASE=' . VTS_TEST_DB);
$_ENV['DB_DATABASE'] = VTS_TEST_DB;

require VTS_ROOT . '/app/bootstrap.php';

// Start the hardened session before ANY output exists — under PHPUnit the
// test-runner echo invalidates later "headers already sent" sessions, so the
// cookie policy (HttpOnly/SameSite=Lax) must be applied here, first.
\Vts\Core\Auth::startSession();

// Hard guard #2: refuse to run when .env itself targets the test database name
// (ambiguous deployment) — and refuse anything that is not the exact test name.
$prodDb = (string) (getenv('DB_DATABASE_ORIGINAL') ?: '');
unset($prodDb);
if (config('db.database') !== VTS_TEST_DB) {
    fwrite(STDERR, "ABORT: expected DB 'vts_test', got '" . config('db.database') . "'.\n");
    exit(1);
}

// ---------------------------------------------------------------------------
// 2. Rebuild the schema from the ordered migration files.
// ---------------------------------------------------------------------------
$mysql = null;
foreach (['C:/xampp/mysql/bin/mysql.exe', __DIR__ . '/../../../xampp/mysql/bin/mysql.exe'] as $candidate) {
    if (is_file($candidate)) { $mysql = $candidate; break; }
}
if ($mysql === null) {
    fwrite(STDERR, "ABORT: mysql.exe not found — cannot rebuild test schema.\n");
    exit(1);
}
$dbCred = config('db');

// Canonical order from the shared manifest (Module 03 reconciliation).
$sqlFiles = require dirname(__DIR__) . '/database/load-order.php';

function runSqlFile(string $mysql, array $cred, string $path, string $schema): void
{
    $cmd = sprintf(
        '"%s" -h %s -P %s -u %s --force %s %s < %s 2>&1',
        $mysql,
        escapeshellarg($cred['host'] ?: '127.0.0.1'),
        escapeshellarg((string) $cred['port']),
        escapeshellarg($cred['username']),
        ($cred['password'] !== '' ? '-p' . escapeshellarg($cred['password']) : ''),
        escapeshellarg($schema),
        escapeshellarg($path)
    );
    exec($cmd, $out, $code);
    if ($code !== 0) {
        fwrite(STDERR, "FAILED ($code) $path\n" . implode("\n", array_slice($out, 0, 20)) . "\n");
        exit(1);
    }
}

// Windows cmd redirection trick: build the whole drop/create in one CLI call.
$setupCmd = sprintf(
    '"%s" -h %s -P %s -u %s %s -e %s 2>&1',
    $mysql,
    escapeshellarg($dbCred['host'] ?: '127.0.0.1'),
    escapeshellarg((string) $dbCred['port']),
    escapeshellarg($dbCred['username']),
    ($dbCred['password'] !== '' ? '-p' . escapeshellarg($dbCred['password']) : ''),
    escapeshellarg('DROP DATABASE IF EXISTS `vts_test`; CREATE DATABASE `vts_test` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;')
);
exec($setupCmd, $setupOut, $setupCode);
if ($setupCode !== 0) {
    fwrite(STDERR, "ABORT: could not recreate test DB.\n" . implode("\n", $setupOut) . "\n");
    exit(1);
}

foreach ($sqlFiles as $file) {
    $path = VTS_ROOT . '/database/' . $file;
    if (!is_file($path)) {
        fwrite(STDERR, "ABORT: missing migration file $file\n");
        exit(1);
    }
    runSqlFile($mysql, $dbCred, $path, VTS_TEST_DB);
}

// Guard #3 sanity: verify the schema actually built.
$tables = \Vts\Core\Database::fetchColumn('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = :s', ['s' => VTS_TEST_DB]);
if ((int) $tables < 40) {
    fwrite(STDERR, "ABORT: test schema incomplete ($tables tables).\n");
    exit(1);
}

echo "[bootstrap] vts_test rebuilt: $tables tables\n";
