<?php

declare(strict_types=1);

/**
 * VTS — INEC Constituencies importer (CLI).
 *
 * Reads database/inec/inec_polling_units.csv and extracts the two
 * constituency columns: "senatorial" (senatorial districts) and
 * "house_of_rep" (federal constituencies). Idempotent by (state_id, name).
 *
 * Usage:  php database/inec/import_constituencies.php
 */

require dirname(__DIR__, 2) . '/app/bootstrap.php';

use Vts\Core\Database;

$csvPath = __DIR__ . '/inec_polling_units.csv';
if (!is_file($csvPath)) {
    fwrite(STDERR, "CSV not found: {$csvPath}\n");
    exit(1);
}

function normConst(string $v): string
{
    $v = strtolower($v);
    $v = preg_replace('/[\s_\/\-]+/', '', $v) ?? $v;
    return trim($v);
}

function titleCaseConst(string $v): string
{
    $v = trim(preg_replace('/\s+/', ' ', $v) ?? $v);
    $v = preg_replace_callback('/(^|[\s\/-])(\p{L})/u', fn($m) => $m[1] . mb_strtoupper($m[2]), $v) ?? $v;
    return $v;
}

// CSV state name -> DB state name (aliases), matching the wards/PUs importer.
$stateAliases = ['fct' => 'FCT Abuja'];

$states = [];
foreach (Database::fetchAll('SELECT id, name FROM states') as $s) {
    $states[normConst($s['name'])] = (int) $s['id'];
}
foreach ($stateAliases as $csv => $db) {
    $states[normConst($csv)] = $states[normConst($db)] ?? null;
}

$handle = fopen($csvPath, 'r');
if ($handle === false) {
    fwrite(STDERR, "Cannot open CSV.\n");
    exit(1);
}
$header = fgetcsv($handle);
$colIdx = [];
foreach ($header as $i => $name) {
    $colIdx[trim($name)] = $i;
}
$c = fn(string $key) => $colIdx[$key] ?? null;

// Look up existing constituencies to stay idempotent.
$existing = [];
foreach (Database::fetchAll('SELECT state_id, name, type FROM constituencies') as $x) {
    $existing[$x['state_id'] . ':' . normConst($x['name']) . ':' . $x['type']] = true;
}

$found = [
    'senatorial' => [],
    'house_of_rep' => [],
];
$unknownStates = [];
$totalRows = 0;

while (($row = fgetcsv($handle)) !== false) {
    if (count($row) < 14) {
        continue;
    }
    $totalRows++;
    $stateName = trim($row[$c('state')] ?? '');
    $stateId = $states[normConst($stateName)] ?? null;
    if (!$stateId) {
        $unknownStates[normConst($stateName)] = true;
        continue;
    }

    foreach (['senatorial' => 12, 'house_of_rep' => 13] as $type => $col) {
        $raw = trim($row[$col] ?? '');
        if ($raw === '') {
            continue;
        }
        // Skip junk rows like "jama'are (lga: 11) - bauchi" / "bauchi (lga: 02) - bauchi"
        if (stripos($raw, ' (lga:') !== false || str_contains($raw, '(lga:')) {
            continue;
        }
        $name = titleCaseConst($raw);
        $key = $stateId . ':' . normConst($name) . ':' . $type;
        if (!isset($existing[$key])) {
            $found[$type][$key] = [$stateId, $name];
        }
    }
}
fclose($handle);

$inserted = 0;
foreach ($found as $type => $rows) {
    foreach ($rows as [$stateId, $name]) {
        $id = Database::insert('constituencies', [
            'state_id' => $stateId,
            'name' => $name,
            'type' => $type,
        ]);
        $inserted++;
    }
}

fwrite(STDOUT, "CSV rows scanned: {$totalRows}\n");
fwrite(STDOUT, "New constituencies inserted: {$inserted}\n");
fwrite(STDOUT, "  senatorial: " . count($found['senatorial']) . "\n");
fwrite(STDOUT, " presidency: " . count($found['presidential']) . "\n");
fwrite(STDOUT, " governor: " . count($found['governorship']) . "\n");
fwrite(STDOUT, "  house_of_rep: " . count($found['house_of_rep']) . "\n");
if ($unknownStates) {
    fwrite(STDERR, "Unknown states (skipped): " . implode(', ', array_keys($unknownStates)) . "\n");
}
fwrite(STDOUT, "Done.\n");
