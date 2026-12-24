<?php

declare(strict_types=1);

namespace Vts\Services;

use Vts\Core\Audit;
use Vts\Core\Database;

/**
 * INEC historical election geography register (geography only).
 *
 * This service reconstructs the official election-year geographical hierarchy
 * (Nigeria -> State -> LGA -> Ward/RA -> Polling Unit) from an official INEC
 * register, preserving original INEC codes and names separately from the live
 * VTS geography tables and from registered-voter statistics.
 *
 * A geography unit is NEVER a registered-voter count. No voter figures are
 * read, inferred, distributed or stored by this service.
 */
final class InecHistoricalGeographyService
{
    public const LEVELS = ['national', 'state', 'lga', 'ward', 'polling_unit'];
    public const MAPPING_TYPES = ['exact', 'renamed', 'merged', 'split', 'relocated', 'reassigned', 'unresolved'];
    public const APPROVAL_STATUSES = ['not_required', 'pending', 'approved', 'rejected'];
    public const STATUSES = ['pending', 'verified', 'rolled_back'];
    public const COVERAGE_LABEL = 'Official election-year geographical register only. Geography is not a voter count and contains no registered-voter statistics.';

    /** Official-export state labels that differ from the live VTS state name. */
    private const STATE_ALIASES = [
        'fct' => 'FCT Abuja',
    ];

