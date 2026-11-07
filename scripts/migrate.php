<?php

declare(strict_types=1);

/**
 * VTS migration runner (Module 03).
 *
 * Usage:
 *   php scripts\migrate.php                       apply pending migrations (live DB)
 *   php scripts\migrate.php --database=vts_blog   apply to a specific schema (validation)
 *   php scripts\migrate.php --list                show the migration ledger
 *
 * Mechanics:
 *  - Migration files: database/migrations/*.sql, lexical order, in-file
 *    multi-statement safely executed through the mysql CLI (DDL cannot roll
 *    back, files are kept small + focused so failures are re-runnable).
 *  - Applied migrations are recorded in the schema-independent `migrations`
 *    ledger table (name, batch, applied_at). The ledger lives in the target
 *    database itself, so each DB tracks its own state.
 *  - Idempotence: already-recorded names are skipped. A file edited after
 *    being applied is NEVER re-run (content hash mismatch is reported).
 *
 * This is additive: database/*.sql legacy scripts remain the documented
 * baseline (see docs/modernization/database-reconciliation.md), while
 * forward-only evolution from here on uses this runner.
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');

if (PHP_SAPI !== 'cli') {
    exit('CLI only.');
}

require dirname(__DIR__) . '/app/bootstrap.php';

use Vts\Core\Database;

$args = ['--list' => false, '--dry-run' => false];
$target = null;
foreach (array_slice($_SERVER['argv'] ?? [], 1) as $arg) {
    if (str_starts_with($arg, '--database=')) {
        $target = substr($arg, strlen('--database='));
    } elseif (str_starts_with($arg, '--')) {
        $args[$arg] = true;
        if (!array_key_exists($arg, $args)) {
            exit("Unknown option: $arg\n");
        }
    }
}

if ($target !== null) {
    // Override the schema AFTER bootstrap so the CLI connects to the requested one.
    putenv('DB_DATABASE=' . $target);
    $_ENV['DB_DATABASE'] = $target;
    // Drop any cached connection so config( 'db.database') re-resolves.
    $ref = new ReflectionClass(Database::class);
    $prop = $ref->getProperty('pdo');
    $prop->setAccessible(true);
    $prop->setValue(null, null);
    $GLOBALS['vts_config']['db']['database'] = $target;
}

// Resolve mysql.exe (schema execution uses the CLI for multi-statement files).
$mysql = 'C:/xampp/mysql/bin/mysql.exe';
if (!is_file($mysql)) {
    exit("mysql.exe not found at $mysql\n");
}

// ---------------------------------------------------------------------------
// Ledger
// ---------------------------------------------------------------------------
$tableList = array_map(fn($f) => reset($f), Database::fetchAll('SHOW TABLES'));
if (!in_array('migrations', $tableList, true)) {
    Database::run(<<<'SQL'
        CREATE TABLE IF NOT EXISTS `migrations` (
            `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `name`       VARCHAR(190) NOT NULL UNIQUE,
            `content_hash` CHAR(32)   NOT NULL,
            `batch`      INT UNSIGNED NOT NULL,
            `applied_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        SQL);
    echo "created ledger table: migrations\n";
}

$applied = [];
foreach (Database::fetchAll('SELECT name, content_hash, batch, applied_at FROM migrations ORDER BY name') as $row) {
    $applied[$row['name']] = $row;
}

$migDir = dirname(__DIR__) . '/database/migrations';
$files = glob($migDir . '/*.sql');
sort($files);

if ($args['--list']) {
    printf("%-52s %-9s %s\n", 'MIGRATION', 'STATE', 'APPLIED');
    foreach ($files as $file) {
        $name = basename($file, '.sql');
        $row = $applied[$name] ?? null;
        $state = $row ? 'applied' : 'pending';
        if ($row && $row['content_hash'] !== md5_file($file)) {
            $state = 'DRIFTED';
        }
        printf("%-52s %-9s %s\n", $name, $state, $row['applied_at'] ?? '-');
    }
    exit(0);
}

$pending = array_values(array_filter($files, fn($f) => !isset($applied[basename($f, '.sql')])));
if ($pending === []) {
    echo "Nothing to migrate.\n";
    exit(0);
}

$nextBatch = Database::fetchColumn('SELECT COALESCE(MAX(batch), 0) + 1 FROM migrations');
echo 'Migrating schema [' . config('db.database') . "] — " . count($pending) . " pending in batch $nextBatch\n";

foreach ($pending as $file) {
    $name = basename($file, '.sql');
    $hash = md5_file($file);
    // mysql.exe accepts exactly one positional db name; the SQL file is piped
    // via stdin so DELIMITER directives and multi-statement bodies work.
    $slaveParts = [addcslashes($mysql, '\\')];
    if (config('db.host'))      { $slaveParts[] = '-h ' . escapeshellarg(config('db.host')); }
    if (config('db.port'))      { $slaveParts[] = '-P ' . escapeshellarg((string) config('db.port')); }
    if (config('db.username'))  { $slaveParts[] = '-u ' . escapeshellarg(config('db.username')); }
    if (config('db.password') !== '') { $slaveParts[] = '-p' . escapeshellarg(config('db.password')); }
    $slaveParts[] = escapeshellarg(config('db.database'));
    $cmd = implode(' ', $slaveParts);

    echo "  [batch $nextBatch] $name ... ";
    flush();

    $spec = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    $proc = proc_open($cmd, $spec, $pipes);
    if (!is_resource($proc)) {
        echo "FAILED (proc_open)\n";
        exit(1);
    }
    fwrite($pipes[0], (string) file_get_contents($file));
    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]) ?: '';
    $stderr = stream_get_contents($pipes[2]) ?: '';
    fclose($pipes[1]);
    fclose($pipes[2]);
    $code = proc_close($proc);

    if ($code !== 0) {
        echo "FAILED (exit $code)\n";
        echo trim($stdout . "\n" . $stderr) . "\n";
        exit(1);
    }
    Database::insert('migrations', [
        'name' => $name,
        'content_hash' => $hash,
        'batch' => $nextBatch,
    ]);
    echo "applied\n";
}

echo "Done.\n";
exit(0);
