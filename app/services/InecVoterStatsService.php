<?php

declare(strict_types=1);

namespace Vts\Services;

use Vts\Core\Audit;
use Vts\Core\Database;

/**
 * INEC registered-voter statistics (aggregate only).
 *
 * Rules:
 * - No fabricated figures; missing values remain NULL/pending.
 * - Aggregations use VERIFIED, CURRENT records only.
 * - Polling-unit stats are the official source of truth; ward/LGA/state rollups
 *   are sums of verified current PU records (or verified current records at that level).
 * - History is preserved by superseding previous current rows (no silent overwrite).
 */
final class InecVoterStatsService
{
    public const LEVELS = ['national', 'state', 'lga', 'ward', 'polling_unit'];
    public const STATUSES = ['pending', 'verified', 'rejected'];
    public const MAPPING_STATUSES = ['mapped', 'ambiguous', 'unmatched', 'split', 'merged', 'renamed'];
    public const COVERAGE_LABEL = 'VTS record coverage vs official INEC registered voters (record coverage only; not turnout, support, or participation)';

    private static function normKey(string $value): string
    {
        $v = mb_strtolower(trim($value));
        $v = preg_replace('/[^a-z0-9]+/u', '', $v);
        return (string)$v;
    }

    public static function normalizeLevel(string $level): string
    {
        $level = strtolower(trim($level));
        $aliases = ['pu' => 'polling_unit', 'polling-unit' => 'polling_unit', 'pollingunit' => 'polling_unit', 'local_government' => 'lga'];
        return $aliases[$level] ?? $level;
    }

    /** Stable key used by the UNIQUE current-record constraint. */
    public static function geoKey(array $geo): string
    {
        return implode('|', [
            (int) ($geo['election_year'] ?? 0),
            self::normalizeLevel((string) ($geo['geo_level'] ?? '')),
            (int) ($geo['state_id'] ?? 0),
            (int) ($geo['lga_id'] ?? 0),
            (int) ($geo['ward_id'] ?? 0),
            (int) ($geo['polling_unit_id'] ?? 0),
        ]);
    }

    public static function isMissing($value): bool
    {
        return $value === null || $value === '';
    }

    /** @return array{ok:bool,value:?int,error:?string} */
    public static function parseRegisteredVoters($value): array
    {
        if (self::isMissing($value)) {
            return ['ok' => true, 'value' => null, 'error' => null];
        }
        if (is_int($value)) {
            return $value >= 0 ? ['ok' => true, 'value' => $value, 'error' => null] : ['ok' => false, 'value' => null, 'error' => 'registered_voters must be >= 0'];
        }
        $raw = trim((string)$value);
        if ($raw === '') {
            return ['ok' => true, 'value' => null, 'error' => null];
        }
        $normalized = str_replace([',', ' '], '', $raw);
        if (!preg_match('/^\d+$/', $normalized)) {
            return ['ok' => false, 'value' => null, 'error' => 'registered_voters must be a whole number or blank'];
        }
        return ['ok' => true, 'value' => (int)$normalized, 'error' => null];
    }

    public static function resolveGeo(array $row, string $level): array
    {
        $level = self::normalizeLevel($level);
        $result = ['level' => $level, 'state_id' => null, 'lga_id' => null, 'ward_id' => null, 'polling_unit_id' => null, 'matched_by' => null, 'error' => null];

        // A national aggregate needs no geographical identifier. Lower levels
        // must never be inferred from it.
        if ($level === 'national') {
            $result['matched_by'] = 'national';
            return $result;
        }

        $puCode = trim((string)($row['polling_unit_code'] ?? $row['pu_code'] ?? $row['code']
            ?? $row['source_identifier'] ?? $row['official_id'] ?? $row['official_code'] ?? $row['inec_code'] ?? ''));
        $puId = (int)($row['polling_unit_id'] ?? 0);
        $wardId = (int)($row['ward_id'] ?? 0);
        $lgaId = (int)($row['lga_id'] ?? 0);
        $stateId = (int)($row['state_id'] ?? 0);
        $stateName = trim((string)($row['state'] ?? $row['state_name'] ?? ''));
        $lgaName = trim((string)($row['lga'] ?? $row['local_government'] ?? $row['lga_name'] ?? ''));
        $wardName = trim((string)($row['ward'] ?? $row['ward_name'] ?? ''));
        $puName = trim((string)($row['polling_unit'] ?? $row['polling_unit_name'] ?? $row['pu_name'] ?? $row['name'] ?? ''));

        if ($level === 'polling_unit') {
            $pu = null;
            if ($puCode !== '') {
                $pu = Database::fetch('SELECT pu.id, pu.ward_id, w.lga_id, l.state_id, pu.code FROM polling_units pu JOIN wards w ON w.id = pu.ward_id JOIN lgas l ON l.id = w.lga_id WHERE pu.code = :c LIMIT 1', ['c' => $puCode]);
                $result['matched_by'] = $pu ? 'polling_unit_code' : null;
            } elseif ($puId > 0) {
                $pu = Database::fetch('SELECT pu.id, pu.ward_id, w.lga_id, l.state_id, pu.code FROM polling_units pu JOIN wards w ON w.id = pu.ward_id JOIN lgas l ON l.id = w.lga_id WHERE pu.id = :id LIMIT 1', ['id' => $puId]);
                $result['matched_by'] = $pu ? 'polling_unit_id' : null;
            }
            if (!$pu && $puCode !== '') {
                // Official INEC code may differ from the local PU code. Rename,
                // merge and split mappings are resolved through inec_geo_mappings.
                $mapping = self::mappingRow('polling_unit', $row, (int) ($row['election_year'] ?? 0));
                if ($mapping) {
                    $targets = self::mappingTargetIds($mapping);
                    if (count($targets) > 1) {
                        $result['error'] = "Ambiguous split mapping for official polling unit code $puCode.";
                        return $result;
                    }
                    if ($targets) {
                        $pu = Database::fetch('SELECT pu.id, pu.ward_id, w.lga_id, l.state_id, pu.code FROM polling_units pu JOIN wards w ON w.id = pu.ward_id JOIN lgas l ON l.id = w.lga_id WHERE pu.id = :id LIMIT 1', ['id' => $targets[0]]);
                        if ($pu) {
                            $result['matched_by'] = 'inec_mapping';
                            $result['mapping_status'] = $mapping['mapping_status'];
                        }
                    }
                }
            }
            if (!$pu) {
                $result['error'] = $puCode !== '' ? "Polling unit code not found: $puCode" : 'Missing polling_unit_code (official code required).';
                return $result;
            }
            // Optional hierarchy sanity checks when provided.
            if ($wardName !== '' || $lgaName !== '' || $stateName !== '') {
                $ctx = Database::fetch('SELECT w.name AS ward_name, l.name AS lga_name, s.name AS state_name FROM polling_units pu JOIN wards w ON w.id=pu.ward_id JOIN lgas l ON l.id=w.lga_id JOIN states s ON s.id=l.state_id WHERE pu.id=:id', ['id' => (int)$pu['id']]);
                if ($ctx) {
                    if ($stateName !== '' && !self::sameName($stateName, (string)$ctx['state_name'])) { $result['error'] = "State mismatch for PU code {$pu['code']}."; return $result; }
                    if ($lgaName !== '' && !self::sameName($lgaName, (string)$ctx['lga_name'])) { $result['error'] = "LGA mismatch for PU code {$pu['code']}."; return $result; }
                    if ($wardName !== '' && !self::sameName($wardName, (string)$ctx['ward_name'])) { $result['error'] = "Ward mismatch for PU code {$pu['code']}."; return $result; }
                }
            }
            $result['polling_unit_id'] = (int)$pu['id'];
            $result['ward_id'] = (int)$pu['ward_id'];
            $result['lga_id'] = (int)$pu['lga_id'];
            $result['state_id'] = (int)$pu['state_id'];
            return $result;
        }

        if ($level === 'ward') {
            $ward = null;
            if ($wardId > 0) {
                $ward = Database::fetch('SELECT w.id, w.lga_id, l.state_id FROM wards w JOIN lgas l ON l.id=w.lga_id WHERE w.id=:id', ['id' => $wardId]);
            } elseif ($lgaId > 0 && $wardName !== '') {
                $ward = Database::fetch('SELECT w.id, w.lga_id, l.state_id FROM wards w JOIN lgas l ON l.id=w.lga_id WHERE w.lga_id=:l AND LOWER(w.name)=LOWER(:n) LIMIT 1', ['l' => $lgaId, 'n' => $wardName]);
            } elseif ($stateName !== '' && $lgaName !== '' && $wardName !== '') {
                $ward = Database::fetch('SELECT w.id, w.lga_id, l.state_id FROM wards w JOIN lgas l ON l.id=w.lga_id JOIN states s ON s.id=l.state_id WHERE LOWER(s.name)=LOWER(:s) AND LOWER(l.name)=LOWER(:l) AND LOWER(w.name)=LOWER(:w) LIMIT 1', ['s' => $stateName, 'l' => $lgaName, 'w' => $wardName]);
            }
            if (!$ward) {
                $mapping = self::mappingRow('ward', $row, (int) ($row['election_year'] ?? 0));
                if ($mapping) {
                    $targets = self::mappingTargetIds($mapping);
                    if (count($targets) > 1) {
                        $result['error'] = 'Ambiguous split mapping for official ward code.';
                        return $result;
                    }
                    if ($targets) {
                        $ward = Database::fetch('SELECT w.id, w.lga_id, l.state_id FROM wards w JOIN lgas l ON l.id=w.lga_id WHERE w.id=:id LIMIT 1', ['id' => $targets[0]]);
                        if ($ward) {
                            $result['matched_by'] = 'inec_mapping';
                            $result['mapping_status'] = $mapping['mapping_status'];
                        }
                    }
                }
            }
            if (!$ward) { $result['error'] = 'Ward not found (provide ward_id or state/lga/ward names).'; return $result; }
            $result['ward_id'] = (int)$ward['id']; $result['lga_id'] = (int)$ward['lga_id']; $result['state_id'] = (int)$ward['state_id']; $result['matched_by'] = 'ward';
            return $result;
        }

        if ($level === 'lga') {
            $lga = null;
            if ($lgaId > 0) {
                $lga = Database::fetch('SELECT id, state_id FROM lgas WHERE id=:id', ['id' => $lgaId]);
            } elseif ($stateId > 0 && $lgaName !== '') {
                $lga = Database::fetch('SELECT id, state_id FROM lgas WHERE state_id=:s AND LOWER(name)=LOWER(:n) LIMIT 1', ['s' => $stateId, 'n' => $lgaName]);
            } elseif ($stateName !== '' && $lgaName !== '') {
                $lga = Database::fetch('SELECT l.id, l.state_id FROM lgas l JOIN states s ON s.id=l.state_id WHERE LOWER(s.name)=LOWER(:s) AND LOWER(l.name)=LOWER(:n) LIMIT 1', ['s' => $stateName, 'n' => $lgaName]);
            }
            if (!$lga) {
                $mapping = self::mappingRow('lga', $row, (int) ($row['election_year'] ?? 0));
                if ($mapping) {
                    $targets = self::mappingTargetIds($mapping);
                    if (count($targets) > 1) {
                        $result['error'] = 'Ambiguous split mapping for official LGA code.';
                        return $result;
                    }
                    if ($targets) {
                        $lga = Database::fetch('SELECT id, state_id FROM lgas WHERE id=:id LIMIT 1', ['id' => $targets[0]]);
                        if ($lga) {
                            $result['matched_by'] = 'inec_mapping';
                            $result['mapping_status'] = $mapping['mapping_status'];
                        }
                    }
                }
            }
            if (!$lga) { $result['error'] = 'LGA not found (provide lga_id or state/lga names).'; return $result; }
            $result['lga_id'] = (int)$lga['id']; $result['state_id'] = (int)$lga['state_id']; $result['matched_by'] = 'lga';
            return $result;
        }

        if ($level === 'state') {
            $state = null;
            if ($stateId > 0) { $state = Database::fetch('SELECT id FROM states WHERE id=:id', ['id' => $stateId]); }
            elseif ($stateName !== '') { $state = Database::fetch('SELECT id FROM states WHERE LOWER(name)=LOWER(:n) LIMIT 1', ['n' => $stateName]); }
            if (!$state) {
                $mapping = self::mappingRow('state', $row, (int) ($row['election_year'] ?? 0));
                if ($mapping) {
                    $targets = self::mappingTargetIds($mapping);
                    if (count($targets) > 1) {
                        $result['error'] = 'Ambiguous split mapping for official state code.';
                        return $result;
                    }
                    if ($targets) {
                        $state = Database::fetch('SELECT id FROM states WHERE id=:id LIMIT 1', ['id' => $targets[0]]);
                        if ($state) {
                            $result['matched_by'] = 'inec_mapping';
                            $result['mapping_status'] = $mapping['mapping_status'];
                        }
                    }
                }
            }
            if (!$state) { $result['error'] = 'State not found.'; return $result; }
            $result['state_id'] = (int)$state['id']; $result['matched_by'] = 'state';
            return $result;
        }

        $result['error'] = 'Unsupported geo level.';
        return $result;
    }

