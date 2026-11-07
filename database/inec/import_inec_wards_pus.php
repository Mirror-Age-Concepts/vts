<?php

declare(strict_types=1);

/**
 * VTS — INEC Wards & Polling Units importer (CLI).
 *
 * Reads database/inec/inec_polling_units.csv (IREV/INEC dataset:
 * 176,845 polling units with state/lga/ward). Idempotent: existing
 * wards and polling units are skipped by their unique keys.
 *
 * Usage:  php database/inec/import_inec_wards_pus.php
 */

require dirname(__DIR__, 2) . '/app/bootstrap.php';

use Vts\Core\Database;

$csvPath = __DIR__ . '/inec_polling_units.csv';
if (!is_file($csvPath)) {
    fwrite(STDERR, "CSV not found: {$csvPath}\n");
    exit(1);
}

// ---------------------------------------------------------------------------
// Build lookup maps
// ---------------------------------------------------------------------------

// CSV state name -> DB state name (aliases)
$stateAliases = [
    'fct' => 'FCT Abuja',
];

// CSV (state, lga) -> DB lga name (spelling variants)
$lgaAliases = [
    'adamawa' => ['fufore' => 'Fufure', 'gire 1' => 'Grie', 'guyuk' => 'Gayuk', 'lamurde' => 'Larmurde'],
    'anambra' => ['ihala' => 'Ihiala'],
    'bauchi' => ['dambam' => 'Damban'],
    'benue' => ['otukpo' => 'Oturkpo'],
    'borno' => ['maiduguri m. c.' => 'Maiduguri'],
    'cross river' => ['calabar municipality' => 'Calabar Municipal', 'yakurr' => 'Yakuur'],
    'edo' => ['uhunmwode' => 'Uhunmwonde'],
    'fct' => ['municipal' => 'Municipal Area Council'],
    'gombe' => ['yalmaltu/ deba' => 'Yamaltu/Deba'],
    'imo' => ['ezinihitte mbaise' => 'Ezinihitte', 'onuimo' => 'Unuimo'],
    'jigawa' => ['birniwa' => 'Biriniwa', 'kirika samma' => 'Kiri Kasama'],
    'kano' => ['danbata' => 'Dambatta', 'dawaki kudu' => 'Dawakin Kudu', 'dawaki tofa' => 'Dawakin Tofa', 'garun malam' => 'Garun Mallam'],
    'katsina' => ['malufashi' => 'Malumfashi'],
    'kebbi' => ['aliero' => 'Aleiro', 'arewa' => 'Arewa Dandi'],
    'kogi' => ['kogi . k. k.' => 'Kogi', 'mopa moro' => 'Mopa Muro', 'ogori mangogo' => 'Ogori/Magongo'],
    'kwara' => ['patigi' => 'Pategi'],
    'lagos' => ['ifako-ijaye' => 'Ifako-Ijaiye', 'somolu' => 'Shomolu'],
    'nasarawa' => ['nasarawa eggon' => 'Nasarawa Egon'],
    'niger' => ['edatti' => 'Edati'],
    'ogun' => ['sagamu' => 'Shagamu'],
    'osun' => ['ayedaade' => 'Aiyedaade', 'ayedire' => 'Aiyedire'],
    'oyo' => ['ogbomoso north' => 'Ogbomosho North', 'ogbomoso south' => 'Ogbomosho South', 'oorelope' => 'Orelope'],
    'plateau' => ['barikin ladi' => 'Barkin Ladi'],
    'rivers' => ['emohua' => 'Emuoha', 'opobo/nekoro' => 'Opobo/Nkoro'],
    'sokoto' => ['s/birni' => 'Sabon Birni', 'wamakko' => 'Wamako'],
    'taraba' => ['kurmi' => 'Kumi'],
    'yobe' => ['karasawa' => 'Karasuwa'],
    'zamfara' => ['birnin magaji' => 'Birnin Magaji/Kiyaw'],
];

// state name (normalized) -> id
$states = [];
foreach (Database::fetchAll('SELECT id, name FROM states') as $s) {
    $states[normalize($s['name'])] = (int) $s['id'];
}
foreach ($stateAliases as $csv => $db) {
    $states[normalize($csv)] = $states[normalize($db)] ?? null;
}

// (state_id, normalized lga name) -> lga id
$lgas = [];
foreach (Database::fetchAll('SELECT id, state_id, name FROM lgas') as $l) {
    $lgas[$l['state_id'] . ':' . normalize($l['name'])] = (int) $l['id'];
}

// (lga_id, normalized ward name) -> ward id
$wards = [];
foreach (Database::fetchAll('SELECT id, lga_id, name FROM wards') as $w) {
    $wards[$w['lga_id'] . ':' . normalize($w['name'])] = (int) $w['id'];
}