    /**
     * Official CSV (state, LGA) spelling aliases to live VTS LGA names.
     * These mirror the aliases already used by database/inec/import_inec_wards_pus.php.
     */
    private const LGA_ALIASES = [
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

    public static function normKey(string $value): string
    {
        $lower = strtolower(trim(preg_replace('/\s+/', ' ', $value) ?? $value));
        return trim((string) preg_replace('/[\s_\/\-]+/', '', $lower));
    }

    private static function lowerTrim(string $value): string
    {
        return strtolower(trim(preg_replace('/\s+/', ' ', $value) ?? $value));
    }

    private static function clip(?string $value, int $max = 500): ?string
    {
        if ($value === null) {
            return null;
        }
        $value = trim($value);
        return $value === '' ? null : mb_substr($value, 0, $max);
    }

    // ------------------------------------------------------------------
    // CSV parsing (streaming)
    // ------------------------------------------------------------------

    /**
     * Streaming parser for the official INEC register.
     *
     * fgetcsv() is called with the escape argument explicitly disabled ("")
     * so backslash sequences inside official location text (for example
     * `\a\"`) are not treated as escape characters. This matches standard
     * CSV/RFC-4180 parsing and keeps embedded newlines and doubled quotes.
     *
     * @return \Generator<int,array{line:int,values:array<string,string>}>
     */
    private static function streamRegister(string $path): \Generator
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new \RuntimeException('Official geography register file is not readable: ' . basename($path));
        }
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new \RuntimeException('Could not open the official geography register file.');
        }
        try {
            $header = fgetcsv($handle, 0, ',', '"', '');
            if ($header === false || $header === [null]) {
                throw new \RuntimeException('The geography register CSV is empty.');
            }
            $map = [];
            foreach ($header as $i => $name) {
                $name = strtolower(trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $name)));
                if ($name !== '') {
                    $map[$name] = $i;
                }
            }
            foreach (['state', 'lg', 'ward', 'state_code', 'lg_code', 'ward_code', 'pu_code', 'code', 'location'] as $required) {
                if (!array_key_exists($required, $map)) {
                    throw new \RuntimeException('Missing required official register column: ' . $required);
                }
            }
            $line = 1;
            while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
                $line++;
                if ($row === [null] || (count($row) === 1 && trim((string) $row[0]) === '')) {
                    continue;
                }
                $values = [];
                foreach ($map as $name => $idx) {
                    $values[$name] = trim((string) ($row[$idx] ?? ''));
                }
                yield ['line' => $line, 'values' => $values];
            }
        } finally {
            fclose($handle);
        }
    }

    /**
     * Validate and normalize one register row.
     *
     * @return array{ok:bool,error:?string,data:?array<string,string>}
     */
    private static function validateRow(array $values): array
    {
        $stateCode = trim((string) ($values['state_code'] ?? ''));
        $lgCode = trim((string) ($values['lg_code'] ?? ''));
        $wardCode = trim((string) ($values['ward_code'] ?? ''));
        $puCode = trim((string) ($values['pu_code'] ?? ''));
        $code = trim((string) ($values['code'] ?? ''));

        if (!preg_match('/^\d{2}$/', $stateCode) || !preg_match('/^\d{2}$/', $lgCode)
            || !preg_match('/^\d{2}$/', $wardCode) || !preg_match('/^\d{3}$/', $puCode)) {
            return ['ok' => false, 'error' => 'Invalid official code component width (expected SS/LL/WW/PPP).', 'data' => null];
        }
        $expected = $stateCode . '/' . $lgCode . '/' . $wardCode . '/' . $puCode;
        if ($code !== $expected) {
            return ['ok' => false, 'error' => "Official full code '{$code}' does not match components '{$expected}'.", 'data' => null];
        }
        foreach (['state' => 'state', 'lg' => 'LGA', 'ward' => 'ward', 'location' => 'polling unit location'] as $field => $label) {
            if (trim((string) ($values[$field] ?? '')) === '') {
                return ['ok' => false, 'error' => "Missing {$label} name.", 'data' => null];
            }
        }
        $data = [
            'state_code' => $stateCode,
            'lg_code' => $lgCode,
            'ward_code' => $wardCode,
            'pu_code' => $puCode,
            'code' => $code,
            'state' => trim((string) $values['state']),
            'lg' => trim((string) $values['lg']),
            'ward' => trim((string) $values['ward']),
            'location' => trim((string) $values['location']),
            'ward_des' => trim((string) ($values['ward_des'] ?? '')),
            'lg_des' => trim((string) ($values['lg_des'] ?? '')),
            'senatorial' => trim((string) ($values['senatorial'] ?? '')),
            'house_of_rep' => trim((string) ($values['house_of_rep'] ?? '')),
        ];
        return ['ok' => true, 'error' => null, 'data' => $data];
    }

    // ------------------------------------------------------------------
    // Live VTS context and mapping resolution
    // ------------------------------------------------------------------

    private static function loadVtsContext(): array
    {
        $states = Database::fetchAll('SELECT id, name, code FROM states ORDER BY id') ?: [];
        $statesByNorm = [];
        foreach ($states as $s) {
            $statesByNorm[self::normKey((string) $s['name'])][] = $s;
        }

        $lgas = Database::fetchAll(
            'SELECT l.id, l.state_id, l.name,
                    (SELECT COUNT(*) FROM wards w WHERE w.lga_id = l.id) AS ward_count
               FROM lgas l ORDER BY l.id'
        ) ?: [];
        $lgasByState = [];
        $allLgas = [];
        foreach ($lgas as $l) {
            $row = ['id' => (int) $l['id'], 'state_id' => (int) $l['state_id'], 'name' => (string) $l['name'], 'ward_count' => (int) $l['ward_count']];
            $allLgas[(int) $l['id']] = $row;
            $lgasByState[$row['state_id']][self::normKey($row['name'])][] = $row;
        }

        $wards = Database::fetchAll('SELECT id, lga_id, name, code FROM wards ORDER BY id') ?: [];
        $wardsByLga = [];
        foreach ($wards as $w) {
            $row = ['id' => (int) $w['id'], 'lga_id' => (int) $w['lga_id'], 'name' => (string) $w['name'], 'code' => (string) ($w['code'] ?? '')];
            $wardsByLga[$row['lga_id']][self::normKey($row['name'])][] = $row;
        }

        $pus = Database::fetchAll(
            'SELECT pu.id, pu.code, pu.ward_id, w.lga_id, l.state_id
               FROM polling_units pu
               JOIN wards w ON w.id = pu.ward_id
               JOIN lgas l ON l.id = w.lga_id'
        ) ?: [];
        $puByCode = [];
        foreach ($pus as $p) {
            $puByCode[(string) $p['code']] = (int) $p['id'] . '|' . (int) $p['ward_id'] . '|' . (int) $p['lga_id'] . '|' . (int) $p['state_id'];
        }

        return [
            'states_by_norm' => $statesByNorm,
            'lgas_by_state' => $lgasByState,
            'all_lgas' => $allLgas,
            'wards_by_lga' => $wardsByLga,
            'pu_by_code' => $puByCode,
            'live_counts' => [
                'states' => count($states),
                'lgas' => count($lgas),
                'wards' => count($wards),
                'polling_units' => count($pus),
            ],
        ];
    }

    private static function resolveState(string $name, array $ctx): array
    {
        $raw = trim($name);
        $cands = $ctx['states_by_norm'][self::normKey($raw)] ?? [];
        $type = 'exact';
        $evidence = 'Official state name matched live VTS state by normalized name.';
        if (count($cands) === 0) {
            $alias = self::STATE_ALIASES[self::lowerTrim($raw)] ?? null;
            if ($alias !== null) {
                $cands = $ctx['states_by_norm'][self::normKey($alias)] ?? [];
                if (count($cands) === 1) {
                    $type = 'renamed';
                    $evidence = "Official state label '{$raw}' mapped to live VTS state '{$alias}' by documented alias.";
                }
            }
        }
        if (count($cands) !== 1) {
            return ['target' => null, 'mapping_type' => 'unresolved', 'evidence' => "No unique live VTS state match for official state '{$raw}'.", 'candidate_ids' => array_map(static fn($s) => (int) $s['id'], $cands)];
        }
        return ['target' => $cands[0], 'mapping_type' => $type, 'evidence' => $evidence, 'candidate_ids' => [(int) $cands[0]['id']]];
    }

    private static function resolveLga(string $officialStateName, ?array $stateTarget, string $lgaName, array $ctx): array
    {
        if (!$stateTarget) {
            return ['target' => null, 'mapping_type' => 'unresolved', 'evidence' => 'Parent state is unresolved; LGA cannot be mapped.', 'candidate_ids' => []];
        }
        $stateId = (int) $stateTarget['id'];
        $list = $ctx['lgas_by_state'][$stateId] ?? [];
        $raw = trim($lgaName);
        $cands = $list[self::normKey($raw)] ?? [];
        $type = 'exact';
        $evidence = 'Official LGA name matched live VTS LGA by normalized name within the mapped state.';

        if (count($cands) === 0) {
            $alias = self::LGA_ALIASES[self::lowerTrim($officialStateName)][self::lowerTrim($raw)] ?? null;
            if ($alias !== null) {
                $cands = $list[self::normKey($alias)] ?? [];
                if (count($cands) === 1) {
                    $type = 'renamed';
                    $evidence = "Official LGA '{$raw}' mapped to live VTS LGA '{$alias}' by documented spelling alias.";
                } elseif (count($cands) > 1) {
                    // fall through to duplicate-name handling below
                }
            }
        }
        if (count($cands) > 1) {
            $allIds = array_map(static fn($l) => (int) $l['id'], $cands);
            $populated = array_values(array_filter($cands, static fn($l) => (int) $l['ward_count'] > 0));
            if (count($populated) === 1) {
                return [
                    'target' => $populated[0],
                    'mapping_type' => 'merged',
                    'evidence' => "Ambiguous live VTS LGA name: selected populated canonical LGA id {$populated[0]['id']} ({$populated[0]['ward_count']} wards); duplicate/empty VTS LGA candidate(s) " . implode(',', array_diff($allIds, [(int) $populated[0]['id']])) . ' ignored; manual approval required.',
                    'candidate_ids' => $allIds,
                ];
            }
            return ['target' => null, 'mapping_type' => 'unresolved', 'evidence' => "Multiple live VTS LGAs match official LGA '{$raw}' and cannot be disambiguated.", 'candidate_ids' => $allIds];
        }

        if (count($cands) !== 1) {
            return ['target' => null, 'mapping_type' => 'unresolved', 'evidence' => "No live VTS LGA match for official LGA '{$raw}' in state id {$stateId}.", 'candidate_ids' => array_map(static fn($l) => (int) $l['id'], $cands)];
        }
        return ['target' => $cands[0], 'mapping_type' => $type, 'evidence' => $evidence, 'candidate_ids' => [(int) $cands[0]['id']]];
    }

    private static function resolveWard(string $wardName, string $officialWardCode, bool $duplicateOfficialName, ?array $stateTarget, ?array $lgaTarget, array $ctx): array
    {
        if (!$stateTarget || !$lgaTarget) {
            return ['target' => null, 'mapping_type' => 'unresolved', 'evidence' => 'Parent state or LGA is unresolved; ward cannot be mapped.', 'candidate_ids' => []];
        }
        $lgaId = (int) $lgaTarget['id'];
        $list = $ctx['wards_by_lga'][$lgaId] ?? [];
        $raw = trim($wardName);
        $cands = $list[self::normKey($raw)] ?? [];

        if (count($cands) === 1) {
            $target = $cands[0];
            if ($duplicateOfficialName) {
                return [
                    'target' => $target,
                    'mapping_type' => 'merged',
                    'evidence' => "Multiple official ward codes share this ward name in the same LGA; each historical ward is preserved separately and maps to live VTS ward id {$target['id']} (manual approval required).",
                    'candidate_ids' => [(int) $target['id']],
                ];
            }
            return [
                'target' => $target,
                'mapping_type' => 'exact',
                'evidence' => 'Official ward name matched live VTS ward by normalized name within the mapped LGA.',
                'candidate_ids' => [(int) $target['id']],
            ];
        }
        if (count($cands) > 1) {
            $byCode = array_values(array_filter($cands, static fn($w) => (string) $w['code'] === $officialWardCode));
            if (count($byCode) === 1) {
                return [
                    'target' => $byCode[0],
                    'mapping_type' => $duplicateOfficialName ? 'merged' : 'exact',
                    'evidence' => 'Multiple live VTS wards shared the normalized name; unique matching 2-digit ward code selected.',
                    'candidate_ids' => array_map(static fn($w) => (int) $w['id'], $cands),
                ];
            }
            return ['target' => null, 'mapping_type' => 'unresolved', 'evidence' => "Multiple live VTS wards match official ward '{$raw}' and cannot be disambiguated.", 'candidate_ids' => array_map(static fn($w) => (int) $w['id'], $cands)];
        }
        return [
            'target' => null,
            'mapping_type' => 'unresolved',
            'evidence' => "No live VTS ward named '{$raw}' in mapped LGA id {$lgaId}; historical ward is retained in the official register without a live VTS mapping.",
            'candidate_ids' => [],
        ];
    }

    private static function resolvePu(string $code, ?array $stateTarget, ?array $lgaTarget, ?array $wardTarget, array $ctx): array
    {
        if (isset($ctx['pu_by_code'][$code])) {
            [$id, $wardId, $lgaId, $stateId] = array_map('intval', explode('|', $ctx['pu_by_code'][$code]));
            return [
                'target' => ['id' => $id, 'ward_id' => $wardId, 'lga_id' => $lgaId, 'state_id' => $stateId],
                'mapping_type' => 'exact',
                'evidence' => 'Official full polling-unit code matched a unique live VTS polling unit code.',
                'candidate_ids' => [$id],
            ];
        }
        return [
            'target' => null,
            'mapping_type' => 'unresolved',
            'evidence' => "No live VTS polling unit with official code '{$code}'; historical polling unit is retained in the official register without a live VTS mapping.",
            'candidate_ids' => [],
        ];
    }

    private static function requiresApproval(string $type): int
    {
        return $type === 'exact' ? 0 : 1;
    }

    private static function initialApprovalStatus(string $type): string
    {
        return $type === 'exact' ? 'not_required' : 'pending';
    }

    // ------------------------------------------------------------------
    // Scan / preview
    // ------------------------------------------------------------------

    /**
     * Scan an official register without writing any rows.
     * Memory use stays bounded: every full-row detail is streamed.
     */
    public static function scanRegister(string $path, ?int $electionYear = null): array
    {
        $ctx = self::loadVtsContext();
        $errors = [];
        $seenCodes = [];
        $stateDefs = [];
        $lgaDefs = [];
        $wardDefs = [];
        $wardNameCounts = [];
        $statePuCounts = [];
        $missingPuByWard = [];
        $missingPuByState = [];
        $mappingCounts = [];
        foreach (self::LEVELS as $level) {
            $mappingCounts[$level] = array_fill_keys(self::MAPPING_TYPES, 0);
        }

        $totalRows = 0;
        $validRows = 0;
        $invalidRows = 0;
        $duplicates = 0;
        $hierarchyConflicts = 0;

        foreach (self::streamRegister($path) as $record) {
            $totalRows++;
            $line = $record['line'];
            $check = self::validateRow($record['values']);
            if (!$check['ok']) {
                $invalidRows++;
                if (count($errors) < 50) {
                    $errors[] = ['line' => $line, 'error' => $check['error']];
                }
                continue;
            }
            $d = $check['data'];
            $code = $d['code'];
            if (isset($seenCodes[$code])) {
                $duplicates++;
                continue;
            }
            $sc = $d['state_code'];
            $lc = $d['lg_code'];
            $wc = $d['ward_code'];
            $lgaKey = $sc . '/' . $lc;
            $wardKey = $sc . '/' . $lc . '/' . $wc;

            if ((isset($stateDefs[$sc]) && strcasecmp($stateDefs[$sc]['name'], $d['state']) !== 0)
                || (isset($lgaDefs[$lgaKey]) && (strcasecmp($lgaDefs[$lgaKey]['name'], $d['lg']) !== 0 || $lgaDefs[$lgaKey]['state_code'] !== $sc))
                || (isset($wardDefs[$wardKey]) && (strcasecmp($wardDefs[$wardKey]['name'], $d['ward']) !== 0 || $wardDefs[$wardKey]['lga_key'] !== $lgaKey))) {
                $hierarchyConflicts++;
                $invalidRows++;
                if (count($errors) < 50) {
                    $errors[] = ['line' => $line, 'error' => "Conflicting hierarchy names for already-seen official code {$code}."];
                }
                continue;
            }

            $seenCodes[$code] = true;
            $validRows++;

            if (!isset($stateDefs[$sc])) {
                $stateDefs[$sc] = ['state_code' => $sc, 'name' => $d['state']];
            }
            if (!isset($lgaDefs[$lgaKey])) {
                $lgaDefs[$lgaKey] = ['lga_key' => $lgaKey, 'state_code' => $sc, 'lg_code' => $lc, 'name' => $d['lg'], 'state_name' => $d['state']];
            }
            if (!isset($wardDefs[$wardKey])) {
                $wardDefs[$wardKey] = [
                    'ward_key' => $wardKey,
                    'lga_key' => $lgaKey,
                    'state_code' => $sc,
                    'lg_code' => $lc,
                    'ward_code' => $wc,
                    'name' => $d['ward'],
                    'state_name' => $d['state'],
                    'lga_name' => $d['lg'],
                ];
                $nameKey = $lgaKey . '|' . self::normKey($d['ward']);
                $wardNameCounts[$nameKey] = ($wardNameCounts[$nameKey] ?? 0) + 1;
            }

            $statePuCounts[$sc] = ($statePuCounts[$sc] ?? 0) + 1;
            if (isset($ctx['pu_by_code'][$code])) {
                $mappingCounts['polling_unit']['exact']++;
            } else {
                $mappingCounts['polling_unit']['unresolved']++;
                $missingPuByWard[$wardKey] = ($missingPuByWard[$wardKey] ?? 0) + 1;
                $missingPuByState[$sc] = ($missingPuByState[$sc] ?? 0) + 1;
            }
        }

        // Resolve state / LGA / ward units and count mappings.
        $stateResolved = [];
        $stateCountByVtsId = [];
        $mappingCounts['state']['exact'] = 0;
        $mappingCounts['state']['renamed'] = 0;
        $mappingCounts['state']['unresolved'] = 0;
        foreach ($stateDefs as $sc => $def) {
            $res = self::resolveState($def['name'], $ctx);
            $stateResolved[$sc] = $res;
            $mappingCounts['state'][$res['mapping_type']]++;
            if ($res['target']) {
                $stateCountByVtsId[(int) $res['target']['id']] = ['state_code' => $sc, 'name' => $def['name'], 'count' => $statePuCounts[$sc] ?? 0];
            }
        }

        $lgaResolved = [];
        foreach ($lgaDefs as $lgaKey => $def) {
            $res = self::resolveLga($def['state_name'], $stateResolved[$def['state_code']]['target'] ?? null, $def['name'], $ctx);
            $lgaResolved[$lgaKey] = $res;
            $mappingCounts['lga'][$res['mapping_type']]++;
        }

        $wardResolved = [];
        $unresolvedWardGroups = [];
        foreach ($wardDefs as $wardKey => $def) {
            $nameKey = $def['lga_key'] . '|' . self::normKey($def['name']);
            $isDuplicate = ($wardNameCounts[$nameKey] ?? 0) > 1;
            $res = self::resolveWard($def['name'], $def['ward_code'], $isDuplicate, $stateResolved[$def['state_code']]['target'] ?? null, $lgaResolved[$def['lga_key']]['target'] ?? null, $ctx);
            $wardResolved[$wardKey] = $res;
            $mappingCounts['ward'][$res['mapping_type']]++;
            if ($res['mapping_type'] === 'unresolved' && count($unresolvedWardGroups) < 100) {
                $unresolvedWardGroups[] = [
                    'state_code' => $def['state_code'],
                    'lg_code' => $def['lg_code'],
                    'ward_code' => $def['ward_code'],
                    'state' => $def['state_name'],
                    'lga' => $def['lga_name'],
                    'ward' => $def['name'],
                    'official_code' => $def['state_code'] . '/' . $def['lg_code'] . '/' . $def['ward_code'],
                ];
            }
        }

        $missingGroups = [];
        foreach ($missingPuByWard as $wardKey => $count) {
            $def = $wardDefs[$wardKey] ?? null;
            if (!$def) {
                continue;
            }
            $missingGroups[] = [
                'state_code' => $def['state_code'],
                'lg_code' => $def['lg_code'],
                'ward_code' => $def['ward_code'],
                'official_ward_code' => $def['state_code'] . '/' . $def['lg_code'] . '/' . $def['ward_code'],
                'state' => $def['state_name'],
                'lga' => $def['lga_name'],
                'ward' => $def['name'],
                'missing_count' => $count,
                'ward_vts_mapping_type' => $wardResolved[$wardKey]['mapping_type'] ?? 'unresolved',
            ];
        }
        usort($missingGroups, static fn($a, $b) => $b['missing_count'] <=> $a['missing_count']);

        $vtsOnlyPus = 0;
        foreach ($ctx['pu_by_code'] as $vtsCode => $_) {
            if (!isset($seenCodes[$vtsCode])) {
                $vtsOnlyPus++;
            }
        }
        $mappedLgaIds = [];
        foreach ($lgaResolved as $res) {
            if ($res['target']) {
                $mappedLgaIds[(int) $res['target']['id']] = true;
            }
        }
        $vtsOnlyLgas = [];
        foreach ($ctx['all_lgas'] as $id => $row) {
            if (!isset($mappedLgaIds[$id])) {
                $vtsOnlyLgas[] = [
                    'id' => $id,
                    'state_id' => $row['state_id'],
                    'name' => $row['name'],
                    'ward_count' => $row['ward_count'],
                ];
            }
        }

        // Compare per-state register PU counts with any verified published
        // polling-unit indicators already stored for the same election year.
        $published = ['compared' => 0, 'matches' => 0, 'mismatches' => [], 'missing_published' => [], 'published_total' => null, 'difference' => null, 'status' => 'not_available'];
        if ($electionYear !== null) {
            $published = self::comparePublishedStateCounts($electionYear, $stateCountByVtsId, array_keys($stateDefs), $statePuCounts);
        }

        return [
            'total_rows' => $totalRows,
            'valid_rows' => $validRows,
            'inserted_pu_rows' => $validRows,
            'duplicates' => $duplicates,
            'invalid_rows' => $invalidRows,
            'hierarchy_conflicts' => $hierarchyConflicts,
            'errors' => $errors,
            'counts' => [
                'national' => 1,
                'state' => count($stateDefs),
                'lga' => count($lgaDefs),
                'ward' => count($wardDefs),
                'polling_unit' => $validRows,
            ],
            'mapping_counts' => $mappingCounts,
            'state_pu_counts' => $statePuCounts,
            'state_missing_pu_counts' => $missingPuByState,
            'unresolved_ward_groups' => $unresolvedWardGroups,
            'unresolved_ward_groups_total' => $mappingCounts['ward']['unresolved'],
            'missing_pu_groups' => array_slice($missingGroups, 0, 100),
            'missing_pu_groups_total' => count($missingGroups),
            'missing_pu_total' => $mappingCounts['polling_unit']['unresolved'],
            'vts_only_pu_codes' => $vtsOnlyPus,
            'vts_only_lgas' => $vtsOnlyLgas,
            'published_reconciliation' => $published,
            'vts_live_counts' => $ctx['live_counts'],
            'status' => $published['status'],
            // internal definitions used by commit (stripped from preview output)
            '_state_defs' => $stateDefs,
            '_lga_defs' => $lgaDefs,
            '_ward_defs' => $wardDefs,
            '_ward_name_counts' => $wardNameCounts,
        ];
    }

    private static function comparePublishedStateCounts(int $year, array $stateCountByVtsId, array $officialStateCodes, array $statePuCounts): array
    {
        $rows = Database::fetchAll(
            "SELECT state_id, published_polling_units
               FROM inec_voter_statistics
              WHERE election_year = :y AND geo_level = 'state' AND is_current = 1
                AND verification_status = 'verified' AND published_polling_units IS NOT NULL",
            ['y' => $year]
        ) ?: [];
        if (!$rows) {
            return ['compared' => 0, 'matches' => 0, 'mismatches' => [], 'missing_published' => [], 'published_total' => null, 'difference' => null, 'status' => 'not_available'];
        }
        $publishedByState = [];
        foreach ($rows as $row) {
            $publishedByState[(int) $row['state_id']] = (int) $row['published_polling_units'];
        }
        $compared = 0;
        $matches = 0;
        $mismatches = [];
        $publishedTotal = 0;
        $missingPublished = [];
        $seenVtsStateIds = [];
        foreach ($stateCountByVtsId as $vtsStateId => $info) {
            $seenVtsStateIds[$vtsStateId] = true;
            if (!array_key_exists($vtsStateId, $publishedByState)) {
                $missingPublished[] = $info['name'];
                continue;
            }
            $pub = $publishedByState[$vtsStateId];
            $reg = (int) $info['count'];
            $compared++;
            $publishedTotal += $pub;
            if ($pub === $reg) {
                $matches++;
            } else {
                $mismatches[] = [
                    'state_code' => $info['state_code'],
                    'state' => $info['name'],
                    'register_count' => $reg,
                    'published_count' => $pub,
                    'difference' => $reg - $pub,
                ];
            }
        }
        $officialTotal = array_sum($statePuCounts);
        $status = 'mismatch';
        if ($compared > 0 && count($mismatches) === 0) {
            $status = ($compared === count($officialStateCodes) && count($missingPublished) === 0) ? 'reconciled' : 'partial';
        } elseif ($compared === 0) {
            $status = 'not_available';
        }
        return [
            'compared' => $compared,
            'matches' => $matches,
            'mismatches' => $mismatches,
            'missing_published' => $missingPublished,
            'published_total' => $publishedTotal,
            'register_total' => $officialTotal,
            'difference' => $publishedTotal - $officialTotal,
            'status' => $status,
            'basis' => 'Verified state-level published_polling_units indicators (Table 3.2 coverage indicators only; never voter counts).',
        ];
    }

    public static function preview(string $path, array $meta = []): array
    {
        $year = isset($meta['election_year']) ? (int) $meta['election_year'] : null;
        $scan = self::scanRegister($path, $year);
        $summary = [
            'total_rows' => $scan['total_rows'],
            'valid_rows' => $scan['valid_rows'],
            'duplicates' => $scan['duplicates'],
            'invalid_rows' => $scan['invalid_rows'],
            'hierarchy_conflicts' => $scan['hierarchy_conflicts'],
            'errors' => $scan['errors'],
            'counts' => $scan['counts'],
            'mapping_counts' => $scan['mapping_counts'],
            'requires_approval_total' => self::countMappingsRequiringApproval($scan['mapping_counts']),
            'missing_pu_total' => $scan['missing_pu_total'],
            'missing_pu_groups_total' => $scan['missing_pu_groups_total'],
            'missing_pu_groups' => $scan['missing_pu_groups'],
            'missing_pu_by_state' => $scan['state_missing_pu_counts'],
            'unresolved_ward_groups_total' => $scan['unresolved_ward_groups_total'],
            'unresolved_ward_groups' => $scan['unresolved_ward_groups'],
            'vts_only_pu_codes' => $scan['vts_only_pu_codes'],
            'vts_only_lgas' => $scan['vts_only_lgas'],
            'vts_live_counts' => $scan['vts_live_counts'],
            'published_reconciliation' => $scan['published_reconciliation'],
            'reconciliation_status' => $scan['status'],
        ];
        return [
            'summary' => $summary,
            'reconciliation' => [
                'status' => $scan['status'],
                'published_state_counts' => $scan['published_reconciliation'],
                'live_vts' => [
                    'states' => $scan['vts_live_counts']['states'],
                    'lgas' => $scan['vts_live_counts']['lgas'],
                    'wards' => $scan['vts_live_counts']['wards'],
                    'polling_units' => $scan['vts_live_counts']['polling_units'],
                    'register_polling_units_mapped_exact' => $scan['mapping_counts']['polling_unit']['exact'],
                    'register_polling_units_unresolved' => $scan['mapping_counts']['polling_unit']['unresolved'],
                    'vts_only_polling_unit_codes' => $scan['vts_only_pu_codes'],
                    'vts_only_lgas' => $scan['vts_only_lgas'],
                ],
                'unresolved_ward_groups' => $scan['unresolved_ward_groups'],
                'missing_pu_groups' => $scan['missing_pu_groups'],
                'notes' => self::COVERAGE_LABEL,
            ],
            '_scan' => $scan,
        ];
    }

    private static function countMappingsRequiringApproval(array $mappingCounts): int
    {
        $total = 0;
        foreach ($mappingCounts as $level => $types) {
            if ($level === 'national') {
                continue;
            }
            foreach ($types as $type => $count) {
                if ($type !== 'exact') {
                    $total += (int) $count;
                }
            }
        }
        return $total;
    }

    // ------------------------------------------------------------------
    // Commit / import / rollback / approval
    // ------------------------------------------------------------------

    public static function commit(string $path, array $meta, int $userId): array
    {
        $year = (int) ($meta['election_year'] ?? 0);
        if ($year < 1999 || $year > 2100) {
            throw new \RuntimeException('A valid election_year is required (1999-2100).');
        }
        $sourceId = (int) ($meta['source_id'] ?? 0);
        if ($sourceId <= 0) {
            throw new \RuntimeException('A registered INEC data source is required before committing the geography register.');
        }
        $source = Database::fetch('SELECT id, verification_status FROM inec_data_sources WHERE id = :id', ['id' => $sourceId]);
        if (!$source) {
            throw new \RuntimeException('The selected INEC data source does not exist.');
        }
        if (($source['verification_status'] ?? '') === 'rejected') {
            throw new \RuntimeException('The selected INEC data source is rejected.');
        }
        if (!is_file($path)) {
            throw new \RuntimeException('Geography register file is missing.');
        }
        $sha = hash_file('sha256', $path);
        if (!empty($meta['source_sha256']) && !hash_equals(strtolower((string) $meta['source_sha256']), $sha)) {
            throw new \RuntimeException('Register file checksum does not match the previewed source checksum.');
        }
        $size = (int) filesize($path);
        $versionLabel = trim((string) ($meta['version_label'] ?? '')) ?: 'official';
        $electionReference = trim((string) ($meta['election_reference'] ?? '')) ?: ($year . ' Nigerian General Election');

        // Idempotency / duplicate detection before any write.
        $existingByLabel = Database::fetch(
            'SELECT * FROM inec_geo_versions WHERE election_year = :y AND version_label = :l LIMIT 1',
            ['y' => $year, 'l' => $versionLabel]
        );
        if ($existingByLabel && $existingByLabel['status'] !== 'rolled_back') {
            if ((string) $existingByLabel['source_sha256'] === $sha) {
                return ['idempotent' => true, 'version_id' => (int) $existingByLabel['id'], 'version' => $existingByLabel, 'message' => 'This exact official register version was already imported; no duplicate rows were written.'];
            }
            throw new \RuntimeException("Version '{$versionLabel}' already exists for {$year} with a different checksum. Use a new version_label for a different official file.");
        }
        $existingBySha = Database::fetch(
            "SELECT * FROM inec_geo_versions WHERE election_year = :y AND source_sha256 = :h AND status <> 'rolled_back' ORDER BY id DESC LIMIT 1",
            ['y' => $year, 'h' => $sha]
        );
        if ($existingBySha) {
            return ['idempotent' => true, 'version_id' => (int) $existingBySha['id'], 'version' => $existingBySha, 'message' => 'This official register checksum is already imported for the election year; no duplicate rows were written.'];
        }
        if ($existingByLabel && $existingByLabel['status'] === 'rolled_back' && (string) $existingByLabel['source_sha256'] !== $sha) {
            throw new \RuntimeException("Version '{$versionLabel}' was previously rolled back with a different checksum. Use a new version_label.");
        }

        set_time_limit(0);
        $scan = self::scanRegister($path, $year);
        if ($scan['invalid_rows'] > 0 || $scan['hierarchy_conflicts'] > 0) {
            $first = $scan['errors'][0]['error'] ?? 'unknown validation error';
            throw new \RuntimeException("The official geography register contains {$scan['invalid_rows']} invalid row(s) and cannot be committed: {$first}");
        }
        if ($scan['counts']['polling_unit'] === 0) {
            throw new \RuntimeException('The official geography register contains no valid polling-unit rows.');
        }

        $metaJson = [
            'schema' => 'vts.inec.historical_geography.import/v1',
            'election_reference' => $electionReference,
            'coverage' => 'national',
            'granularity' => 'polling_unit',
            'filename' => $meta['source_filename'] ?? basename($path),
            'size_bytes' => $size,
            'sha256' => $sha,
            'archive' => $meta['archive'] ?? null,
            'verification_evidence' => $meta['verification_evidence'] ?? null,
            'notes' => $meta['notes'] ?? null,
        ];
        if (!empty($meta['metadata']) && is_array($meta['metadata'])) {
            $metaJson = array_replace($metaJson, $meta['metadata']);
        }
        if (!empty($meta['verified_against'])) {
            $metaJson['verified_against'] = $meta['verified_against'];
        }

        $result = Database::transaction(function () use ($path, $meta, $userId, $year, $sourceId, $versionLabel, $electionReference, $sha, $size, $scan, $metaJson, $existingByLabel) {
            $pdo = Database::connection();
            if ($existingByLabel && $existingByLabel['status'] === 'rolled_back') {
                Database::run('DELETE FROM inec_geo_unit_mappings WHERE version_id = :v', ['v' => (int) $existingByLabel['id']]);
                Database::run('DELETE FROM inec_geo_units WHERE version_id = :v', ['v' => (int) $existingByLabel['id']]);
                $versionId = (int) $existingByLabel['id'];
                Database::update('inec_geo_versions', [
                    'election_reference' => $electionReference,
                    'source_id' => $sourceId,
                    'source_filename' => $meta['source_filename'] ?? basename($path),
                    'source_size_bytes' => $size,
                    'source_sha256' => $sha,
                    'status' => 'pending',
                    'unit_counts_json' => json_encode($scan['counts'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'metadata_json' => json_encode($metaJson, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'notes' => self::clip((string) ($meta['notes'] ?? ''), 2000),
                    'verified_by' => null,
                    'verified_at' => null,
                    'created_by' => $userId,
                ], 'id = :id', ['id' => $versionId]);
            } else {
                $versionId = Database::insert('inec_geo_versions', [
                    'election_year' => $year,
                    'election_reference' => $electionReference,
                    'version_label' => $versionLabel,
                    'source_id' => $sourceId,
                    'source_filename' => $meta['source_filename'] ?? basename($path),
                    'source_size_bytes' => $size,
                    'source_sha256' => $sha,
                    'status' => 'pending',
                    'unit_counts_json' => json_encode($scan['counts'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'metadata_json' => json_encode($metaJson, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'notes' => self::clip((string) ($meta['notes'] ?? ''), 2000),
                    'created_by' => $userId,
                ]);
            }

            // Insert national hierarchy root (no voter statistics).
            $nationalMeta = json_encode([
                'code_origin' => 'vts_hierarchy_root',
                'official_inec_code' => false,
                'note' => 'Synthetic national root used only to anchor the 37 official INEC state codes; not an INEC code.',
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $stmt = $pdo->prepare(
                'INSERT INTO inec_geo_units (version_id, geo_level, official_code, parent_official_code, name, state_code, lga_code, ward_code, pu_code, metadata_json)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$versionId, 'national', 'NG', null, 'Nigeria', null, null, null, null, $nationalMeta]);

            $ctx = self::loadVtsContext();
            $stateResolved = [];
            $lgaResolved = [];
            $wardResolved = [];
            $pending = [];

            // Build state, LGA and ward entries plus cached mappings.
            $entries = [];
            foreach ($scan['_state_defs'] as $sc => $def) {
                $res = self::resolveState($def['name'], $ctx);
                $stateResolved[$sc] = $res;
                $entries[] = self::buildEntry(
                    'state', $def['state_code'], null, $def['name'], $def['state_code'], null, null, null,
                    null, $res, $versionId, $userId
                );
            }
            self::flushEntries($entries, $versionId);

            $entries = [];
            foreach ($scan['_lga_defs'] as $lgaKey => $def) {
                $res = self::resolveLga($def['state_name'], $stateResolved[$def['state_code']]['target'] ?? null, $def['name'], $ctx);
                $lgaResolved[$lgaKey] = $res;
                $entries[] = self::buildEntry(
                    'lga', $lgaKey, $def['state_code'], $def['name'], $def['state_code'], $def['lg_code'], null, null,
                    null, $res, $versionId, $userId, $stateResolved[$def['state_code']]['target'] ?? null
                );
            }
            self::flushEntries($entries, $versionId);

            $entries = [];
            foreach ($scan['_ward_defs'] as $wardKey => $def) {
                $nameKey = $def['lga_key'] . '|' . self::normKey($def['name']);
                $isDuplicate = ($scan['_ward_name_counts'][$nameKey] ?? 0) > 1;
                $res = self::resolveWard($def['name'], $def['ward_code'], $isDuplicate, $stateResolved[$def['state_code']]['target'] ?? null, $lgaResolved[$def['lga_key']]['target'] ?? null, $ctx);
                $wardResolved[$wardKey] = $res;
                $entries[] = self::buildEntry(
                    'ward', $wardKey, $def['lga_key'], $def['name'], $def['state_code'], $def['lg_code'], $def['ward_code'], null,
                    null, $res, $versionId, $userId, $stateResolved[$def['state_code']]['target'] ?? null,
                    $lgaResolved[$def['lga_key']]['target'] ?? null
                );
                if (count($entries) >= 500) {
                    self::flushEntries($entries, $versionId);
                    $entries = [];
                }
            }
            self::flushEntries($entries, $versionId);

            // Stream polling units from the official file again (bounded memory).
            $seenPu = [];
            $insertedPu = 0;
            $entries = [];
            foreach (self::streamRegister($path) as $record) {
                $check = self::validateRow($record['values']);
                if (!$check['ok']) {
                    continue;
                }
                $d = $check['data'];
                if (isset($seenPu[$d['code']])) {
                    continue;
                }
                $seenPu[$d['code']] = true;
                $lgaKey = $d['state_code'] . '/' . $d['lg_code'];
                $wardKey = $lgaKey . '/' . $d['ward_code'];
                $res = self::resolvePu(
                    $d['code'],
                    $stateResolved[$d['state_code']]['target'] ?? null,
                    $lgaResolved[$lgaKey]['target'] ?? null,
                    $wardResolved[$wardKey]['target'] ?? null,
                    $ctx
                );
                $meta = array_filter([
                    'ward_des' => $d['ward_des'],
                    'lg_des' => $d['lg_des'],
                    'senatorial' => $d['senatorial'],
                    'house_of_rep' => $d['house_of_rep'],
                ], static fn($v) => $v !== '');
                $entries[] = self::buildEntry(
                    'polling_unit', $d['code'], $wardKey, $d['location'],
                    $d['state_code'], $d['lg_code'], $d['ward_code'], $d['pu_code'],
                    $meta ? json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
                    $res, $versionId, $userId,
                    $stateResolved[$d['state_code']]['target'] ?? null,
                    $lgaResolved[$lgaKey]['target'] ?? null,
                    $wardResolved[$wardKey]['target'] ?? null
                );
                $insertedPu++;
                if (count($entries) >= 500) {
                    self::flushEntries($entries, $versionId);
                    $entries = [];
                }
            }
            self::flushEntries($entries, $versionId);
            if ($insertedPu !== $scan['counts']['polling_unit']) {
                throw new \RuntimeException("Polling-unit insert count mismatch ({$insertedPu} vs {$scan['counts']['polling_unit']}); import rolled back.");
            }

            return [
                'idempotent' => false,
                'version_id' => $versionId,
                'source_sha256' => $sha,
                'source_size_bytes' => $size,
                'counts' => $scan['counts'],
                'mapping_counts' => $scan['mapping_counts'],
                'requires_approval_total' => self::countMappingsRequiringApproval($scan['mapping_counts']),
                'reconciliation_status' => $scan['status'],
            ];
        });

        Audit::record(
            $userId,
            'inec_geo_import_commit',
            'geography',
            'inec_geo_versions',
            (int) $result['version_id'],
            'Official geography register committed: ' . json_encode($result['counts']) . ' mappings=' . json_encode($result['mapping_counts']) . ' approval_required=' . (int) $result['requires_approval_total']
        );

        return $result;
    }

    private static function buildEntry(
        string $level,
        string $officialCode,
        ?string $parentCode,
        string $name,
        ?string $stateCode,
        ?string $lgaCode,
        ?string $wardCode,
        ?string $puCode,
        ?string $metadataJson,
        array $resolved,
        int $versionId,
        int $userId,
        ?array $stateTarget = null,
        ?array $lgaTarget = null,
        ?array $wardTarget = null
    ): array {
        $type = (string) ($resolved['mapping_type'] ?? 'unresolved');
        $target = $resolved['target'] ?? null;
        $vtsState = $vtsLga = $vtsWard = $vtsPu = null;
        if ($stateTarget) {
            $vtsState = (int) $stateTarget['id'];
        }
        if ($lgaTarget) {
            $vtsLga = (int) $lgaTarget['id'];
        }
        if ($wardTarget) {
            $vtsWard = (int) $wardTarget['id'];
        }
        if ($level === 'state' && $target) {
            $vtsState = (int) $target['id'];
        } elseif ($level === 'lga' && $target) {
            $vtsLga = (int) $target['id'];
            if (!$vtsState) {
                $vtsState = isset($target['state_id']) ? (int) $target['state_id'] : null;
            }
        } elseif ($level === 'ward' && $target) {
            $vtsWard = (int) $target['id'];
            if (!$vtsLga) {
                $vtsLga = isset($target['lga_id']) ? (int) $target['lga_id'] : null;
            }
        } elseif ($level === 'polling_unit' && $target) {
            $vtsPu = (int) $target['id'];
            $vtsWard = (int) $target['ward_id'];
            $vtsLga = (int) $target['lga_id'];
            $vtsState = (int) $target['state_id'];
        }
        $candidateIds = $resolved['candidate_ids'] ?? [];
        $vtsIdsJson = null;
        if ($type !== 'exact' && $candidateIds !== []) {
            $vtsIdsJson = json_encode(['candidate_ids' => array_values($candidateIds), 'selected' => $target['id'] ?? null], JSON_UNESCAPED_SLASHES);
        }
        return [
            'unit' => [
                'version_id' => $versionId,
                'geo_level' => $level,
                'official_code' => $officialCode,
                'parent_official_code' => $parentCode,
                'name' => mb_substr($name, 0, 190),
                'state_code' => $stateCode,
                'lga_code' => $lgaCode,
                'ward_code' => $wardCode,
                'pu_code' => $puCode,
                'metadata_json' => $metadataJson,
            ],
            'mapping' => [
                'version_id' => $versionId,
                'geo_level' => $level,
                'mapping_type' => $type,
                'approval_status' => self::initialApprovalStatus($type),
                'requires_approval' => self::requiresApproval($type),
                'vts_state_id' => $vtsState,
                'vts_lga_id' => $vtsLga,
                'vts_ward_id' => $vtsWard,
                'vts_polling_unit_id' => $vtsPu,
                'vts_ids_json' => $vtsIdsJson,
                'evidence' => self::clip((string) ($resolved['evidence'] ?? '')),
                'approved_by' => null,
                'approved_at' => null,
                'created_by' => $userId,
            ],
        ];
    }

    private static function flushEntries(array &$entries, int $versionId): void
    {
        if ($entries === []) {
            return;
        }
        $pdo = Database::connection();
        $unitCols = ['version_id', 'geo_level', 'official_code', 'parent_official_code', 'name', 'state_code', 'lga_code', 'ward_code', 'pu_code', 'metadata_json'];
        $place = '(' . implode(',', array_fill(0, count($unitCols), '?')) . ')';
        $sql = 'INSERT INTO inec_geo_units (' . implode(',', $unitCols) . ') VALUES ' . implode(',', array_fill(0, count($entries), $place));
        $params = [];
        foreach ($entries as $entry) {
            foreach ($unitCols as $col) {
                $params[] = $entry['unit'][$col];
            }
        }
        $pdo->prepare($sql)->execute($params);

        // Resolve unit ids explicitly (no reliance on multi-row LAST_INSERT_ID semantics).
        $codes = array_values(array_unique(array_map(static fn($e) => $e['unit']['official_code'], $entries)));
        $codePlace = implode(',', array_fill(0, count($codes), '?'));
        $idStmt = $pdo->prepare(
            "SELECT id, geo_level, official_code FROM inec_geo_units WHERE version_id = ? AND official_code IN ($codePlace)"
        );
        $idStmt->execute(array_merge([$versionId], $codes));
        $ids = [];
        foreach ($idStmt->fetchAll() as $row) {
            $ids[$row['geo_level'] . '|' . $row['official_code']] = (int) $row['id'];
        }

        $mapCols = ['version_id', 'unit_id', 'geo_level', 'mapping_type', 'approval_status', 'requires_approval', 'vts_state_id', 'vts_lga_id', 'vts_ward_id', 'vts_polling_unit_id', 'vts_ids_json', 'evidence', 'approved_by', 'approved_at', 'created_by'];
        $mapPlace = '(' . implode(',', array_fill(0, count($mapCols), '?')) . ')';
        $mapSql = 'INSERT INTO inec_geo_unit_mappings (' . implode(',', $mapCols) . ') VALUES ' . implode(',', array_fill(0, count($entries), $mapPlace));
        $mapParams = [];
        foreach ($entries as $entry) {
            $key = $entry['unit']['geo_level'] . '|' . $entry['unit']['official_code'];
            if (!isset($ids[$key])) {
                throw new \RuntimeException("Could not resolve inserted geography unit id for {$key}.");
            }
            $m = $entry['mapping'];
            $mapParams[] = $versionId;
            $mapParams[] = $ids[$key];
            foreach (array_slice($mapCols, 2) as $col) {
                $mapParams[] = $m[$col];
            }
        }
        $pdo->prepare($mapSql)->execute($mapParams);
        $entries = [];
    }

    public static function verifyVersion(int $versionId, int $userId, ?string $notes = null): array
    {
        $version = Database::fetch('SELECT * FROM inec_geo_versions WHERE id = :id', ['id' => $versionId]);
        if (!$version) {
            throw new \RuntimeException('Historical geography version not found.');
        }
        if ($version['status'] === 'rolled_back') {
            throw new \RuntimeException('A rolled-back geography version cannot be verified.');
        }
        $pending = (int) Database::fetchColumn(
            "SELECT COUNT(*) FROM inec_geo_unit_mappings WHERE version_id = :v AND approval_status = 'pending'",
            ['v' => $versionId]
        );
        if ($pending > 0) {
            throw new \RuntimeException("Cannot verify geography version: {$pending} mapping(s) still require manual approval.");
        }
        if ($version['status'] === 'verified') {
            return ['id' => $versionId, 'status' => 'verified', 'already_verified' => true];
        }
        $update = [
            'status' => 'verified',
            'verified_by' => $userId,
            'verified_at' => date('Y-m-d H:i:s'),
        ];
        if ($notes !== null && trim($notes) !== '') {
            $prior = trim((string) ($version['notes'] ?? ''));
            $update['notes'] = self::clip(($prior !== '' ? $prior . "\n" : '') . trim($notes), 2000);
        }
        Database::update('inec_geo_versions', $update, 'id = :id', ['id' => $versionId]);
        Audit::record($userId, 'inec_geo_version_verify', 'geography', 'inec_geo_versions', $versionId, 'Historical geography version verified: ' . json_encode($version['unit_counts_json']));
        return ['id' => $versionId, 'status' => 'verified', 'already_verified' => false];
    }

    public static function approveMapping(int $mappingId, int $userId, ?int $targetId = null, ?string $mappingType = null, ?string $evidence = null, bool $confirmUnresolved = false): array
    {
        $mapping = Database::fetch(
            'SELECT m.*, v.status AS version_status
               FROM inec_geo_unit_mappings m
               JOIN inec_geo_versions v ON v.id = m.version_id
              WHERE m.id = :id',
            ['id' => $mappingId]
        );
        if (!$mapping) {
            throw new \RuntimeException('Geography mapping not found.');
        }
        if ($mapping['version_status'] === 'rolled_back') {
            throw new \RuntimeException('Cannot approve a mapping on a rolled-back version.');
        }
        $type = $mappingType !== null && $mappingType !== '' ? trim($mappingType) : (string) $mapping['mapping_type'];
        if (!in_array($type, self::MAPPING_TYPES, true)) {
            throw new \RuntimeException('Invalid mapping_type.');
        }
        $update = [];
        $level = (string) $mapping['geo_level'];

        if ($targetId !== null && $targetId > 0) {
            if ($type === 'unresolved') {
                throw new \RuntimeException('A mapping with a VTS target cannot remain unresolved.');
            }
            if ($level === 'state') {
                $target = Database::fetch('SELECT id FROM states WHERE id = :id', ['id' => $targetId]);
                if (!$target) { throw new \RuntimeException('Target VTS state not found.'); }
                $update = ['vts_state_id' => $targetId, 'vts_lga_id' => null, 'vts_ward_id' => null, 'vts_polling_unit_id' => null];
            } elseif ($level === 'lga') {
                $target = Database::fetch('SELECT id, state_id FROM lgas WHERE id = :id', ['id' => $targetId]);
                if (!$target) { throw new \RuntimeException('Target VTS LGA not found.'); }
                $update = ['vts_state_id' => (int) $target['state_id'], 'vts_lga_id' => $targetId, 'vts_ward_id' => null, 'vts_polling_unit_id' => null];
            } elseif ($level === 'ward') {
                $target = Database::fetch('SELECT w.id, w.lga_id, l.state_id FROM wards w JOIN lgas l ON l.id = w.lga_id WHERE w.id = :id', ['id' => $targetId]);
                if (!$target) { throw new \RuntimeException('Target VTS ward not found.'); }
                $update = ['vts_state_id' => (int) $target['state_id'], 'vts_lga_id' => (int) $target['lga_id'], 'vts_ward_id' => $targetId, 'vts_polling_unit_id' => null];
            } elseif ($level === 'polling_unit') {
                $target = Database::fetch('SELECT pu.id, pu.ward_id, w.lga_id, l.state_id FROM polling_units pu JOIN wards w ON w.id = pu.ward_id JOIN lgas l ON l.id = w.lga_id WHERE pu.id = :id', ['id' => $targetId]);
                if (!$target) { throw new \RuntimeException('Target VTS polling unit not found.'); }
                $update = [
                    'vts_state_id' => (int) $target['state_id'],
                    'vts_lga_id' => (int) $target['lga_id'],
                    'vts_ward_id' => (int) $target['ward_id'],
                    'vts_polling_unit_id' => $targetId,
                ];
            } else {
                throw new \RuntimeException('Manual target assignment is not supported for this geography level.');
            }
        } elseif ($type === 'unresolved') {
            if (!$confirmUnresolved) {
                throw new \RuntimeException('An unresolved mapping requires a target VTS record, or explicit confirmUnresolved=true after review.');
            }
        } elseif (empty($mapping['vts_state_id']) && empty($mapping['vts_lga_id']) && empty($mapping['vts_ward_id']) && empty($mapping['vts_polling_unit_id'])) {
            throw new \RuntimeException('This mapping has no VTS target; supply a target VTS id before approval.');
        }

        $priorEvidence = trim((string) ($mapping['evidence'] ?? ''));
        $newEvidence = trim((string) ($evidence ?? ''));
        $combined = $priorEvidence;
        if ($newEvidence !== '') {
            $combined .= ($combined !== '' ? ' | ' : '') . $newEvidence;
        }
        $combined .= ($combined !== '' ? ' | ' : '') . ($type === 'unresolved' ? 'Reviewer confirmed unresolved classification.' : 'Mapping manually reviewed and approved.');
        $update = array_merge($update, [
            'mapping_type' => $type,
            'approval_status' => 'approved',
            'requires_approval' => 1,
            'evidence' => self::clip($combined),
            'approved_by' => $userId,
            'approved_at' => date('Y-m-d H:i:s'),
        ]);
        Database::update('inec_geo_unit_mappings', $update, 'id = :id', ['id' => $mappingId]);
        Audit::record($userId, 'inec_geo_mapping_approve', 'geography', 'inec_geo_unit_mappings', $mappingId, "Mapping approved as {$type} for version " . (int) $mapping['version_id']);
        return ['id' => $mappingId, 'mapping_type' => $type, 'approval_status' => 'approved'];
    }

    public static function bulkApproveMappings(int $versionId, int $userId, array $types, bool $confirmUnresolved = false): int
    {
        $version = Database::fetch('SELECT id, status FROM inec_geo_versions WHERE id = :id', ['id' => $versionId]);
        if (!$version) {
            throw new \RuntimeException('Historical geography version not found.');
        }
        if ($version['status'] === 'rolled_back') {
            throw new \RuntimeException('Cannot approve mappings on a rolled-back version.');
        }
        $types = array_values(array_intersect(array_unique($types), self::MAPPING_TYPES));
        if ($types === []) {
            throw new \RuntimeException('Select at least one mapping type to approve.');
        }
        if (in_array('unresolved', $types, true) && !$confirmUnresolved) {
            throw new \RuntimeException('Approving unresolved mappings requires explicit confirmation after review.');
        }
        $ph = implode(',', array_fill(0, count($types), '?'));
        $sql = "UPDATE inec_geo_unit_mappings
                   SET approval_status = 'approved',
                       requires_approval = 1,
                       approved_by = ?,
                       approved_at = ?,
                       evidence = LEFT(CONCAT(COALESCE(evidence, ''), CASE WHEN COALESCE(evidence, '') = '' THEN '' ELSE ' | ' END, 'Batch reviewer approval as ', mapping_type, '.'), 500)
                 WHERE version_id = ? AND approval_status = 'pending' AND mapping_type IN ($ph)";
        if (!in_array('unresolved', $types, true) || !$confirmUnresolved) {
            $sql .= " AND (mapping_type <> 'unresolved' OR COALESCE(vts_state_id, vts_lga_id, vts_ward_id, vts_polling_unit_id) IS NOT NULL)";
        }
        $params = array_merge([$userId, date('Y-m-d H:i:s'), $versionId], $types);
        $count = Database::run($sql, $params)->rowCount();
        Audit::record($userId, 'inec_geo_mappings_bulk_approve', 'geography', 'inec_geo_versions', $versionId, "Approved {$count} pending mapping(s) of type(s) " . implode(',', $types) . ($confirmUnresolved ? ' including confirmed unresolved' : ''));
        return $count;
    }

    public static function rollbackVersion(int $versionId, int $userId): array
    {
        $version = Database::fetch('SELECT * FROM inec_geo_versions WHERE id = :id', ['id' => $versionId]);
        if (!$version) {
            throw new \RuntimeException('Historical geography version not found.');
        }
        if ($version['status'] === 'rolled_back') {
            return ['id' => $versionId, 'status' => 'rolled_back', 'removed_units' => 0, 'already_rolled_back' => true];
        }
        $units = (int) Database::fetchColumn('SELECT COUNT(*) FROM inec_geo_units WHERE version_id = :v', ['v' => $versionId]);
        Database::transaction(function () use ($versionId, $units, $userId, $version) {
            Database::run('DELETE FROM inec_geo_unit_mappings WHERE version_id = :v', ['v' => $versionId]);
            Database::run('DELETE FROM inec_geo_units WHERE version_id = :v', ['v' => $versionId]);
            Database::update('inec_geo_versions', [
                'status' => 'rolled_back',
                'verified_by' => null,
                'verified_at' => null,
            ], 'id = :id', ['id' => $versionId]);
            Audit::record($userId, 'inec_geo_import_rollback', 'geography', 'inec_geo_versions', $versionId, "Rolled back historical geography version; removed {$units} official units and their mappings.");
        });
        return ['id' => $versionId, 'status' => 'rolled_back', 'removed_units' => $units, 'already_rolled_back' => false];
    }

    // ------------------------------------------------------------------
    // Read models / reconciliation
    // ------------------------------------------------------------------

    public static function versions(?int $year = null): array
    {
        $sql = 'SELECT v.*, s.source_name, s.source_url, s.source_ref, s.verification_status AS source_verification_status,
                       u.first_name, u.last_name
                  FROM inec_geo_versions v
                  LEFT JOIN inec_data_sources s ON s.id = v.source_id
                  LEFT JOIN users u ON u.id = v.created_by';
        $params = [];
        if ($year !== null && $year > 0) {
            $sql .= ' WHERE v.election_year = :y';
            $params['y'] = $year;
        }
        $sql .= ' ORDER BY v.election_year DESC, v.id DESC';
        $rows = Database::fetchAll($sql, $params) ?: [];
        foreach ($rows as &$row) {
            $row['unit_counts'] = $row['unit_counts_json'] ? json_decode((string) $row['unit_counts_json'], true) : null;
            $row['metadata'] = $row['metadata_json'] ? json_decode((string) $row['metadata_json'], true) : null;
        }
        unset($row);
        return $rows;
    }

    public static function availableYears(): array
    {
        $rows = Database::fetchAll('SELECT DISTINCT election_year FROM inec_geo_versions ORDER BY election_year DESC') ?: [];
        return array_map(static fn($r) => (int) $r['election_year'], $rows);
    }

    public static function pickVersion(?int $versionId = null, ?int $year = null): ?array
    {
        if ($versionId !== null && $versionId > 0) {
            return Database::fetch(
                'SELECT v.*, s.source_name, s.source_url, s.source_ref, s.publisher, s.publication_date,
                        s.verification_status AS source_verification_status, s.metadata_json AS source_metadata_json
                   FROM inec_geo_versions v
                   LEFT JOIN inec_data_sources s ON s.id = v.source_id
                  WHERE v.id = :id LIMIT 1',
                ['id' => $versionId]
            );
        }
        $sql = 'SELECT v.*, s.source_name, s.source_url, s.source_ref, s.publisher, s.publication_date,
                       s.verification_status AS source_verification_status, s.metadata_json AS source_metadata_json
                  FROM inec_geo_versions v
                  LEFT JOIN inec_data_sources s ON s.id = v.source_id
                 WHERE v.status <> \'rolled_back\'';
        $params = [];
        if ($year !== null && $year > 0) {
            $sql .= ' AND v.election_year = :y';
            $params['y'] = $year;
        }
        $sql .= " ORDER BY (v.status = 'verified') DESC, v.election_year DESC, v.id DESC LIMIT 1";
        return Database::fetch($sql, $params);
    }

    public static function summary(?int $versionId = null, ?int $year = null): array
    {
        $version = self::pickVersion($versionId, $year);
        if (!$version) {
            return [
                'available' => false,
                'coverage_label' => self::COVERAGE_LABEL,
                'message' => 'No official historical geography register has been imported yet.',
                'counts' => array_fill_keys(self::LEVELS, 0),
                'mapping_counts' => [],
                'approval_summary' => array_fill_keys(self::APPROVAL_STATUSES, 0),
                'reconciliation' => null,
            ];
        }
        $vid = (int) $version['id'];
        $levelRows = Database::fetchAll(
            'SELECT geo_level, COUNT(*) AS c FROM inec_geo_units WHERE version_id = :v GROUP BY geo_level',
            ['v' => $vid]
        ) ?: [];
        $counts = array_fill_keys(self::LEVELS, 0);
        foreach ($levelRows as $row) {
            $counts[$row['geo_level']] = (int) $row['c'];
        }
        $mappingRows = Database::fetchAll(
            'SELECT geo_level, mapping_type, approval_status, COUNT(*) AS c
               FROM inec_geo_unit_mappings WHERE version_id = :v
              GROUP BY geo_level, mapping_type, approval_status',
            ['v' => $vid]
        ) ?: [];
        $mappingCounts = [];
        $approvalSummary = array_fill_keys(self::APPROVAL_STATUSES, 0);
        $pendingByType = [];
        $approvedByType = [];
        foreach ($mappingRows as $row) {
            $level = $row['geo_level'];
            $mappingCounts[$level][$row['mapping_type']] = ($mappingCounts[$level][$row['mapping_type']] ?? 0) + (int) $row['c'];
            $approvalSummary[$row['approval_status']] = ($approvalSummary[$row['approval_status']] ?? 0) + (int) $row['c'];
            if ($row['approval_status'] === 'pending') {
                $pendingByType[$level . ':' . $row['mapping_type']] = (int) $row['c'];
            }
            if ($row['approval_status'] === 'approved') {
                $approvedByType[$level . ':' . $row['mapping_type']] = (int) $row['c'];
            }
        }
        $versionOut = $version;
        $versionOut['unit_counts'] = $version['unit_counts_json'] ? json_decode((string) $version['unit_counts_json'], true) : null;
        $versionOut['metadata'] = $version['metadata_json'] ? json_decode((string) $version['metadata_json'], true) : null;
        unset($versionOut['source_metadata_json']);
        return [
            'available' => true,
            'coverage_label' => self::COVERAGE_LABEL,
            'version' => $versionOut,
            'version_id' => $vid,
            'election_year' => (int) $version['election_year'],
            'status' => $version['status'],
            'counts' => $counts,
            'mapping_counts' => $mappingCounts,
            'approval_summary' => $approvalSummary,
            'pending_by_type' => $pendingByType,
            'approved_by_type' => $approvedByType,
            'requires_approval_total' => array_sum(array_map(static function ($m) {
                unset($m['exact']);
                return array_sum($m);
            }, array_filter($mappingCounts, static fn($k) => $k !== 'national', ARRAY_FILTER_USE_KEY))),
            'vts_live_counts' => [
                'states' => (int) Database::fetchColumn('SELECT COUNT(*) FROM states'),
                'lgas' => (int) Database::fetchColumn('SELECT COUNT(*) FROM lgas'),
                'wards' => (int) Database::fetchColumn('SELECT COUNT(*) FROM wards'),
                'polling_units' => (int) Database::fetchColumn('SELECT COUNT(*) FROM polling_units'),
            ],
            'reconciliation' => self::reconciliation($vid, (int) $version['election_year']),
        ];
    }

    public static function reconciliation(int $versionId, ?int $year = null): array
    {
        $version = Database::fetch('SELECT * FROM inec_geo_versions WHERE id = :id', ['id' => $versionId]);
        if (!$version) {
            throw new \RuntimeException('Historical geography version not found.');
        }
        $year = $year ?? (int) $version['election_year'];

        $levelRows = Database::fetchAll(
            'SELECT geo_level, COUNT(*) AS c FROM inec_geo_units WHERE version_id = :v GROUP BY geo_level',
            ['v' => $versionId]
        ) ?: [];
        $counts = array_fill_keys(self::LEVELS, 0);
        foreach ($levelRows as $row) {
            $counts[$row['geo_level']] = (int) $row['c'];
        }

        $mappingRows = Database::fetchAll(
            'SELECT geo_level, mapping_type, approval_status, COUNT(*) AS c
               FROM inec_geo_unit_mappings WHERE version_id = :v
              GROUP BY geo_level, mapping_type, approval_status',
            ['v' => $versionId]
        ) ?: [];
        $mappingCounts = [];
        $approval = array_fill_keys(self::APPROVAL_STATUSES, 0);
        foreach ($mappingRows as $row) {
            $mappingCounts[$row['geo_level']][$row['mapping_type']] = ($mappingCounts[$row['geo_level']][$row['mapping_type']] ?? 0) + (int) $row['c'];
            $approval[$row['approval_status']] += (int) $row['c'];
        }

        $registerByStateCode = [];
        foreach (Database::fetchAll(
            "SELECT state_code, COUNT(*) AS c FROM inec_geo_units
              WHERE version_id = :v AND geo_level = 'polling_unit' GROUP BY state_code",
            ['v' => $versionId]
        ) ?: [] as $row) {
            $registerByStateCode[(string) $row['state_code']] = (int) $row['c'];
        }
        $stateMappingRows = Database::fetchAll(
            "SELECT u.state_code, u.name, m.vts_state_id
               FROM inec_geo_units u
               JOIN inec_geo_unit_mappings m ON m.unit_id = u.id
              WHERE u.version_id = :v AND u.geo_level = 'state'",
            ['v' => $versionId]
        ) ?: [];
        $stateCountByVtsId = [];
        $stateCodeSet = [];
        foreach ($stateMappingRows as $row) {
            $stateCodeSet[(string) $row['state_code']] = true;
            if ($row['vts_state_id'] !== null) {
                $stateCountByVtsId[(int) $row['vts_state_id']] = [
                    'state_code' => (string) $row['state_code'],
                    'name' => (string) $row['name'],
                    'count' => $registerByStateCode[(string) $row['state_code']] ?? 0,
                ];
            }
        }
        $published = self::comparePublishedStateCounts($year, $stateCountByVtsId, array_keys($stateCodeSet), $registerByStateCode);

        $liveCounts = [
            'states' => (int) Database::fetchColumn('SELECT COUNT(*) FROM states'),
            'lgas' => (int) Database::fetchColumn('SELECT COUNT(*) FROM lgas'),
            'wards' => (int) Database::fetchColumn('SELECT COUNT(*) FROM wards'),
            'polling_units' => (int) Database::fetchColumn('SELECT COUNT(*) FROM polling_units'),
        ];
        $mappedPus = (int) Database::fetchColumn(
            "SELECT COUNT(DISTINCT vts_polling_unit_id) FROM inec_geo_unit_mappings
              WHERE version_id = :v AND geo_level = 'polling_unit' AND vts_polling_unit_id IS NOT NULL",
            ['v' => $versionId]
        );

        $missingGroups = Database::fetchAll(
            "SELECT pu.state_code, pu.lga_code, pu.ward_code,
                    w.name AS ward_name, wm.mapping_type AS ward_vts_mapping_type,
                    COUNT(*) AS missing_count
               FROM inec_geo_units pu
               JOIN inec_geo_unit_mappings pm ON pm.unit_id = pu.id AND pm.mapping_type = 'unresolved'
               LEFT JOIN inec_geo_units w ON w.version_id = pu.version_id AND w.geo_level = 'ward'
                    AND w.official_code = pu.parent_official_code
               LEFT JOIN inec_geo_unit_mappings wm ON wm.unit_id = w.id
              WHERE pu.version_id = :v AND pu.geo_level = 'polling_unit'
              GROUP BY pu.state_code, pu.lga_code, pu.ward_code, w.name, wm.mapping_type
              ORDER BY missing_count DESC, pu.state_code, pu.lga_code, pu.ward_code
              LIMIT 200",
            ['v' => $versionId]
        ) ?: [];

        $unresolvedWards = Database::fetchAll(
            "SELECT u.state_code, u.lga_code, u.ward_code, u.official_code, u.name,
                    su.name AS state_name, lu.name AS lga_name
               FROM inec_geo_units u
               JOIN inec_geo_unit_mappings m ON m.unit_id = u.id AND m.mapping_type = 'unresolved'
               LEFT JOIN inec_geo_units su ON su.version_id = u.version_id AND su.geo_level = 'state' AND su.state_code = u.state_code
               LEFT JOIN inec_geo_units lu ON lu.version_id = u.version_id AND lu.geo_level = 'lga' AND lu.official_code = CONCAT(u.state_code, '/', u.lga_code)
              WHERE u.version_id = :v AND u.geo_level = 'ward'
              ORDER BY u.official_code
              LIMIT 100",
            ['v' => $versionId]
        ) ?: [];

        $vtsOnlyLgas = Database::fetchAll(
            "SELECT l.id, l.state_id, s.name AS state_name, l.name,
                    (SELECT COUNT(*) FROM wards w WHERE w.lga_id = l.id) AS ward_count
               FROM lgas l JOIN states s ON s.id = l.state_id
              WHERE NOT EXISTS (
                    SELECT 1 FROM inec_geo_unit_mappings m
                     WHERE m.version_id = :v AND m.geo_level = 'lga' AND m.vts_lga_id = l.id
              )
              ORDER BY s.name, l.name",
            ['v' => $versionId]
        ) ?: [];

        $status = $published['status'];
        return [
            'version_id' => $versionId,
            'election_year' => $year,
            'geography_only' => true,
            'coverage_label' => self::COVERAGE_LABEL,
            'status' => $status,
            'register_counts' => $counts,
            'mapping_counts' => $mappingCounts,
            'approval_summary' => $approval,
            'published_state_counts' => $published,
            'live_vts' => [
                'states' => $liveCounts['states'],
                'lgas' => $liveCounts['lgas'],
                'wards' => $liveCounts['wards'],
                'polling_units' => $liveCounts['polling_units'],
                'register_polling_units_mapped_exact' => (int) ($mappingCounts['polling_unit']['exact'] ?? 0),
                'register_polling_units_unresolved' => (int) ($mappingCounts['polling_unit']['unresolved'] ?? 0),
                'distinct_mapped_vts_polling_units' => $mappedPus,
                'vts_only_polling_unit_codes' => max(0, $liveCounts['polling_units'] - $mappedPus),
                'vts_only_lgas' => $vtsOnlyLgas,
            ],
            'unresolved_ward_groups_count' => (int) ($mappingCounts['ward']['unresolved'] ?? 0),
            'unresolved_ward_groups' => $unresolvedWards,
            'missing_pu_total' => (int) ($mappingCounts['polling_unit']['unresolved'] ?? 0),
            'missing_pu_groups_count' => count($missingGroups),
            'missing_pu_groups' => $missingGroups,
            'notes' => 'Geography register reconciliation only. Published polling-unit counts are coverage indicators; no registered-voter statistics are inferred or modified.',
        ];
    }

    public static function listMappings(int $versionId, array $filters = [], int $page = 1, int $perPage = 50): array
    {
        $where = ['m.version_id = :v'];
        $params = ['v' => $versionId];
        if (!empty($filters['geo_level']) && in_array($filters['geo_level'], self::LEVELS, true)) {
            $where[] = 'm.geo_level = :lvl';
            $params['lvl'] = $filters['geo_level'];
        }
        if (!empty($filters['mapping_type']) && in_array($filters['mapping_type'], self::MAPPING_TYPES, true)) {
            $where[] = 'm.mapping_type = :mt';
            $params['mt'] = $filters['mapping_type'];
        }
        if (!empty($filters['approval_status']) && in_array($filters['approval_status'], self::APPROVAL_STATUSES, true)) {
            $where[] = 'm.approval_status = :as';
            $params['as'] = $filters['approval_status'];
        }
        foreach (['state_code', 'lga_code', 'ward_code'] as $codeFilter) {
            if (!empty($filters[$codeFilter])) {
                $where[] = "u.$codeFilter = :$codeFilter";
                $params[$codeFilter] = (string) $filters[$codeFilter];
            }
        }
        if (!empty($filters['search'])) {
            $where[] = '(u.official_code LIKE :q OR u.name LIKE :q)';
            $params['q'] = '%' . trim((string) $filters['search']) . '%';
        }
        $whereSql = implode(' AND ', $where);
        $total = (int) Database::fetchColumn(
            "SELECT COUNT(*) FROM inec_geo_unit_mappings m JOIN inec_geo_units u ON u.id = m.unit_id WHERE $whereSql",
            $params
        );
        $page = max(1, $page);
        $perPage = max(1, min(200, $perPage));
        $offset = ($page - 1) * $perPage;
        $rows = Database::fetchAll(
            "SELECT m.id, m.version_id, m.unit_id, m.geo_level, m.mapping_type, m.approval_status,
                    m.requires_approval, m.vts_state_id, m.vts_lga_id, m.vts_ward_id, m.vts_polling_unit_id,
                    m.vts_ids_json, m.evidence, m.approved_by, m.approved_at, m.created_at,
                    u.official_code, u.parent_official_code, u.name AS unit_name,
                    u.state_code, u.lga_code, u.ward_code, u.pu_code,
                    st.name AS vts_state_name, lg.name AS vts_lga_name,
                    wd.name AS vts_ward_name, pu.name AS vts_polling_unit_name, pu.code AS vts_polling_unit_code,
                    au.first_name AS approved_first_name, au.last_name AS approved_last_name
               FROM inec_geo_unit_mappings m
               JOIN inec_geo_units u ON u.id = m.unit_id
               LEFT JOIN states st ON st.id = m.vts_state_id
               LEFT JOIN lgas lg ON lg.id = m.vts_lga_id
               LEFT JOIN wards wd ON wd.id = m.vts_ward_id
               LEFT JOIN polling_units pu ON pu.id = m.vts_polling_unit_id
               LEFT JOIN users au ON au.id = m.approved_by
              WHERE $whereSql
              ORDER BY FIELD(m.approval_status, 'pending', 'rejected', 'approved', 'not_required'), m.geo_level, u.official_code
              LIMIT $perPage OFFSET $offset",
            $params
        ) ?: [];
        return [
            'rows' => $rows,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'pages' => (int) ceil($total / $perPage),
        ];
    }

    public static function listUnits(int $versionId, array $filters = [], int $page = 1, int $perPage = 100): array
    {
        $where = ['u.version_id = :v'];
        $params = ['v' => $versionId];
        if (!empty($filters['geo_level']) && in_array($filters['geo_level'], self::LEVELS, true)) {
            $where[] = 'u.geo_level = :lvl';
            $params['lvl'] = $filters['geo_level'];
        }
        foreach (['state_code', 'lga_code', 'ward_code'] as $codeFilter) {
            if (!empty($filters[$codeFilter])) {
                $where[] = "u.$codeFilter = :$codeFilter";
                $params[$codeFilter] = (string) $filters[$codeFilter];
            }
        }
        if (!empty($filters['search'])) {
            $where[] = '(u.official_code LIKE :q OR u.name LIKE :q)';
            $params['q'] = '%' . trim((string) $filters['search']) . '%';
        }
        $whereSql = implode(' AND ', $where);
        $total = (int) Database::fetchColumn("SELECT COUNT(*) FROM inec_geo_units u WHERE $whereSql", $params);
        $page = max(1, $page);
        $perPage = max(1, min(500, $perPage));
        $offset = ($page - 1) * $perPage;
        $rows = Database::fetchAll(
            "SELECT u.id, u.version_id, u.geo_level, u.official_code, u.parent_official_code, u.name,
                    u.state_code, u.lga_code, u.ward_code, u.pu_code, u.metadata_json,
                    m.mapping_type, m.approval_status, m.vts_state_id, m.vts_lga_id, m.vts_ward_id,
                    m.vts_polling_unit_id, m.evidence
               FROM inec_geo_units u
               LEFT JOIN inec_geo_unit_mappings m ON m.unit_id = u.id
              WHERE $whereSql
              ORDER BY u.geo_level, u.official_code
              LIMIT $perPage OFFSET $offset",
            $params
        ) ?: [];
        return [
            'rows' => $rows,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'pages' => (int) ceil($total / $perPage),
        ];
    }

    /** Compact payload for the read-only mobile Geography screen. */
    public static function mobileSummary(?int $year = null): array
    {
        $year = $year && $year > 0 ? $year : null;
        if ($year === null) {
            $years = self::availableYears();
            $year = $years[0] ?? null;
        }
        $summary = self::summary(null, $year);
        if (!$summary['available']) {
            return [
                'available' => false,
                'coverage_label' => self::COVERAGE_LABEL,
                'message' => $summary['message'],
            ];
        }
        $rec = $summary['reconciliation'];
        return [
            'available' => true,
            'coverage_label' => self::COVERAGE_LABEL,
            'election_year' => $summary['election_year'],
            'version_id' => $summary['version_id'],
            'status' => $summary['status'],
            'counts' => $summary['counts'],
            'mapping_counts' => $summary['mapping_counts'],
            'approval_summary' => $summary['approval_summary'],
            'requires_approval_total' => $summary['requires_approval_total'],
            'vts_live_counts' => $summary['vts_live_counts'],
            'reconciliation' => [
                'status' => $rec['status'] ?? 'not_available',
                'published_state_counts' => $rec['published_state_counts'] ?? null,
                'register_polling_units_mapped_exact' => $rec['live_vts']['register_polling_units_mapped_exact'] ?? 0,
                'register_polling_units_unresolved' => $rec['live_vts']['register_polling_units_unresolved'] ?? 0,
                'vts_only_polling_unit_codes' => $rec['live_vts']['vts_only_polling_unit_codes'] ?? 0,
                'unresolved_ward_groups_count' => $rec['unresolved_ward_groups_count'] ?? 0,
                'vts_only_lgas_count' => count($rec['live_vts']['vts_only_lgas'] ?? []),
            ],
            'notes' => 'Official historical geography only; never a registered-voter count.',
        ];
    }
}