    private static function sameName(string $a, string $b): bool
    {
        $norm = static fn(string $v): string => strtolower(trim(preg_replace('/\s+/', ' ', $v) ?? $v));
        return $norm($a) === $norm($b);
    }

    /** Look up an official source code in the rename/split/merge mapping table. */
    private static function mappingRow(string $level, array $row, int $year): ?array
    {
        $codes = [];
        foreach (['polling_unit_code', 'pu_code', 'source_identifier', 'official_id', 'official_code', 'inec_code'] as $key) {
            $code = trim((string) ($row[$key] ?? ''));
            if ($code !== '') { $codes[$code] = $code; }
        }
        $codes = array_values($codes);
        if (!$codes) { return null; }

        $ph = [];
        $params = ['l' => $level, 'y' => $year];
        foreach ($codes as $i => $code) {
            $ph[] = ':c' . $i;
            $params['c' . $i] = $code;
        }
        $placeholders = implode(',', $ph);
        $statuses = "'mapped','renamed','merged','split'";
        return Database::fetch(
            "SELECT * FROM inec_geo_mappings
              WHERE geo_level = :l AND source_identifier IN ($placeholders)
                AND mapping_status IN ($statuses)
              ORDER BY (election_year = :y) DESC, election_year DESC, id DESC LIMIT 1",
            $params
        );
    }

    /** @return array<int,int> VTS target ids for a mapping (splits/merges included). */
    private static function mappingTargetIds(array $map): array
    {
        $level = self::normalizeLevel((string) ($map['geo_level'] ?? ''));
        $column = match ($level) {
            'state' => 'state_id',
            'lga' => 'lga_id',
            'ward' => 'ward_id',
            'polling_unit' => 'polling_unit_id',
            default => null,
        };
        if ($column === null) { return []; }
        $ids = !empty($map[$column]) ? [(int) $map[$column]] : [];
        if (!empty($map['mapped_ids_json'])) {
            $decoded = json_decode((string) $map['mapped_ids_json'], true);
            if (is_array($decoded)) {
                foreach ($decoded as $entry) {
                    if (is_array($entry)) {
                        if (!empty($entry[$column])) { $ids[] = (int) $entry[$column]; }
                    } elseif (is_numeric($entry)) {
                        $ids[] = (int) $entry;
                    }
                }
            }
        }
        return array_values(array_unique(array_filter($ids, static fn(int $id): bool => $id > 0)));
    }

    /** Persist an explicit rename/split/merge mapping from an import row. */
    public static function recordMapping(array $payload): ?int
    {
        $level = self::normalizeLevel((string) ($payload['geo_level'] ?? ''));
        $code = trim((string) ($payload['source_identifier'] ?? ''));
        if (!in_array($level, self::LEVELS, true) || $code === '') { return null; }
        $status = (string) ($payload['mapping_status'] ?? 'mapped');
        if (!in_array($status, self::MAPPING_STATUSES, true)) { $status = 'mapped'; }

        $exists = Database::fetch(
            'SELECT id FROM inec_geo_mappings WHERE geo_level = :l AND source_identifier = :c AND election_year <=> :y LIMIT 1',
            ['l' => $level, 'c' => $code, 'y' => !empty($payload['election_year']) ? (int) $payload['election_year'] : null]
        );
        $data = [
            'geo_level' => $level,
            'source_identifier' => $code,
            'source_name' => trim((string) ($payload['source_name'] ?? '')) ?: null,
            'normalized_name' => trim((string) ($payload['normalized_name'] ?? '')) ?: null,
            'state_id' => !empty($payload['state_id']) ? (int) $payload['state_id'] : null,
            'lga_id' => !empty($payload['lga_id']) ? (int) $payload['lga_id'] : null,
            'ward_id' => !empty($payload['ward_id']) ? (int) $payload['ward_id'] : null,
            'polling_unit_id' => !empty($payload['polling_unit_id']) ? (int) $payload['polling_unit_id'] : null,
            'election_year' => !empty($payload['election_year']) ? (int) $payload['election_year'] : null,
            'mapping_status' => $status,
            'confidence_note' => trim((string) ($payload['confidence_note'] ?? '')) ?: null,
            'source_id' => !empty($payload['source_id']) ? (int) $payload['source_id'] : null,
            'created_by' => !empty($payload['created_by']) ? (int) $payload['created_by'] : null,
        ];
        if (!empty($payload['mapped_ids_json'])) {
            $data['mapped_ids_json'] = is_string($payload['mapped_ids_json'])
                ? $payload['mapped_ids_json']
                : json_encode($payload['mapped_ids_json']);
        }
        if ($exists) {
            Database::update('inec_geo_mappings', $data, 'id = :id', ['id' => (int) $exists['id']]);
            return (int) $exists['id'];
        }
        return (int) Database::insert('inec_geo_mappings', $data);
    }

    public static function findCurrent(int $year, string $level, array $geo): ?array
    {
        $where = ['election_year = :y', 'geo_level = :lvl', 'is_current = 1'];
        $params = ['y' => $year, 'lvl' => $level];
        foreach (['state_id','lga_id','ward_id','polling_unit_id'] as $k) {
            if (!empty($geo[$k])) { $where[] = "$k = :$k"; $params[$k] = (int)$geo[$k]; }
            else { $where[] = "$k IS NULL"; }
        }
        return Database::fetch('SELECT * FROM inec_voter_statistics WHERE ' . implode(' AND ', $where) . ' ORDER BY id DESC LIMIT 1', $params);
    }

    public static function supersedeCurrent(int $year, string $level, array $geo, int $newId): void
    {
        $current = self::findCurrent($year, $level, $geo);
        if (!$current || (int)$current['id'] === $newId) {
            return;
        }
        Database::update('inec_voter_statistics', [
            'is_current' => 0,
            'current_key' => null,
            'superseded_by_id' => $newId,
            'superseded_at' => date('Y-m-d H:i:s'),
        ], 'id = :id', ['id' => (int)$current['id']]);
    }

    public static function recordStat(array $payload): int
    {
        $payload['geo_level'] = self::normalizeLevel((string) ($payload['geo_level'] ?? ''));
        $payload['geo_key'] = self::geoKey($payload);
        $previous = !empty($payload['is_current'])
            ? self::findCurrent((int)$payload['election_year'], $payload['geo_level'], $payload)
            : null;
        // Insert with a NULL current_key first, then release the previous
        // current row. This keeps the UNIQUE(current_key) constraint valid
        // even when the new row supersedes an existing one.
        $payload['current_key'] = null;
        $id = Database::insert('inec_voter_statistics', $payload);
        if (!empty($payload['is_current'])) {
            if ($previous) {
                Database::update('inec_voter_statistics', [
                    'is_current' => 0,
                    'current_key' => null,
                    'superseded_by_id' => $id,
                    'superseded_at' => date('Y-m-d H:i:s'),
                ], 'id = :id', ['id' => (int)$previous['id']]);
            }
            Database::update('inec_voter_statistics', ['current_key' => $payload['geo_key']], 'id = :id', ['id' => $id]);
        }
        // Compatibility mirror only: the legacy PU column must never expose an
        // unverified or superseded figure as if it were official.
        if ($payload['geo_level'] === 'polling_unit' && !empty($payload['polling_unit_id']) && !empty($payload['is_current'])) {
            self::syncPollingUnitMirror((int)$payload['polling_unit_id'], (int)$payload['election_year']);
        }
        return $id;
    }

