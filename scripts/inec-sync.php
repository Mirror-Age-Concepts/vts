<?php

declare(strict_types=1);

/**
 * VTS-INEC.4.2 source monitor (CLI).
 *
 * Usage:
 *   php scripts/inec-sync.php --check-sources
 *   php scripts/inec-sync.php --check-sources --registry-id=1
 *
 * - Checks enabled official INEC registry sources.
 * - Records sync runs/history.
 * - Does NOT verify/approve/publish voter statistics.
 * - Does NOT import voter data automatically.
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "CLI only.\n");
    exit(1);
}

require dirname(__DIR__) . '/app/bootstrap.php';

use Vts\Core\Database;
use Vts\Services\InecSourceMonitorService;

$args = $argv ?? [];
$check = in_array('--check-sources', $args, true);
$registryId = null;
foreach ($args as $a) {
    if (str_starts_with($a, '--registry-id=')) $registryId = (int)substr($a, strlen('--registry-id='));
}
if (!$check) {
    fwrite(STDERR, "Usage: php scripts/inec-sync.php --check-sources [--registry-id=ID]\n");
    exit(2);
}

$lockPath = dirname(__DIR__) . '/storage/inec-sync.lock';
@mkdir(dirname($lockPath), 0770, true);
$lock = fopen($lockPath, 'c+');
if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
    fwrite(STDERR, "Another INEC sync run is already in progress.\n");
    exit(3);
}
ftruncate($lock, 0);
fwrite($lock, (string)getmypid() . ' ' . date('c') . "\n");

try {
    $sql = 'SELECT * FROM inec_source_registry WHERE is_enabled = 1';
    $params = [];
    if ($registryId) { $sql .= ' AND id = :id'; $params['id'] = $registryId; }
    $sql .= ' ORDER BY id ASC';
    $sources = Database::fetchAll($sql, $params) ?: [];
    if (empty($sources)) {
        echo "No enabled INEC registry sources found.\n";
        exit(0);
    }
    $ok = 0; $failed = 0; $noChange = 0;
    foreach ($sources as $src) {
        $id = (int)$src['id'];
        echo "Checking [{$id}] {$src['name']} {$src['url']}\n";
        $result = InecSourceMonitorService::checkRegistrySource($id, null, 'scheduled');
        $status = (string)($result['status'] ?? 'failed');
        if ($status === 'success') $ok++;
        elseif ($status === 'no_change') $noChange++;
        else $failed++;
        echo "  -> {$status} http=" . ($result['http_status'] ?? '-') . " changed=" . (($result['changed'] ?? false) ? 'yes' : 'no') . "\n";
        if (!empty($result['error'])) echo "     error: {$result['error']}\n";
        if (!empty($result['candidates'])) {
            $cands = array_filter($result['candidates'], fn($c) => !empty($c['is_download']) || !empty($c['is_2027']));
            if ($cands) echo "     candidates: " . count($cands) . " (review in admin UI)\n";
        }
    }
    echo "Summary: success={$ok} no_change={$noChange} failed={$failed} total=" . count($sources) . "\n";
    echo "NOTE: No statistics were imported, verified, approved, or published.\n";
    exit($failed > 0 ? 4 : 0);
} finally {
    flock($lock, LOCK_UN);
    fclose($lock);
}