// Existing polling-unit codes
$existingCodes = [];
foreach (Database::fetchAll('SELECT code FROM polling_units') as $p) {
    $existingCodes[$p['code']] = true;
}

function normalize(string $v): string
{
    $v = strtolower($v);
    $v = preg_replace('/[\s_\/\-]+/', '', $v) ?? $v;
    return trim($v);
}

function titleCase(string $v): string
{
    $v = trim(preg_replace('/\s+/', ' ', $v) ?? $v);
    return preg_replace_callback('/(^|[\s\/-])(\p{L})/u', fn($m) => $m[1] . mb_strtoupper($m[2]), $v) ?? $v;
}

// ---------------------------------------------------------------------------
// Stream the CSV once, collecting wards then polling units
// ---------------------------------------------------------------------------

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

$wardSets = [];   // "stateId:lgaId:normWard" -> [name, code]
$puRows = [];     // array of [wardKey, name, code]
$skipped = ['state' => 0, 'lga' => 0, 'ward' => 0];
$badRows = 0;

while (($row = fgetcsv($handle)) !== false) {
    if (count($row) < 9) {
        $badRows++;
        continue;
    }
    $stateName = trim($row[$c('state')] ?? '');
    $lgaName = trim($row[$c('lg')] ?? '');
    $wardName = trim($row[$c('ward')] ?? '');
    $wardCode = trim($row[$c('ward_code')] ?? '');
    $puCode = trim($row[$c('code')] ?? '');
    $puName = trim($row[$c('location')] ?? '');
    if ($puName === '') {
        $puName = $puCode;
    }

    $stateId = $states[normalize($stateName)] ?? null;
    if (!$stateId) {
        $skipped['state']++;
        continue;
    }

    $lgaAlias = $lgaAliases[$stateName][$lgaName] ?? null;
    $lgaId = $lgas[$stateId . ':' . normalize($lgaName)] ?? null;
    if (!$lgaId && $lgaAlias) {
        $lgaId = $lgas[$stateId . ':' . normalize($lgaAlias)] ?? null;
    }
    if (!$lgaId) {
        $skipped['lga']++;
        continue;
    }

    $wardKey = $lgaId . ':' . normalize($wardName);
    if (!isset($wardSets[$wardKey])) {
        $wardSets[$wardKey] = [titleCase($wardName), $wardCode !== '' ? $wardCode : null];
    }
    if (!isset($existingCodes[$puCode])) {
        $puRows[] = [$wardKey, titleCase($puName), $puCode];
    }
}
fclose($handle);

fwrite(STDOUT, "Parsed. unique wards=" . count($wardSets)
    . " new PUs=" . count($puRows)
    . " skipped(state/lga)=" . $skipped['state'] . "/" . $skipped['lga']
    . " badRows={$badRows}\n");

// ---------------------------------------------------------------------------
// Insert wards (idempotent by (lga_id, name))
// ---------------------------------------------------------------------------

$insertedWards = 0;
foreach ($wardSets as $key => [$name, $code]) {
    [$lgaId, $norm] = explode(':', $key, 2);
    if (isset($wards[$key])) {
        continue;
    }
    $wardId = Database::insert('wards', ['lga_id' => (int) $lgaId, 'name' => $name, 'code' => $code]);
    $wards[$key] = $wardId;
    $insertedWards++;
}
fwrite(STDOUT, "Wards inserted: {$insertedWards}\n");

// ---------------------------------------------------------------------------
// Bulk-insert polling units in chunks (prepared statement)
// ---------------------------------------------------------------------------

$pdo = Database::connection();
$insertedPus = 0;
$duplicatePus = 0;
$chunkSize = 1000;
$total = count($puRows);

$sql = 'INSERT INTO polling_units (ward_id, name, code) VALUES (:ward_id, :name, :code)';
$stmt = $pdo->prepare($sql);
$pdo->beginTransaction();
try {
    foreach ($puRows as $i => [$wardKey, $name, $code]) {
        $wardId = $wards[$wardKey] ?? null;
        if (!$wardId) {
            continue;
        }
        $stmt->execute([':ward_id' => $wardId, ':name' => $name, ':code' => $code]);
        $insertedPus++;
        if (($i + 1) % $chunkSize === 0) {
            $pdo->commit();
            $pdo->beginTransaction();
            fwrite(STDOUT, "  PU progress: " . ($i + 1) . "/{$total}\n");
        }
    }
    $pdo->commit();
} catch (\Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $e;
}

fwrite(STDOUT, "Polling units inserted: {$insertedPus}\n");
fwrite(STDOUT, "Done.\n");