    /** Refresh the legacy PU mirror from the current verified row (or NULL). */
    private static function syncPollingUnitMirror(int $pollingUnitId, int $year): void
    {
        $value = Database::fetchColumn(
            "SELECT registered_voters FROM inec_voter_statistics
              WHERE polling_unit_id = :p AND geo_level = 'polling_unit' AND election_year = :y
                AND is_current = 1 AND verification_status = 'verified'
              ORDER BY id DESC LIMIT 1",
            ['p' => $pollingUnitId, 'y' => $year]
        );
        Database::update('polling_units', ['registered_voters' => $value], 'id = :id', ['id' => $pollingUnitId]);
    }

    /** Resync the mirror for every polling unit touched by a source. */
    public static function syncPollingUnitMirrorForSource(int $sourceId): int
    {
        $rows = Database::fetchAll(
            "SELECT DISTINCT polling_unit_id, election_year FROM inec_voter_statistics
              WHERE source_id = :s AND geo_level = 'polling_unit' AND polling_unit_id IS NOT NULL",
            ['s' => $sourceId]
        );
        foreach ($rows ?: [] as $row) {
            self::syncPollingUnitMirror((int)$row['polling_unit_id'], (int)$row['election_year']);
        }
        return count($rows ?: []);
    }

    /**
     * Aggregate VERIFIED current polling-unit stats for a geography scope.
     * A verified row with a NULL value is missing data, never an official zero.
     */
    public static function puRollupForScope(string $scope, int $id, int $year): array
    {
        $scope = self::normalizeLevel($scope);
        $join = 'FROM polling_units pu JOIN wards w ON w.id=pu.ward_id JOIN lgas l ON l.id=w.lga_id JOIN states s ON s.id=l.state_id';
        $where = 'WHERE 1=1';
        $params = ['y' => $year];
        if ($scope === 'polling_unit') { $where .= ' AND pu.id = :id'; $params['id'] = $id; }
        elseif ($scope === 'ward') { $where .= ' AND w.id = :id'; $params['id'] = $id; }
        elseif ($scope === 'lga') { $where .= ' AND l.id = :id'; $params['id'] = $id; }
        elseif ($scope === 'state') { $where .= ' AND s.id = :id'; $params['id'] = $id; }
        elseif ($scope === 'national') { /* no-op */ }
        else { throw new \InvalidArgumentException('Invalid scope'); }

        $countParams = $params;
        unset($countParams['y']);
        if ($scope === 'national') { unset($countParams['id']); }
        $statParams = $params;
        if ($scope === 'national') { unset($statParams['id']); }

        $totalPu = (int)(Database::fetchColumn("SELECT COUNT(*) $join $where", $countParams) ?? 0);
        $stats = Database::fetch(
            "SELECT COUNT(ivs.id) AS records_total,
                    SUM(CASE WHEN ivs.verification_status='verified' AND ivs.is_current=1 THEN 1 ELSE 0 END) AS verified_records,
                    SUM(CASE WHEN ivs.verification_status='verified' AND ivs.is_current=1 AND ivs.registered_voters IS NOT NULL THEN 1 ELSE 0 END) AS verified_with_value,
                    SUM(CASE WHEN ivs.verification_status='pending' AND ivs.is_current=1 THEN 1 ELSE 0 END) AS pending_records,
                    SUM(CASE WHEN ivs.verification_status='verified' AND ivs.is_current=1 AND ivs.registered_voters IS NOT NULL THEN ivs.registered_voters ELSE 0 END) AS verified_registered_voters,
                    SUM(CASE WHEN ivs.is_current=1 AND ivs.registered_voters IS NULL THEN 1 ELSE 0 END) AS missing_records,
                    MAX(ivs.updated_at) AS last_updated_at
               FROM polling_units pu
               JOIN wards w ON w.id=pu.ward_id
               JOIN lgas l ON l.id=w.lga_id
               JOIN states s ON s.id=l.state_id
               LEFT JOIN inec_voter_statistics ivs
                 ON ivs.polling_unit_id = pu.id AND ivs.geo_level='polling_unit' AND ivs.election_year = :y AND ivs.is_current=1
             $where",
            $statParams
        ) ?: [];

        $verifiedRecords = (int)($stats['verified_records'] ?? 0);
        $verifiedWithValue = (int)($stats['verified_with_value'] ?? 0);
        $recordsTotal = (int)($stats['records_total'] ?? 0);
        return [
            'scope' => $scope,
            'id' => $id,
            'election_year' => $year,
            'basis' => 'polling_unit_rollup',
            'total_polling_units' => $totalPu,
            'verified_records' => $verifiedRecords,
            'verified_with_value' => $verifiedWithValue,
            'pending_records' => (int)($stats['pending_records'] ?? 0),
            'missing_records' => (int)($stats['missing_records'] ?? 0),
            'unreported_polling_units' => max(0, $totalPu - $recordsTotal),
            'registered_voters' => $verifiedWithValue > 0 ? (int)($stats['verified_registered_voters'] ?? 0) : null,
            'status' => $verifiedWithValue > 0 ? 'verified' : ($recordsTotal > 0 ? 'pending_verification' : 'no_data'),
            'last_updated_at' => $stats['last_updated_at'] ?? null,
            'notes' => $verifiedWithValue > 0 ? 'Sum of verified current polling-unit records only.' : 'No verified INEC registered-voter records for this selection.',
        ];
    }

    /**
     * Current record stored directly at state/LGA/ward/national level.
     * Default is verified-only (preserves existing behavior). Pass verification='any_current'
     * to include pending current records for display/analytics while keeping status labeled.
     */
    public static function levelRecordForScope(string $scope, int $id, int $year, string $verification = 'verified'): ?array
    {
        $scope = self::normalizeLevel($scope);
        if (!in_array($scope, ['national', 'state', 'lga', 'ward'], true)) { return null; }
        $sql = "SELECT id, geo_level, state_id, lga_id, ward_id, polling_unit_id,
                       registered_voters, registered_voters_male, registered_voters_female,
                       age_18_34, age_35_49, age_50_69, age_70_plus,
                       average_registered_voters_per_polling_unit, published_polling_units,
                       source_id, verification_status, updated_at
                  FROM inec_voter_statistics
                 WHERE geo_level = :lvl AND election_year = :y
                   AND is_current = 1";
        $params = ['lvl' => $scope, 'y' => $year];
        if ($verification === 'verified') {
            $sql .= " AND verification_status = 'verified'";
        } elseif ($verification === 'pending') {
            $sql .= " AND verification_status = 'pending'";
        } // any_current: no verification filter
        if ($scope === 'national') {
            $sql .= ' AND state_id IS NULL AND lga_id IS NULL AND ward_id IS NULL AND polling_unit_id IS NULL';
        } else {
            $sql .= ' AND ' . $scope . '_id = :id';
            $params['id'] = $id;
        }
        return Database::fetch($sql . ' ORDER BY id DESC LIMIT 1', $params);
    }

    /**
     * Official aggregate for a scope. Polling-unit rollups win; a verified
     * record at the requested level is used only when PU data is unavailable.
     * Missing values stay NULL (never coerced to zero).
     */
    public static function aggregateForScope(string $scope, int $id, int $year): array
    {
        $scope = self::normalizeLevel($scope);

        // A verified national-level publication is the official national
        // aggregate. Subnational figures are not derived from it.
        if ($scope === 'national') {
            $record = self::levelRecordForScope('national', 0, $year);
            if ($record && $record['registered_voters'] !== null) {
                $agg = self::puRollupForScope('national', 0, $year);
                $agg['registered_voters'] = (int)$record['registered_voters'];
                $agg['status'] = 'verified';
                $agg['basis'] = 'national_level_record';
                $agg['level_record'] = self::levelRecordEvidence($record);
                $agg['states_with_records'] = (int)(Database::fetchColumn(
                    "SELECT COUNT(*) FROM inec_voter_statistics
                      WHERE geo_level = 'state' AND election_year = :y AND is_current = 1
                        AND verification_status = 'verified' AND registered_voters IS NOT NULL",
                    ['y' => $year]
                ) ?? 0);
                $agg['states_expected'] = (int)(Database::fetchColumn('SELECT COUNT(*) FROM states') ?? 0);
                $agg['notes'] = 'Official national aggregate; subnational figures are separate and may be unavailable.';
                return $agg;
            }
            $record = self::levelRecordForScope('national', 0, $year, 'any_current');
            if ($record && $record['registered_voters'] !== null) {
                $agg = self::puRollupForScope('national', 0, $year);
                $agg['registered_voters'] = (int)$record['registered_voters'];
                $agg['status'] = ($record['verification_status'] ?? '') === 'verified' ? 'verified' : 'pending_verification';
                $agg['basis'] = 'national_level_record';
                $agg['verification_status'] = $record['verification_status'] ?? 'pending';
                $agg['level_record'] = self::levelRecordEvidence($record);
                $agg['states_with_records'] = (int)(Database::fetchColumn(
                    "SELECT COUNT(*) FROM inec_voter_statistics
                      WHERE geo_level = 'state' AND election_year = :y AND is_current = 1
                        AND registered_voters IS NOT NULL",
                    ['y' => $year]
                ) ?? 0);
                $agg['states_expected'] = (int)(Database::fetchColumn('SELECT COUNT(*) FROM states') ?? 0);
                $agg['notes'] = 'National aggregate from current record (pending verification where labeled). Subnational figures may be unavailable.';
                return $agg;
            }
        }

        $agg = self::puRollupForScope($scope, $id, $year);

        if ($agg['registered_voters'] !== null || $scope === 'polling_unit') {
            return $agg;
        }

        if ($scope === 'national') {
            $stateRows = Database::fetch(
                "SELECT SUM(registered_voters) AS total, COUNT(*) AS records,
                        SUM(CASE WHEN verification_status='verified' THEN 1 ELSE 0 END) AS verified_records
                   FROM inec_voter_statistics
                  WHERE geo_level = 'state' AND election_year = :y AND is_current = 1
                    AND registered_voters IS NOT NULL",
                ['y' => $year]
            ) ?: [];
            $records = (int)($stateRows['records'] ?? 0);
            if ($records > 0) {
                $expected = (int)(Database::fetchColumn('SELECT COUNT(*) FROM states') ?? 0);
                $verifiedRecords = (int)($stateRows['verified_records'] ?? 0);
                $agg['registered_voters'] = (int)($stateRows['total'] ?? 0);
                $agg['status'] = ($records >= $expected && $verifiedRecords >= $expected) ? 'verified' : 'pending_verification';
                $agg['basis'] = 'state_level_records';
                $agg['states_with_records'] = $records;
                $agg['states_expected'] = $expected;
                $agg['notes'] = ($agg['status'] === 'verified')
                    ? 'Sum of verified current state-level records; polling-unit data is incomplete or unavailable.'
                    : 'Sum of current state-level records (includes pending/unverified rows). Pending figures are not externally verified.';
            }
            return $agg;
        }

        $record = self::levelRecordForScope($scope, $id, $year);
        if ($record && $record['registered_voters'] !== null) {
            $agg['registered_voters'] = (int)$record['registered_voters'];
            $agg['status'] = 'verified';
            $agg['basis'] = $scope . '_level_record';
            $agg['level_record'] = self::levelRecordEvidence($record);
            $agg['notes'] = 'Official aggregate recorded at this level; lower-level polling-unit breakdown is unavailable or unverified.';
        } else {
            $record = self::levelRecordForScope($scope, $id, $year, 'any_current');
            if ($record && $record['registered_voters'] !== null) {
                $agg['registered_voters'] = (int)$record['registered_voters'];
                $agg['status'] = ($record['verification_status'] ?? '') === 'verified' ? 'verified' : 'pending_verification';
                $agg['basis'] = $scope . '_level_record';
                $agg['verification_status'] = $record['verification_status'] ?? 'pending';
                $agg['level_record'] = self::levelRecordEvidence($record);
                $agg['notes'] = 'Current record at this level (pending external verification where labeled). Lower-level breakdown may be unavailable.';
            }
        }
        return $agg;
    }

