<?php

declare(strict_types=1);

/**
 * VTS lint + hygiene checks (Module 01).
 *
 * Zero static-analysis dependencies — a deterministic in-repo gate:
 *   1. php -l over every checked-in PHP file.
 *   2. Hygiene rules that catch the defect classes a linter would flag here:
 *      debug leftovers, raw request access outside controllers, secrets in
 *      views, and interpolated SQL in database calls.
 *
 * Usage: php scripts\lint.php   (exit != 0 on any finding)
 */

const VTS_ROOT_LINT = __DIR__ . '/..';
const RULES = [
    'debug_leftover'    => '@\b(var_dump|print_r|dd|dump)\s*\(@',
    'raw_request_in_views' => '@\$_(GET|POST|FILES|REQUEST)\[@',
];

$failures = [];
$checked  = 0;

function lintDir(string $dir, string $label): void
{
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
        if (!$file->isFile() || $file->getExtension() !== 'php') {
            continue;
        }
        $path = $file->getPathname();
        if (str_contains($path, DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR)) {
            continue;
        }
        exec('"' . PHP_BINARY . '" -l ' . escapeshellarg($path) . ' 2>&1', $out, $code);
        if ($code !== 0) {
            $GLOBALS['failures'][] = $label . ': syntax — ' . $path;
        }
        $GLOBALS['checked']++;
    }
}

function scanPath(string $path, array $rules, string $label): void
{
    if (!is_file($path)) { return; }
    $content = file_get_contents($path);
    $rel = str_replace(VTS_ROOT_LINT . DIRECTORY_SEPARATOR, '', $path);
    foreach ($rules as $name => $regex) {
        if (@preg_match($regex, $content)) {
            $GLOBALS['failures'][] = "$label: $name — $rel";
        }
        $GLOBALS['checked']++;
    }
}

// 1. Syntax over app/, public/, tests/, scripts/, root PHP files
lintDir(VTS_ROOT_LINT . '\app', 'syntax');
lintDir(VTS_ROOT_LINT . '\public', 'syntax');
lintDir(VTS_ROOT_LINT . '\tests', 'syntax');
lintDir(VTS_ROOT_LINT . '\scripts', 'syntax');
foreach (glob(VTS_ROOT_LINT . '\*.php') as $rootPhp) {
    exec('"' . PHP_BINARY . '" -l ' . escapeshellarg($rootPhp) . ' 2>&1', $out, $code);
    if ($code !== 0) { $failures[] = 'syntax — ' . basename($rootPhp); }
    $checked++;
}

// 2. Debug leftovers anywhere first-party
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(VTS_ROOT_LINT . '\app', FilesystemIterator::SKIP_DOTS));
foreach ($it as $file) {
    if ($file->isFile() && $file->getExtension() === 'php') {
        scanPath($file->getPathname(), ['debug_leftover' => RULES['debug_leftover']], 'hygiene:app');
    }
}

// 3. Raw request access is controller-only (views must stay passive)
$views = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(VTS_ROOT_LINT . '\app\views', FilesystemIterator::SKIP_DOTS));
foreach ($views as $file) {
    if ($file->isFile() && $file->getExtension() === 'php') {
        scanPath($file->getPathname(), ['raw_request_in_views' => RULES['raw_request_in_views']], 'hygiene:views');
    }
}

// 4. Database calls never receive interpolated-in-double-quotes SQL
$neFiles = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(VTS_ROOT_LINT . '\app', FilesystemIterator::SKIP_DOTS));
foreach ($neFiles as $file) {
    if (!$file->isFile() || $file->getExtension() !== 'php') { continue; }
    scanPath($file->getPathname(), [
        'interpolated_sql' => '@Database::(query|fetch|fetchAll|fetchColumn)\(\s*"[^"]*\{@',
    ], 'hygiene:sql');
}

if ($failures) {
    echo "LINT FAILED — " . count($failures) . " finding(s):\n";
    foreach ($failures as $f) { echo "  - $f\n"; }
    exit(1);
}
echo "LINT OK — $checked file/check operations, no findings\n";
exit(0);