    /** Public evidence fields for a verified record (no personal data). */
    private static function levelRecordEvidence(array $record): array
    {
        return [
            'id' => (int)$record['id'],
            'source_id' => $record['source_id'] !== null ? (int)$record['source_id'] : null,
            'updated_at' => $record['updated_at'],
            'verification_status' => $record['verification_status'] ?? null,
            'registered_voters_male' => $record['registered_voters_male'] !== null ? (int)$record['registered_voters_male'] : null,
            'registered_voters_female' => $record['registered_voters_female'] !== null ? (int)$record['registered_voters_female'] : null,
            'age_18_34' => ($record['age_18_34'] ?? null) !== null ? (int)$record['age_18_34'] : null,
            'age_35_49' => ($record['age_35_49'] ?? null) !== null ? (int)$record['age_35_49'] : null,
            'age_50_69' => ($record['age_50_69'] ?? null) !== null ? (int)$record['age_50_69'] : null,
            'age_70_plus' => ($record['age_70_plus'] ?? null) !== null ? (int)$record['age_70_plus'] : null,
            'average_registered_voters_per_polling_unit' => $record['average_registered_voters_per_polling_unit'] !== null ? (float)$record['average_registered_voters_per_polling_unit'] : null,
            'published_polling_units' => $record['published_polling_units'] !== null ? (int)$record['published_polling_units'] : null,
        ];
    }

    /** Active VTS supporter records at a geography scope (all campaigns). */
    public static function supporterCountForScope(string $scope, int $id): int
    {
        $scope = self::normalizeLevel($scope);
        $params = $scope === 'national' ? [] : ['id' => $id];
        $sql = match ($scope) {
            'national' => 'SELECT COUNT(*) FROM supporters s WHERE s.deleted_at IS NULL',
            'state' => 'SELECT COUNT(*) FROM supporters s
                          LEFT JOIN lgas l ON l.id = s.lga_id
                          LEFT JOIN wards w ON w.id = s.ward_id
                          LEFT JOIN lgas wl ON wl.id = w.lga_id
                          LEFT JOIN polling_units pu ON pu.id = s.polling_unit_id
                          LEFT JOIN wards pw ON pw.id = pu.ward_id
                          LEFT JOIN lgas pl ON pl.id = pw.lga_id
                         WHERE s.deleted_at IS NULL
                           AND COALESCE(s.state_id, l.state_id, wl.state_id, pl.state_id) = :id',
            'lga' => 'SELECT COUNT(*) FROM supporters s
                        LEFT JOIN wards w ON w.id = s.ward_id
                        LEFT JOIN polling_units pu ON pu.id = s.polling_unit_id
                        LEFT JOIN wards pw ON pw.id = pu.ward_id
                       WHERE s.deleted_at IS NULL
                         AND COALESCE(s.lga_id, w.lga_id, pw.lga_id) = :id',
            'ward' => 'SELECT COUNT(*) FROM supporters s
                         LEFT JOIN polling_units pu ON pu.id = s.polling_unit_id
                        WHERE s.deleted_at IS NULL
                          AND COALESCE(s.ward_id, pu.ward_id) = :id',
            'polling_unit' => 'SELECT COUNT(*) FROM supporters s WHERE s.deleted_at IS NULL AND s.polling_unit_id = :id',
            default => null,
        };
        if ($sql === null) {
            throw new \InvalidArgumentException('Invalid scope');
        }
        return (int) (Database::fetchColumn($sql, $params) ?? 0);
    }

    /**
     * Coverage of VTS records against the official INEC aggregate.
     * This is record coverage only — explicitly NOT turnout, support or
     * participation, and it is never computed from an unverified denominator.
     */
    public static function coverageForScope(string $scope, int $id, int $year): array
    {
        $agg = self::aggregateForScope($scope, $id, $year);
        $count = self::supporterCountForScope($scope, $id);
        $voters = $agg['registered_voters'];
        $usable = $agg['status'] === 'verified' && is_numeric($voters) && (int) $voters > 0;
        return [
            'vts_record_count' => $count,
            'registered_voters' => $voters,
            'coverage_percent' => $usable ? round(($count / (int) $voters) * 100, 2) : null,
            'label' => self::COVERAGE_LABEL,
            'basis' => $usable ? 'verified_inec_registered_voters' : 'no_verified_denominator',
            'notes' => $usable
                ? 'VTS record count divided by verified INEC registered voters.'
                : 'Coverage percentage withheld until a verified INEC registered-voter denominator exists.',
        ];
    }

    /** Source/record summary for import reports and the implementation report. */
    public static function sourceSummary(): array
    {
        return Database::fetchAll(
            'SELECT s.id, s.source_name, s.source_url, s.source_ref, s.election_year,
                    s.verification_status, s.verified_at, s.version_label, s.publication_date,
                    COUNT(v.id) AS stat_rows,
                    SUM(CASE WHEN v.verification_status = \'verified\' AND v.is_current = 1 THEN 1 ELSE 0 END) AS verified_rows,
                    SUM(CASE WHEN v.is_current = 1 AND v.registered_voters IS NULL THEN 1 ELSE 0 END) AS missing_rows
               FROM inec_data_sources s
               LEFT JOIN inec_voter_statistics v ON v.source_id = s.id
              GROUP BY s.id
              ORDER BY s.election_year DESC, s.id DESC'
        ) ?: [];
    }

    public static function latestSourceForScope(string $scope, int $id, int $year): ?array
    {
        $scope = self::normalizeLevel($scope);
        if ($scope === 'national') {
            $national = Database::fetch(
                "SELECT src.id, src.source_name, src.source_url, src.source_ref, src.publication_date, src.verification_status, src.election_year
                   FROM inec_voter_statistics ivs
                   LEFT JOIN inec_data_sources src ON src.id = ivs.source_id
                  WHERE ivs.geo_level = 'national' AND ivs.election_year = :y AND ivs.is_current = 1
                  ORDER BY (ivs.verification_status='verified') DESC, ivs.updated_at DESC, ivs.id DESC LIMIT 1",
                ['y' => $year]
            );
            if ($national) { return $national; }
        }
        $params = ['y' => $year];
        $where = "ivs.geo_level='polling_unit' AND ivs.election_year=:y AND ivs.is_current=1";
        if ($scope === 'national') {
            // No geography filter: newest verified source across the country.
        } elseif ($scope === 'polling_unit') { $where .= ' AND pu.id=:id'; $params['id'] = $id; }
        elseif ($scope === 'ward') { $where .= ' AND w.id=:id'; $params['id'] = $id; }
        elseif ($scope === 'lga') { $where .= ' AND l.id=:id'; $params['id'] = $id; }
        elseif ($scope === 'state') { $where .= ' AND s.id=:id'; $params['id'] = $id; }
        else return null;
        $puSource = Database::fetch(
            "SELECT src.id, src.source_name, src.source_url, src.source_ref, src.publication_date, src.verification_status, src.election_year
               FROM inec_voter_statistics ivs
               JOIN polling_units pu ON pu.id = ivs.polling_unit_id
               JOIN wards w ON w.id = pu.ward_id
               JOIN lgas l ON l.id = w.lga_id
               JOIN states s ON s.id = l.state_id
               LEFT JOIN inec_data_sources src ON src.id = ivs.source_id
              WHERE $where
              ORDER BY (ivs.verification_status='verified') DESC, ivs.updated_at DESC, ivs.id DESC LIMIT 1",
            $params
        );
        if ($puSource) {
            return $puSource;
        }
        if (in_array($scope, ['state', 'lga', 'ward'], true)) {
            return Database::fetch(
                "SELECT src.id, src.source_name, src.source_url, src.source_ref, src.publication_date, src.verification_status, src.election_year
                   FROM inec_voter_statistics ivs
                   LEFT JOIN inec_data_sources src ON src.id = ivs.source_id
                  WHERE ivs.geo_level = :lvl AND ivs.$scope" . "_id = :id AND ivs.election_year = :y AND ivs.is_current = 1
                  ORDER BY (ivs.verification_status='verified') DESC, ivs.updated_at DESC, ivs.id DESC LIMIT 1",
                ['lvl' => $scope, 'id' => $id, 'y' => $year]
            );
        }
        return null;
    }

    public static function electionYears(): array
    {
        $rows = Database::fetchAll("SELECT DISTINCT election_year FROM inec_voter_statistics ORDER BY election_year DESC");
        return array_map(static fn($r) => (int)$r['election_year'], $rows ?: []);
    }

    /**
     * Verify that a source has enough provenance to be marked verified.
     * Verification is an explicit reviewer decision, never an import side effect.
     *
     * @return array{ok:bool,error:?string}
     */
    public static function canVerifySource(array $source): array
    {
        $url = trim((string)($source['source_url'] ?? ''));
        $ref = trim((string)($source['source_ref'] ?? ''));
        if ($url === '' && $ref === '') {
            return ['ok' => false, 'error' => 'An official source URL or reference number is required before verification.'];
        }
        if ($url !== '' && !preg_match('#^https?://#i', $url)) {
            return ['ok' => false, 'error' => 'Source URL must be an absolute http(s) URL.'];
        }
        return ['ok' => true, 'error' => null];
    }

    /**
     * Reconcile verified state-level totals against polling-unit rollups.
     * Source figures are never modified to force a match; differences are
     * reported so an authorized reviewer can resolve them.
     */
    public static function reconciliation(int $year, ?int $benchmark = null): array
    {
        $states = Database::fetchAll('SELECT id, name, code FROM states ORDER BY name') ?: [];

        $stateRecords = [];
        $stateGender = [];
        $stateRowCounts = [];
        foreach (Database::fetchAll(
            "SELECT state_id, registered_voters, registered_voters_male, registered_voters_female
               FROM inec_voter_statistics
              WHERE geo_level='state' AND election_year=:y AND is_current=1 AND verification_status='verified'",
            ['y' => $year]
        ) ?: [] as $row) {
            if ($row['state_id'] !== null) {
                $sid = (int)$row['state_id'];
                $stateRecords[$sid] = $row['registered_voters'] !== null ? (int)$row['registered_voters'] : null;
                $stateGender[$sid] = [
                    'male' => $row['registered_voters_male'] !== null ? (int)$row['registered_voters_male'] : null,
                    'female' => $row['registered_voters_female'] !== null ? (int)$row['registered_voters_female'] : null,
                ];
                $stateRowCounts[$sid] = ($stateRowCounts[$sid] ?? 0) + 1;
            }
        }

        $puRecords = [];
        foreach (Database::fetchAll(
            "SELECT l.state_id, SUM(ivs.registered_voters) AS total, COUNT(*) AS records
               FROM inec_voter_statistics ivs
               JOIN polling_units pu ON pu.id = ivs.polling_unit_id
               JOIN wards w ON w.id = pu.ward_id
               JOIN lgas l ON l.id = w.lga_id
              WHERE ivs.geo_level='polling_unit' AND ivs.election_year=:y AND ivs.is_current=1
                AND ivs.verification_status='verified' AND ivs.registered_voters IS NOT NULL
              GROUP BY l.state_id",
            ['y' => $year]
        ) ?: [] as $row) {
            $puRecords[(int)$row['state_id']] = ['total' => (int)$row['total'], 'records' => (int)$row['records']];
        }

        $nationalPu = self::puRollupForScope('national', 0, $year);
        $nationalRecord = self::levelRecordForScope('national', 0, $year);
        $nationalRecordValue = ($nationalRecord && $nationalRecord['registered_voters'] !== null)
            ? (int)$nationalRecord['registered_voters'] : null;
        $male = ($nationalRecord && $nationalRecord['registered_voters_male'] !== null) ? (int)$nationalRecord['registered_voters_male'] : null;
        $female = ($nationalRecord && $nationalRecord['registered_voters_female'] !== null) ? (int)$nationalRecord['registered_voters_female'] : null;
        $genderTotal = ($male !== null && $female !== null) ? $male + $female : null;
        $genderDifference = ($genderTotal !== null && $nationalRecordValue !== null) ? $nationalRecordValue - $genderTotal : null;
        $publishedPus = ($nationalRecord && $nationalRecord['published_polling_units'] !== null) ? (int)$nationalRecord['published_polling_units'] : null;
        $vtsPus = (int)(Database::fetchColumn('SELECT COUNT(*) FROM polling_units') ?? 0);

        $rows = [];
        $missing = [];
        $conflicts = [];
        $stateOnly = [];
        $puOnly = [];
        $stateGenderMismatches = [];
        $stateGenderMissing = [];
        $duplicateStateRecords = [];
        foreach ($stateRowCounts as $sid => $count) {
            if ($count > 1) {
                $duplicateStateRecords[] = (string)(Database::fetchColumn('SELECT name FROM states WHERE id=:id', ['id' => $sid]) ?: $sid);
            }
        }
        $fct = null;
        $matched = 0;
        $stateGenderMaleSum = 0;
        $stateGenderFemaleSum = 0;
        $stateGenderCount = 0;

        foreach ($states as $state) {
            $sid = (int)$state['id'];
            $published = array_key_exists($sid, $stateRecords) ? $stateRecords[$sid] : null;
            $rollup = $puRecords[$sid]['total'] ?? null;
            $difference = ($published !== null && $rollup !== null) ? $published - $rollup : null;
            $gender = $stateGender[$sid] ?? ['male' => null, 'female' => null];
            $stateGenderTotal = ($gender['male'] !== null && $gender['female'] !== null)
                ? $gender['male'] + $gender['female'] : null;
            $stateGenderDifference = ($published !== null && $stateGenderTotal !== null)
                ? $published - $stateGenderTotal : null;
            $stateGenderMatches = $stateGenderDifference === null ? null : $stateGenderDifference === 0;
            if ($stateGenderMatches === false) {
                $stateGenderMismatches[] = [
                    'state_id' => $sid,
                    'state' => $state['name'],
                    'total' => $published,
                    'male' => $gender['male'],
                    'female' => $gender['female'],
                    'gender_total' => $stateGenderTotal,
                    'difference' => $stateGenderDifference,
                ];
            }
            if ($published !== null && ($gender['male'] === null || $gender['female'] === null)) {
                $stateGenderMissing[] = $state['name'];
            }
            if ($gender['male'] !== null && $gender['female'] !== null) {
                $stateGenderMaleSum += $gender['male'];
                $stateGenderFemaleSum += $gender['female'];
                $stateGenderCount++;
            }

            if ($published !== null && $rollup !== null) {
                $status = $difference === 0 ? 'match' : 'mismatch';
            } elseif ($published !== null) {
                $status = 'state_only';
            } elseif ($rollup !== null) {
                $status = 'polling_unit_only';
            } else {
                $status = 'no_data';
            }

            if ($published === null) { $missing[] = $state['name']; }
            if ($status === 'mismatch') { $conflicts[] = ['state' => $state['name'], 'difference' => $difference]; }
            if ($status === 'state_only') { $stateOnly[] = $state['name']; }
            if ($status === 'polling_unit_only') { $puOnly[] = $state['name']; }
            if ($status === 'match') { $matched++; }

            $row = [
                'state_id' => $sid,
                'state' => $state['name'],
                'code' => $state['code'],
                'state_level_total' => $published,
                'state_level_male' => $gender['male'],
                'state_level_female' => $gender['female'],
                'state_level_gender_total' => $stateGenderTotal,
                'state_level_gender_difference' => $stateGenderDifference,
                'state_gender_matches' => $stateGenderMatches,
                'polling_unit_rollup' => $rollup,
                'polling_unit_records' => $puRecords[$sid]['records'] ?? 0,
                'difference' => $difference,
                'status' => $status,
            ];
            $rows[] = $row;

            $isFct = strtoupper((string)$state['code']) === 'FC'
                || stripos((string)$state['name'], 'FCT') !== false
                || stripos((string)$state['name'], 'Abuja') !== false;
            if ($isFct) { $fct = $row; }
        }

        $stateTotal = 0;
        $stateCount = 0;
        foreach ($stateRecords as $value) {
            if ($value !== null) { $stateTotal += $value; $stateCount++; }
        }
        $stateTotal = $stateCount > 0 ? $stateTotal : null;

        $nationalPuValue = $nationalPu['registered_voters'];
        $baseline = $nationalRecordValue ?? $nationalPuValue ?? $stateTotal;
        $benchmarkDifferenceNational = ($benchmark !== null && $nationalRecordValue !== null) ? $benchmark - $nationalRecordValue : null;
        $benchmarkDifferencePu = ($benchmark !== null && $nationalPuValue !== null) ? $benchmark - $nationalPuValue : null;
        $benchmarkDifferenceStates = ($benchmark !== null && $stateTotal !== null) ? $benchmark - $stateTotal : null;
        $benchmarkMatches = ($benchmark === null || $baseline === null) ? null : $benchmark === $baseline;
        $stateTotalDifference = ($nationalRecordValue !== null && $stateTotal !== null) ? $nationalRecordValue - $stateTotal : null;
        $stateTotalMatchesNational = $stateTotalDifference === null ? null : $stateTotalDifference === 0;
        $stateGenderMaleTotal = $stateGenderCount > 0 ? $stateGenderMaleSum : null;
        $stateGenderFemaleTotal = $stateGenderCount > 0 ? $stateGenderFemaleSum : null;
        $stateGenderComplete = $stateCount > 0 && $stateGenderCount === $stateCount;
        $stateGenderTotalsMatchNational = ($stateGenderComplete && $genderTotal !== null && $male !== null && $female !== null)
            ? ($stateGenderMaleSum === $male && $stateGenderFemaleSum === $female)
            : null;

        $duplicateCurrent = (int)(Database::fetchColumn(
            "SELECT COUNT(*) FROM (
                SELECT current_key FROM inec_voter_statistics
                 WHERE election_year = :y AND is_current = 1 AND current_key IS NOT NULL
                 GROUP BY current_key HAVING COUNT(*) > 1
             ) d",
            ['y' => $year]
        ) ?? 0);

        $genderMismatch = $genderDifference !== null && $genderDifference !== 0;
        $statesExpected = count($states);
        $hasData = $stateCount > 0 || $nationalPuValue !== null || $nationalRecordValue !== null;
        if (!$hasData) {
            $status = 'not_available';
        } elseif ($conflicts !== []
            || $benchmarkMatches === false
            || $genderMismatch
            || $stateTotalMatchesNational === false
            || $stateGenderMismatches !== []
            || $stateGenderTotalsMatchNational === false
            || $duplicateStateRecords !== []) {
            $status = 'mismatch';
        } elseif ($stateCount === $statesExpected
            && ($nationalRecordValue !== null || $nationalPuValue !== null)
            && $stateTotalMatchesNational !== false
            && $duplicateCurrent === 0) {
            $status = 'reconciled';
        } else {
            $status = 'partial';
        }

        return [
            'election_year' => $year,
            'generated_at' => date('c'),
            'status' => $status,
            'benchmark' => $benchmark,
            'benchmark_note' => $benchmark === null
                ? 'No national benchmark supplied. A benchmark is only official after an INEC publication is registered and verified.'
                : 'Caller-supplied benchmark; verify it against an official INEC publication before treating it as official.',
            'national_total' => $nationalRecordValue,
            'national_polling_unit_rollup' => $nationalPuValue,
            'national_state_record_total' => $stateTotal,
            'sum_of_states_and_fct' => $stateTotal,
            'difference_from_national' => $stateTotalDifference,
            'national_state_records' => $stateCount,
            'national_state_total_difference' => $stateTotalDifference,
            'national_state_total_matches' => $stateTotalMatchesNational,
            'national_record' => $nationalRecord ? [
                'registered_voters' => $nationalRecordValue,
                'registered_voters_male' => $male,
                'registered_voters_female' => $female,
                'average_registered_voters_per_polling_unit' => $nationalRecord['average_registered_voters_per_polling_unit'] !== null ? (float)$nationalRecord['average_registered_voters_per_polling_unit'] : null,
                'published_polling_units' => $publishedPus,
                'source_id' => $nationalRecord['source_id'] !== null ? (int)$nationalRecord['source_id'] : null,
            ] : null,
            'national_gender_male' => $male,
            'national_gender_female' => $female,
            'national_gender_total' => $genderTotal,
            'national_gender_difference' => $genderDifference,
            'national_gender_matches' => $genderDifference === null ? null : $genderDifference === 0,
            'state_gender_male_total' => $stateGenderMaleTotal,
            'state_gender_female_total' => $stateGenderFemaleTotal,
            'state_gender_totals_match_national' => $stateGenderTotalsMatchNational,
            'state_gender_mismatches' => $stateGenderMismatches,
            'states_gender_missing' => $stateGenderMissing,
            'gender_reconciliation' => [
                'national_male' => $male,
                'national_female' => $female,
                'national_total_from_gender' => $genderTotal,
                'national_difference' => $genderDifference,
                'national_matches' => $genderDifference === null ? null : $genderDifference === 0,
                'state_male_total' => $stateGenderMaleTotal,
                'state_female_total' => $stateGenderFemaleTotal,
                'states_with_gender' => $stateGenderCount,
                'states_expected' => $statesExpected,
                'state_totals_match_national' => $stateGenderTotalsMatchNational,
                'state_mismatches' => $stateGenderMismatches,
                'states_missing_gender' => $stateGenderMissing,
            ],
            'duplicate_state_records' => $duplicateStateRecords,
            'duplicated_states' => $duplicateStateRecords,
            'missing_states' => $missing,
            'published_polling_units' => $publishedPus,
            'vts_polling_units' => $vtsPus,
            'polling_unit_coverage_difference' => $publishedPus !== null ? $publishedPus - $vtsPus : null,
            'states_expected' => $statesExpected,
            'states_missing_records' => $missing,
            'states_matched' => $matched,
            'conflicts' => $conflicts,
            'state_only' => $stateOnly,
            'polling_unit_only' => $puOnly,
            'duplicate_current_records' => $duplicateCurrent,
            'benchmark_difference_national_record' => $benchmarkDifferenceNational,
            'benchmark_difference_polling_unit_rollup' => $benchmarkDifferencePu,
            'benchmark_difference_state_records' => $benchmarkDifferenceStates,
            'benchmark_matches' => $benchmarkMatches,
            'fct_total' => $fct['state_level_total'] ?? null,
            'fct' => $fct,
            'states' => $rows,
            'notes' => 'Reconciliation only compares records already stored and verified. Missing or conflicting figures are reported, never redistributed or silently corrected.',
        ];
    }

    /** Dashboard tiles for one election year (no fabricated placeholders). */
    public static function dashboardSummary(int $year): array
    {
        $national = self::aggregateForScope('national', 0, $year);
        $geo = Database::fetch(
            "SELECT COUNT(DISTINCT state_id) AS states, COUNT(DISTINCT lga_id) AS lgas,
                    COUNT(DISTINCT ward_id) AS wards, COUNT(DISTINCT polling_unit_id) AS polling_units
               FROM inec_voter_statistics
              WHERE election_year = :y AND is_current = 1
                AND verification_status = 'verified' AND registered_voters IS NOT NULL",
            ['y' => $year]
        ) ?: [];
        $status = Database::fetch(
            "SELECT SUM(CASE WHEN is_current=1 AND verification_status='verified' THEN 1 ELSE 0 END) AS verified,
                    SUM(CASE WHEN is_current=1 AND verification_status='pending' THEN 1 ELSE 0 END) AS pending,
                    SUM(CASE WHEN verification_status='rejected' THEN 1 ELSE 0 END) AS rejected
               FROM inec_voter_statistics WHERE election_year = :y",
            ['y' => $year]
        ) ?: [];

        $totalPu = (int)(Database::fetchColumn('SELECT COUNT(*) FROM polling_units') ?? 0);
        $puCovered = (int)($geo['polling_units'] ?? 0);
        $statesExpected = (int)(Database::fetchColumn('SELECT COUNT(*) FROM states') ?? 0);

        $fctState = Database::fetch(
            "SELECT id, name, code FROM states
              WHERE code = 'FC' OR name LIKE 'FCT%' OR name LIKE '%Abuja%'
              ORDER BY id LIMIT 1"
        );
        $fct = null;
        if ($fctState) {
            $fctAgg = self::aggregateForScope('state', (int)$fctState['id'], $year);
            $fct = [
                'state_id' => (int)$fctState['id'],
                'state' => $fctState['name'],
                'code' => $fctState['code'],
                'registered_voters' => $fctAgg['registered_voters'],
                'status' => $fctAgg['status'],
                'covered' => $fctAgg['registered_voters'] !== null,
            ];
        }

        $reconciliation = self::reconciliation($year);
        $nationalRecord = self::levelRecordForScope('national', 0, $year, 'any_current');
        $male = ($nationalRecord && $nationalRecord['registered_voters_male'] !== null) ? (int)$nationalRecord['registered_voters_male'] : null;
        $female = ($nationalRecord && $nationalRecord['registered_voters_female'] !== null) ? (int)$nationalRecord['registered_voters_female'] : null;
        $publishedPus = ($nationalRecord && $nationalRecord['published_polling_units'] !== null) ? (int)$nationalRecord['published_polling_units'] : null;
        $age18_34 = ($nationalRecord && ($nationalRecord['age_18_34'] ?? null) !== null) ? (int)$nationalRecord['age_18_34'] : null;
        $age35_49 = ($nationalRecord && ($nationalRecord['age_35_49'] ?? null) !== null) ? (int)$nationalRecord['age_35_49'] : null;
        $age50_69 = ($nationalRecord && ($nationalRecord['age_50_69'] ?? null) !== null) ? (int)$nationalRecord['age_50_69'] : null;
        $age70plus = ($nationalRecord && ($nationalRecord['age_70_plus'] ?? null) !== null) ? (int)$nationalRecord['age_70_plus'] : null;
        $ageTotal = ($age18_34 !== null && $age35_49 !== null && $age50_69 !== null && $age70plus !== null)
            ? ($age18_34 + $age35_49 + $age50_69 + $age70plus) : null;
        $nationalRegistered = $national['registered_voters'];
        $nationalStatus = $national['status'];
        $nationalBasis = $national['basis'];
        $nationalVerification = ($nationalRecord['verification_status'] ?? null);
        if ($nationalRegistered === null && $nationalRecord && $nationalRecord['registered_voters'] !== null) {
            $nationalRegistered = (int)$nationalRecord['registered_voters'];
            $nationalStatus = ($nationalVerification === 'verified') ? 'verified' : 'pending_verification';
            $nationalBasis = 'national_level_record';
        }
        return [
            'election_year' => $year,
            'national_registered_voters' => $nationalRegistered,
            'national_status' => $nationalStatus,
            'national_basis' => $nationalBasis,
            'national_verification_status' => $nationalVerification,
            'national_registered_voters_male' => $male,
            'national_registered_voters_female' => $female,
            'national_gender_total' => ($male !== null && $female !== null) ? $male + $female : null,
            'national_gender_matches' => ($male !== null && $female !== null && $national['registered_voters'] !== null)
                ? (int)$national['registered_voters'] === $male + $female
                : null,
            'age_18_34' => $age18_34,
            'age_35_49' => $age35_49,
            'age_50_69' => $age50_69,
            'age_70_plus' => $age70plus,
            'age_total' => $ageTotal,
            'age_matches' => ($ageTotal !== null && $national['registered_voters'] !== null)
                ? (int)$national['registered_voters'] === $ageTotal : null,
            'national_average_registered_voters_per_polling_unit' => ($nationalRecord && $nationalRecord['average_registered_voters_per_polling_unit'] !== null)
                ? (float)$nationalRecord['average_registered_voters_per_polling_unit'] : null,
            'published_polling_units' => $publishedPus,
            'vts_polling_units' => $totalPu,
            'polling_unit_coverage_difference' => $publishedPus !== null ? $publishedPus - $totalPu : null,
            'states_with_records' => $national['states_with_records'] ?? null,
            'states_covered' => (int)($geo['states'] ?? 0),
            'states_expected' => $statesExpected,
            'fct' => $fct,
            'lgas_covered' => (int)($geo['lgas'] ?? 0),
            'wards_covered' => (int)($geo['wards'] ?? 0),
            'polling_units_covered' => $puCovered,
            'polling_units_total' => $totalPu,
            'data_coverage_percent' => $totalPu > 0 ? round(($puCovered / $totalPu) * 100, 2) : null,
            'verified_records' => (int)($status['verified'] ?? 0),
            'pending_records' => (int)($status['pending'] ?? 0),
            'rejected_records' => (int)($status['rejected'] ?? 0),
            'reconciliation_status' => $reconciliation['status'],
            'reconciliation' => $reconciliation,
        ];
    }

    /** Nigerian geopolitical zones (official 6-zone structure). */
    public const ZONES = [
        'North Central' => ['Benue', 'FCT Abuja', 'Kogi', 'Kwara', 'Nasarawa', 'Niger', 'Plateau'],
        'North East' => ['Adamawa', 'Bauchi', 'Borno', 'Gombe', 'Taraba', 'Yobe'],
        'North West' => ['Jigawa', 'Kaduna', 'Kano', 'Katsina', 'Kebbi', 'Sokoto', 'Zamfara'],
        'South East' => ['Abia', 'Anambra', 'Ebonyi', 'Enugu', 'Imo'],
        'South South' => ['Akwa Ibom', 'Bayelsa', 'Cross River', 'Delta', 'Edo', 'Rivers'],
        'South West' => ['Ekiti', 'Lagos', 'Ogun', 'Ondo', 'Osun', 'Oyo'],
    ];

    public static function zoneForStateName(string $stateName): ?string
    {
        $norm = self::normKey($stateName);
        foreach (self::ZONES as $zone => $states) {
            foreach ($states as $name) {
                if (self::normKey($name) === $norm) {
                    return $zone;
                }
            }
        }
        // common aliases
        if ($norm === 'fct' || $norm === 'federalcapitalterritory' || $norm === 'abuja') return 'North Central';
        return null;
    }

    /** @return array{ok:bool,issues:array<int,string>} */
    public static function validateAgeAndGender(array $row): array
    {
        $issues = [];
        $total = $row['registered_voters'] ?? null;
        $male = $row['registered_voters_male'] ?? null;
        $female = $row['registered_voters_female'] ?? null;
        if ($male !== null && $female !== null && $total !== null && ((int)$male + (int)$female !== (int)$total)) {
            $issues[] = 'Male + female (' . ((int)$male + (int)$female) . ') does not equal registered_voters (' . (int)$total . ').';
        }
        if (($male === null) xor ($female === null)) {
            $issues[] = 'Male and female values must both be provided or both be NULL.';
        }
        $age = [
            'age_18_34' => $row['age_18_34'] ?? null,
            'age_35_49' => $row['age_35_49'] ?? null,
            'age_50_69' => $row['age_50_69'] ?? null,
            'age_70_plus' => $row['age_70_plus'] ?? null,
        ];
        $ageProvided = array_filter($age, static fn($v) => $v !== null && $v !== '');
        if (count($ageProvided) > 0 && count($ageProvided) < 4) {
            $issues[] = 'All four age categories must be provided together when age distribution is supplied.';
        }
        if (count($ageProvided) === 4 && $total !== null) {
            $sum = (int)$age['age_18_34'] + (int)$age['age_35_49'] + (int)$age['age_50_69'] + (int)$age['age_70_plus'];
            if ($sum !== (int)$total) {
                $issues[] = 'Age categories sum (' . $sum . ') does not equal registered_voters (' . (int)$total . ').';
            }
        }
        foreach ($age as $k => $v) {
            if ($v !== null && $v !== '' && (int)$v < 0) $issues[] = $k . ' must not be negative.';
        }
        return ['ok' => $issues === [], 'issues' => $issues];
    }

    public static function zoneAggregation(int $year, string $verification = 'verified'): array
    {
        try {
            $rows = Database::fetchAll(
                "SELECT s.name AS state_name, ivs.registered_voters, ivs.registered_voters_male, ivs.registered_voters_female,
                        ivs.age_18_34, ivs.age_35_49, ivs.age_50_69, ivs.age_70_plus, ivs.verification_status
                   FROM inec_voter_statistics ivs
                   JOIN states s ON s.id = ivs.state_id
                  WHERE ivs.election_year = :y AND ivs.geo_level = 'state' AND ivs.is_current = 1",
                ['y' => $year]
            ) ?: [];
        } catch (\Throwable $e) {
            // Pre-migration DBs may not have age columns yet.
            $rows = Database::fetchAll(
                "SELECT s.name AS state_name, ivs.registered_voters, ivs.registered_voters_male, ivs.registered_voters_female,
                        NULL AS age_18_34, NULL AS age_35_49, NULL AS age_50_69, NULL AS age_70_plus, ivs.verification_status
                   FROM inec_voter_statistics ivs
                   JOIN states s ON s.id = ivs.state_id
                  WHERE ivs.election_year = :y AND ivs.geo_level = 'state' AND ivs.is_current = 1",
                ['y' => $year]
            ) ?: [];
        }
        $byState = [];
        foreach ($rows as $r) { $byState[self::normKey((string)$r['state_name'])] = $r; }
        $zones = [];
        $nationalTotal = 0;
        $nationalRows = 0;
        foreach (self::ZONES as $zoneName => $states) {
            $total = null; $male = null; $female = null; $a1=null;$a2=null;$a3=null;$a4=null;
            $covered = 0; $expected = count($states); $allMatchStatus = true; $anyPending = false; $details = [];
            foreach ($states as $stateName) {
                $r = $byState[self::normKey($stateName)] ?? null;
                $value = ($r && $r['registered_voters'] !== null) ? (int)$r['registered_voters'] : null;
                $statusOk = $r && ($r['verification_status'] === $verification || ($verification === 'any_current' && !empty($r['verification_status']))) && $value !== null;
                if ($statusOk) {
                    $total = ($total ?? 0) + $value;
                    $covered++;
                    $nationalTotal += $value;
                    $nationalRows++;
                    if (($r['verification_status'] ?? '') !== 'verified') { $anyPending = true; }
                    foreach ([['registered_voters_male','male'],['registered_voters_female','female'],['age_18_34','a1'],['age_35_49','a2'],['age_50_69','a3'],['age_70_plus','a4']] as $pair) {
                        if ($r[$pair[0]] !== null) { ${$pair[1]} = (${$pair[1]} ?? 0) + (int)$r[$pair[0]]; }
                    }
                } else {
                    $allMatchStatus = false;
                    if ($r && $value !== null && ($r['verification_status'] ?? '') !== 'verified') { $anyPending = true; }
                }
                $details[] = ['state' => $stateName, 'registered_voters' => $value, 'verification_status' => $r['verification_status'] ?? 'missing', 'covered' => $statusOk];
            }
            $status = 'pending';
            if ($covered === $expected) { $status = $anyPending ? 'complete_pending' : 'complete'; }
            elseif ($covered > 0) { $status = $anyPending ? 'partial_pending' : 'partial'; }
            $zones[] = [
                'zone' => $zoneName,
                'registered_voters' => $covered === $expected ? $total : null,
                'partial_total' => $total,
                'registered_voters_male' => $covered === $expected ? $male : null,
                'registered_voters_female' => $covered === $expected ? $female : null,
                'age_18_34' => $covered === $expected ? $a1 : null,
                'age_35_49' => $covered === $expected ? $a2 : null,
                'age_50_69' => $covered === $expected ? $a3 : null,
                'age_70_plus' => $covered === $expected ? $a4 : null,
                'states_covered' => $covered,
                'states_expected' => $expected,
                'status' => $status,
                'is_verified' => ($status === 'complete' && !$anyPending),
                'states' => $details,
            ];
        }
        return ['election_year' => $year, 'verification_filter' => $verification, 'zones' => $zones, 'states_covered' => $nationalRows, 'states_expected' => 37];
    }

    public static function demographics(int $year): array
    {
        $n = self::dashboardSummary($year);
        $total = $n['national_registered_voters'];
        $male = $n['national_registered_voters_male'];
        $female = $n['national_registered_voters_female'];
        $ages = [
            ['key' => 'age_18_34', 'label' => '18-34', 'count' => $n['age_18_34']],
            ['key' => 'age_35_49', 'label' => '35-49', 'count' => $n['age_35_49']],
            ['key' => 'age_50_69', 'label' => '50-69', 'count' => $n['age_50_69']],
            ['key' => 'age_70_plus', 'label' => '70+', 'count' => $n['age_70_plus']],
        ];
        foreach ($ages as &$a) {
            $a['percent'] = ($total !== null && (int)$total > 0 && $a['count'] !== null) ? round(((int)$a['count'] / (int)$total) * 100, 2) : null;
        }
        unset($a);
        return [
            'election_year' => $year,
            'national_status' => $n['national_status'] ?? 'unknown',
            'total_registered_voters' => $total,
            'gender' => [
                'male' => $male,
                'female' => $female,
                'male_percent' => ($total !== null && (int)$total > 0 && $male !== null) ? round(((int)$male / (int)$total) * 100, 2) : null,
                'female_percent' => ($total !== null && (int)$total > 0 && $female !== null) ? round(((int)$female / (int)$total) * 100, 2) : null,
                'total' => ($male !== null && $female !== null) ? ((int)$male + (int)$female) : null,
                'matches_total' => $n['national_gender_matches'],
            ],
            'age_groups' => $ages,
            'age_total' => $n['age_total'],
            'age_matches_total' => $n['age_matches'],
            'note' => 'Demographics are national-level only where published. No state-level demographic values are fabricated.',
        ];
    }

    public static function stateAnalytics(int $year, string $verification = 'any_current', ?string $zone = null, ?string $q = null, string $sort = 'registered_voters', string $dir = 'desc'): array
    {
        $states = Database::fetchAll('SELECT id,name,code FROM states ORDER BY name') ?: [];
        $rows = [];
        $total = 0; $counted = 0;
        foreach ($states as $s) {
            $r = Database::fetch("SELECT registered_voters, verification_status FROM inec_voter_statistics WHERE election_year=:y AND geo_level='state' AND state_id=:id AND is_current=1 LIMIT 1", ['y'=>$year,'id'=>(int)$s['id']]);
            $value = ($r && $r['registered_voters'] !== null) ? (int)$r['registered_voters'] : null;
            $status = $r['verification_status'] ?? 'missing';
            $z = self::zoneForStateName((string)$s['name']);
            if ($zone && strcasecmp($zone, (string)$z) !== 0) continue;
            if ($q && stripos((string)$s['name'], $q) === false && stripos((string)$s['code'], $q) === false) continue;
            $rows[] = [
                'state_id' => (int)$s['id'],
                'state' => $s['name'],
                'code' => $s['code'],
                'zone' => $z,
                'registered_voters' => $value,
                'verification_status' => $status,
                'is_verified' => $status === 'verified',
            ];
            if ($value !== null) { $total += $value; $counted++; }
        }
        foreach ($rows as &$row) {
            $row['percent_of_national'] = ($total > 0 && $row['registered_voters'] !== null) ? round(((int)$row['registered_voters'] / $total) * 100, 4) : null;
        }
        unset($row);
        usort($rows, function($a,$b) use($sort,$dir){
            $av = $a[$sort] ?? null; $bv = $b[$sort] ?? null;
            if ($av === $bv) return strcmp((string)$a['state'], (string)$b['state']);
            if ($av === null) return 1; if ($bv === null) return -1;
            $cmp = is_numeric($av) && is_numeric($bv) ? ($av <=> $bv) : strcmp((string)$av,(string)$bv);
            return strtolower($dir) === 'asc' ? $cmp : -$cmp;
        });
        $rank = 0; foreach ($rows as &$row) { if ($row['registered_voters'] !== null) { $rank++; $row['rank'] = $rank; } else { $row['rank'] = null; } } unset($row);
        $max = null; $min = null;
        foreach ($rows as $row) { if ($row['registered_voters'] === null) continue; if ($max===null || $row['registered_voters']>$max['registered_voters']) $max=$row; if ($min===null || $row['registered_voters']<$min['registered_voters']) $min=$row; }
        return [
            'election_year' => $year,
            'verification_filter' => $verification,
            'total_registered_voters' => $counted > 0 ? $total : null,
            'states_counted' => $counted,
            'states_expected' => 37,
            'highest' => $max,
            'lowest' => $min,
            'rows' => $rows,
            'note' => 'Percentages are based on the sum of currently loaded state records for the selected year. Pending/unverified rows are labeled.',
        ];
    }

    public static function mapData(int $year, string $verification = 'any_current'): array
    {
        $analytics = self::stateAnalytics($year, $verification, null, null, 'registered_voters', 'desc');
        $features = [];
        foreach ($analytics['rows'] as $row) {
            $features[] = [
                'state_id' => $row['state_id'],
                'name' => $row['state'],
                'code' => $row['code'],
                'zone' => $row['zone'],
                'registered_voters' => $row['registered_voters'],
                'percent_of_national' => $row['percent_of_national'],
                'verification_status' => $row['verification_status'],
                'rank' => $row['rank'],
            ];
        }
        return [
            'election_year' => $year,
            'verification_filter' => $verification,
            'total_registered_voters' => $analytics['total_registered_voters'],
            'states' => $features,
            'zones' => self::zoneAggregation($year, $verification)['zones'],
            'note' => 'Map visualization uses database-backed state totals. No fabricated coordinates/boundaries are bundled; UI provides an accessible table alternative.',
        ];
    }

    public static function comparison(int $baseYear, int $compareYear): array
    {
        $base = self::dashboardSummary($baseYear);
        $cmp = self::dashboardSummary($compareYear);
        $baseNational = $base['national_registered_voters'];
        $cmpNational = $cmp['national_registered_voters'];
        $diff = ($baseNational !== null && $cmpNational !== null) ? ((int)$cmpNational - (int)$baseNational) : null;
        $pct = ($baseNational !== null && (int)$baseNational > 0 && $diff !== null) ? round(($diff / (int)$baseNational) * 100, 4) : null;

        $states = Database::fetchAll('SELECT id, name, code FROM states ORDER BY name') ?: [];
        $stateRows = [];
        foreach ($states as $s) {
            $b = self::levelRecordForScope('state', (int)$s['id'], $baseYear);
            $c = self::levelRecordForScope('state', (int)$s['id'], $compareYear);
            $bv = ($b && $b['registered_voters'] !== null) ? (int)$b['registered_voters'] : null;
            $cv = ($c && $c['registered_voters'] !== null) ? (int)$c['registered_voters'] : null;
            $d = ($bv !== null && $cv !== null) ? ($cv - $bv) : null;
            $stateRows[] = [
                'state_id' => (int)$s['id'],
                'state' => $s['name'],
                'state_code' => $s['code'] ?? null,
                'zone' => self::zoneForStateName((string)$s['name']),
                'base_registered_voters' => $bv,
                'compare_registered_voters' => $cv,
                'difference' => $d,
                'percent_change' => ($bv !== null && $bv > 0 && $d !== null) ? round(($d / $bv) * 100, 4) : null,
                'base_status' => $b['verification_status'] ?? 'missing',
                'compare_status' => $c['verification_status'] ?? 'missing',
            ];
        }
        return [
            'base_year' => $baseYear,
            'compare_year' => $compareYear,
            'base' => $base,
            'compare' => $cmp,
            'national' => [
                'base_registered_voters' => $baseNational,
                'compare_registered_voters' => $cmpNational,
                'difference' => $diff,
                'percent_change' => $pct,
            ],
            'states' => $stateRows,
            'zones' => [
                'base' => self::zoneAggregation($baseYear, 'any_current'),
                'compare' => self::zoneAggregation($compareYear, 'any_current'),
            ],
            'notes' => 'Comparison uses current records. Missing values remain unavailable; no figures are inferred. Pending/unverified rows are labeled and not presented as externally verified.',
        ];
    }

    /**
     * Roll back one completed INEC import: remove its statistics rows and
     * restore the rows it superseded. Refuses when a later import has already
     * superseded this one (roll that back first) so history cannot be broken.
     */
    public static function rollbackImport(int $importId, int $userId): array
    {
        $import = Database::fetch('SELECT * FROM imports WHERE id = :id', ['id' => $importId]);
        if (!$import || ($import['type'] ?? '') !== 'inec_voter_stats') {
            throw new \RuntimeException('INEC import not found.');
        }
        if (($import['status'] ?? '') !== 'completed') {
            throw new \RuntimeException('Only a completed INEC import can be rolled back (current status: ' . ($import['status'] ?? 'unknown') . ').');
        }

        return Database::transaction(function () use ($importId, $userId, $import): array {
            $rows = Database::fetchAll('SELECT * FROM inec_voter_statistics WHERE import_id = :i ORDER BY id ASC', ['i' => $importId]);
            if (!$rows) {
                throw new \RuntimeException('This import has no statistics rows to roll back.');
            }
            $ids = array_map(static fn(array $row): int => (int)$row['id'], $rows);
            $placeholders = implode(',', array_fill(0, count($ids), '?'));

            $outside = (int)(Database::fetchColumn(
                "SELECT COUNT(*) FROM inec_voter_statistics n
                  WHERE n.import_id <> :i
                    AND n.id IN (SELECT superseded_by_id FROM inec_voter_statistics
                                  WHERE import_id = :i2 AND superseded_by_id IS NOT NULL)",
                ['i' => $importId, 'i2' => $importId]
            ) ?? 0);
            if ($outside > 0) {
                throw new \RuntimeException('This import has been superseded by a later import; roll the later import back first.');
            }

            // 1. Release current keys held by this import.
            Database::run("UPDATE inec_voter_statistics SET current_key = NULL, is_current = 0 WHERE id IN ($placeholders)", $ids);
            // 2. Restore the rows this import superseded.
            Database::run(
                "UPDATE inec_voter_statistics
                    SET is_current = 1, current_key = geo_key, superseded_by_id = NULL, superseded_at = NULL
                  WHERE superseded_by_id IN ($placeholders)",
                $ids
            );
            // 3. Restore the legacy polling-unit mirror from the restored current row.
            $affected = [];
            foreach ($rows as $row) {
                if (($row['geo_level'] ?? '') === 'polling_unit' && !empty($row['polling_unit_id'])) {
                    $affected[(int)$row['polling_unit_id'] . ':' . (int)$row['election_year']] = [
                        'polling_unit_id' => (int)$row['polling_unit_id'],
                        'election_year' => (int)$row['election_year'],
                    ];
                }
            }
            foreach ($affected as $item) {
                self::syncPollingUnitMirror($item['polling_unit_id'], $item['election_year']);
            }
            // 4. Remove the rolled-back rows.
            Database::run("DELETE FROM inec_voter_statistics WHERE id IN ($placeholders)", $ids);

            Database::update('imports', [
                'status' => 'rolled_back',
                'successful' => 0,
                'error_log' => trim((string)($import['error_log'] ?? '') . "\nRolled back by user $userId at " . date('Y-m-d H:i:s')),
            ], 'id = :id', ['id' => $importId]);

            Audit::record($userId, 'inec_import_rollback', 'geography', 'imports', $importId, 'INEC import rolled back: ' . count($rows) . ' statistics rows removed');

            return ['import_id' => $importId, 'removed' => count($rows), 'restored_polling_units' => count($affected)];
        });
    }
}
