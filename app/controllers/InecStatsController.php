<?php

declare(strict_types=1);

namespace Vts\Controllers;

use Vts\Core\Auth;
use Vts\Core\Controller;
use Vts\Core\Database;
use Vts\Core\Request;
use Vts\Services\CsvService;
use Vts\Services\InecVoterStatsService;

class InecStatsController extends Controller
{
    public function index(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'auditor');
        $sources = Database::fetchAll(
            'SELECT s.*, u.first_name, u.last_name,
                    (SELECT COUNT(*) FROM inec_voter_statistics v WHERE v.source_id = s.id) AS stat_rows
               FROM inec_data_sources s
               LEFT JOIN users u ON u.id = s.created_by
              ORDER BY s.election_year DESC, s.created_at DESC');
        $recentImports = Database::fetchAll(
            "SELECT i.*, u.first_name, u.last_name
               FROM imports i LEFT JOIN users u ON u.id = i.imported_by
              WHERE i.type = 'inec_voter_stats'
              ORDER BY i.created_at DESC LIMIT 20");
        $years = InecVoterStatsService::electionYears();
        $this->render('geography/inec_stats', [
            'pageTitle' => 'INEC Voter Statistics',
            'pageSubtitle' => 'Official aggregate registered-voter data (provenance + verification required)',
            'sources' => $sources,
            'recentImports' => $recentImports,
            'years' => $years,
        ]);
    }

    public function storeSource(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager');
        $name = trim((string)Request::input('source_name'));
        $url = trim((string)Request::input('source_url'));
        $ref = trim((string)Request::input('source_ref'));
        $year = (int)Request::input('election_year');
        $type = trim((string)Request::input('source_type')) ?: 'inec_publication';
        $electionType = trim((string)Request::input('election_type')) ?: null;
        $publicationDate = trim((string)Request::input('publication_date')) ?: null;
        $version = trim((string)Request::input('version_label')) ?: null;
        $notes = trim((string)Request::input('notes')) ?: null;
        if ($name === '') { $this->errorJson('Source name is required.'); }
        if ($year < 1999 || $year > 2100) { $this->errorJson('A valid election year is required.'); }
        $id = Database::insert('inec_data_sources', [
            'source_name' => $name,
            'source_type' => $type,
            'source_url' => $url ?: null,
            'source_ref' => $ref ?: null,
            'publisher' => trim((string)Request::input('publisher')) ?: 'Independent National Electoral Commission (INEC)',
            'election_year' => $year,
            'election_type' => $electionType,
            'publication_date' => $publicationDate ?: null,
            'version_label' => $version,
            'verification_status' => 'pending',
            'notes' => $notes,
            'created_by' => Auth::id(),
        ]);
        $this->audit('inec_source_create', 'geography', 'inec_data_sources', $id, "Created INEC source: $name ($year)");
        $this->flash('success', 'INEC data source created (pending verification).');
        $this->redirect('geography/inec-stats');
    }

    public function verifySource(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager');
        $source = Database::fetch('SELECT * FROM inec_data_sources WHERE id=:id', ['id' => (int)$id]);
        if (!$source) { $this->errorJson('Source not found.', 404); }
        $status = (string)Request::input('verification_status', 'verified');
        if (!in_array($status, InecVoterStatsService::STATUSES, true)) { $this->errorJson('Invalid verification status.'); }
        Database::update('inec_data_sources', [
            'verification_status' => $status,
            'verified_by' => Auth::id(),
            'verified_at' => date('Y-m-d H:i:s'),
            'notes' => trim((string)Request::input('notes')) ?: ($source['notes'] ?? null),
        ], 'id = :id', ['id' => (int)$id]);
        if ($status === 'verified') {
            Database::run("UPDATE inec_voter_statistics SET verification_status='verified' WHERE source_id=:sid AND verification_status='pending'", ['sid' => (int)$id]);
        } elseif ($status === 'rejected') {
            Database::run("UPDATE inec_voter_statistics SET verification_status='rejected' WHERE source_id=:sid", ['sid' => (int)$id]);
        }
        $this->audit('inec_source_verify', 'geography', 'inec_data_sources', (int)$id, "Source verification set to $status");
        $this->flash('success', "Source marked as $status.");
        $this->redirect('geography/inec-stats');
    }

    public function previewImport(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager');
        $this->rateLimitImport();
        [$meta, $rows, $error] = $this->parseUpload();
        if ($error) { $this->errorJson($error); }
        $preview = self::buildPreview($rows, $meta);
        // Store preview in session for commit (avoids re-upload ambiguity).
        if (session_status() !== PHP_SESSION_ACTIVE) { \Vts\Core\Auth::startSession(); }
        $_SESSION['vts_inec_import_preview'] = [
            'meta' => $meta,
            'rows' => $preview['rows'], // normalized rows with resolution
            'summary' => $preview['summary'],
            'created_at' => time(),
        ];
        $this->audit('inec_import_preview', 'geography', 'imports', null, 'INEC stats import preview: ' . json_encode($preview['summary']));
        $this->successJson(['summary' => $preview['summary'], 'rows' => array_slice($preview['rows'], 0, 200), 'truncated' => count($preview['rows']) > 200], 'Preview ready. Review before commit.');
    }

    public function commitImport(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager');
        $this->rateLimitImport();
        if (session_status() !== PHP_SESSION_ACTIVE) { \Vts\Core\Auth::startSession(); }
        $preview = $_SESSION['vts_inec_import_preview'] ?? null;
        if (!$preview || empty($preview['rows']) || (time() - (int)($preview['created_at'] ?? 0)) > 3600) {
            $this->errorJson('No import preview found (or it expired). Please preview the file again.', 422);
        }
        $meta = $preview['meta'];
        $rows = $preview['rows'];
        $campaign = $this->primaryCampaign();
        $campaignId = $campaign ? (int)$campaign['id'] : 1;

        $importId = Database::insert('imports', [
            'campaign_id' => $campaignId,
            'type' => 'inec_voter_stats',
            'source_file' => $meta['source_file'] ?? null,
            'data_source' => $meta['source_name'] ?? null,
            'total_records' => count($rows),
            'imported_by' => Auth::id(),
            'status' => 'processing',
        ]);

        $summary = ['received' => count($rows), 'matched' => 0, 'imported' => 0, 'duplicates' => 0, 'invalid' => 0, 'unmatched' => 0, 'missing' => 0, 'exceptions' => 0];
        $errors = [];

        Database::transaction(function () use ($rows, &$meta, $importId, &$summary, &$errors) {
            // Preserve provenance even when the admin supplied source details
            // manually instead of registering a source first.
            if (empty($meta['source_id']) && !empty($meta['source_name'])) {
                $meta['source_id'] = (int) Database::insert('inec_data_sources', [
                    'source_name' => $meta['source_name'],
                    'source_type' => 'inec_publication',
                    'source_url' => $meta['source_url'] ?? null,
                    'publisher' => 'Independent National Electoral Commission (INEC)',
                    'election_year' => (int) $meta['election_year'],
                    'publication_date' => $meta['publication_date'] ?? null,
                    'verification_status' => 'pending',
                    'created_by' => Auth::id(),
                ]);
            }
            foreach ($rows as $i => $row) {
                $rowNo = $i + 2;
                $status = $row['_status'] ?? 'invalid';
                $reason = $row['_reason'] ?? null;
                $snapshot = $row['_snapshot'] ?? $row;
                try {
                    if ($status === 'invalid') { $summary['invalid']++; $summary['exceptions']++; $this->recordRow($importId, $rowNo, 'failed', $reason, $snapshot); continue; }
                    if ($status === 'unmatched') { $summary['unmatched']++; $summary['exceptions']++; $this->recordRow($importId, $rowNo, 'failed', $reason, $snapshot); continue; }
                    if ($status === 'duplicate') { $summary['duplicates']++; $summary['matched']++; $this->recordRow($importId, $rowNo, 'duplicate', $reason, $snapshot); continue; }
                    // matched / missing
                    $summary['matched']++;
                    if ($status === 'missing') { $summary['missing']++; }
                    $statId = InecVoterStatsService::recordStat([
                        'geo_level' => $row['geo_level'],
                        'state_id' => $row['state_id'] ?: null,
                        'lga_id' => $row['lga_id'] ?: null,
                        'ward_id' => $row['ward_id'] ?: null,
                        'polling_unit_id' => $row['polling_unit_id'] ?: null,
                        'election_year' => (int)$row['election_year'],
                        'registered_voters' => $row['registered_voters'],
                        'source_id' => $meta['source_id'] ?: null,
                        'import_id' => $importId,
                        'import_record_id' => null,
                        'verification_status' => $meta['verification_status'] ?? 'pending',
                        'is_official' => 1,
                        'is_current' => 1,
                        'superseded_by_id' => null,
                        'superseded_at' => null,
                        'source_document' => $meta['source_name'] ?? null,
                        'source_url' => $meta['source_url'] ?? null,
                        'publication_date' => $meta['publication_date'] ?: null,
                        'notes' => $row['_notes'] ?? null,
                        'created_by' => Auth::id(),
                    ]);
                    if (!empty($row['_mapping'])) {
                        InecVoterStatsService::recordMapping($row['_mapping']);
                    }
                    // update import_record with entity reference
                    $this->recordRow($importId, $rowNo, 'success', $status === 'missing' ? 'Imported as missing/pending (no registered_voter value).' : null, $snapshot + ['stat_id' => $statId]);
                    $summary['imported']++;
                } catch (\Throwable $e) {
                    $summary['exceptions']++;
                    $errors[] = "Row $rowNo: " . $e->getMessage();
                    $this->recordRow($importId, $rowNo, 'failed', $e->getMessage(), $snapshot);
                }
            }
        });

        Database::update('imports', [
            'successful' => $summary['imported'],
            'failed' => $summary['invalid'] + $summary['unmatched'] + count($errors),
            'duplicates' => $summary['duplicates'],
            'status' => 'completed',
            'error_log' => $errors ? implode("\n", array_slice($errors, 0, 100)) : null,
            'completed_at' => now_sql(),
        ], 'id = :id', ['id' => $importId]);

        unset($_SESSION['vts_inec_import_preview']);
        $this->audit('inec_import_commit', 'geography', 'imports', $importId, 'INEC stats import committed: ' . json_encode($summary));
        $this->successJson(['import_id' => $importId, 'summary' => $summary], 'INEC voter statistics import completed.');
    }

    // ------------------------------------------------------------------ API
    public function apiState(string $id): void { $this->apiScope('state', (int)$id); }
    public function apiLga(string $id): void { $this->apiScope('lga', (int)$id); }
    public function apiWard(string $id): void { $this->apiScope('ward', (int)$id); }
    public function apiPollingUnit(string $id): void { $this->apiScope('polling_unit', (int)$id); }

    private function apiScope(string $scope, int $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator', 'election_officer', 'field_agent', 'auditor');
        $year = (int)Request::input('election_year', 0);
        if ($year <= 0) {
            $years = InecVoterStatsService::electionYears();
            $year = $years[0] ?? (int)date('Y');
        }
        $agg = InecVoterStatsService::aggregateForScope($scope, $id, $year);
        $source = InecVoterStatsService::latestSourceForScope($scope, $id, $year);
        $coverage = InecVoterStatsService::coverageForScope($scope, $id, $year);
        $name = $this->scopeName($scope, $id);
        $this->successCachedJson([
            'scope' => $scope,
            'id' => $id,
            'name' => $name,
            'election_year' => $year,
            'registered_voters' => $agg['registered_voters'],
            'status' => $agg['status'],
            'verification_status' => $agg['status'] === 'verified' ? 'verified' : 'pending_or_missing',
            'total_polling_units' => $agg['total_polling_units'],
            'verified_records' => $agg['verified_records'],
            'pending_records' => $agg['pending_records'],
            'missing_records' => $agg['missing_records'],
            'unreported_polling_units' => $agg['unreported_polling_units'],
            'last_updated_at' => $agg['last_updated_at'],
            'source' => $source,
            'notes' => $agg['notes'],
            'coverage' => $coverage,
            'vts_record_count' => $coverage['vts_record_count'],
            'coverage_percent' => $coverage['coverage_percent'],
            'coverage_label' => $coverage['label'],
        ], 60);
    }

    public function apiCoverageState(string $id): void { $this->apiCoverage('state', (int)$id); }
    public function apiCoverageLga(string $id): void { $this->apiCoverage('lga', (int)$id); }
    public function apiCoverageWard(string $id): void { $this->apiCoverage('ward', (int)$id); }
    public function apiCoveragePollingUnit(string $id): void { $this->apiCoverage('polling_unit', (int)$id); }

    private function apiCoverage(string $scope, int $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator', 'election_officer', 'field_agent', 'auditor');
        $year = (int) Request::input('election_year', 0);
        if ($year <= 0) {
            $years = InecVoterStatsService::electionYears();
            $year = $years[0] ?? (int) date('Y');
        }
        $coverage = InecVoterStatsService::coverageForScope($scope, $id, $year);
        $this->successCachedJson([
            'scope' => $scope,
            'id' => $id,
            'name' => $this->scopeName($scope, $id),
            'election_year' => $year,
        ] + $coverage, 60);
    }

    public function apiPollingUnitDetail(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator', 'election_officer', 'field_agent', 'auditor');
        $year = (int)Request::input('election_year', 0);
        $pu = Database::fetch('SELECT pu.*, w.name AS ward_name, w.id AS ward_id, l.name AS lga_name, l.id AS lga_id, s.name AS state_name, s.id AS state_id
                                 FROM polling_units pu JOIN wards w ON w.id=pu.ward_id JOIN lgas l ON l.id=w.lga_id JOIN states s ON s.id=l.state_id
                                WHERE pu.id=:id LIMIT 1', ['id' => (int)$id]);
        if (!$pu) { $this->errorJson('Polling unit not found.', 404); }
        $params = ['pu' => (int)$id];
        $yearSql = '';
        if ($year > 0) { $yearSql = ' AND ivs.election_year = :y'; $params['y'] = $year; }
        $stats = Database::fetchAll(
            "SELECT ivs.*, src.source_name, src.source_url, src.source_ref, src.publisher, src.publication_date AS source_publication_date
               FROM inec_voter_statistics ivs
               LEFT JOIN inec_data_sources src ON src.id = ivs.source_id
              WHERE ivs.polling_unit_id = :pu AND ivs.geo_level='polling_unit' $yearSql
              ORDER BY ivs.election_year DESC, ivs.is_current DESC, ivs.id DESC", $params);
        $this->successCachedJson(['polling_unit' => $pu, 'statistics' => $stats, 'election_year' => $year ?: null], 60);
    }

    public function apiSources(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'auditor');
        $rows = Database::fetchAll('SELECT id, source_name, source_type, source_url, source_ref, publisher, election_year, election_type, publication_date, version_label, verification_status, verified_at, notes, created_at FROM inec_data_sources ORDER BY election_year DESC, created_at DESC');
        $this->successCachedJson($rows, 120);
    }

    public function apiYears(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'auditor', 'lga_coordinator', 'ward_coordinator', 'election_officer', 'field_agent');
        $this->successCachedJson(InecVoterStatsService::electionYears(), 300);
    }

    /** Read-only bootstrap payload for the mobile Geography navigator. */
    public function apiMobileBootstrap(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator', 'election_officer', 'field_agent');
        $this->successCachedJson([
            'read_only' => true,
            'years' => InecVoterStatsService::electionYears(),
            'states' => Database::fetchAll('SELECT id, name, code FROM states ORDER BY name'),
            'coverage_label' => InecVoterStatsService::COVERAGE_LABEL,
            'cache_seconds' => 300,
        ], 300);
    }

    /** Source/record summary used by the implementation report and admins. */
    public function apiSummary(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'auditor');
        $this->successCachedJson([
            'sources' => InecVoterStatsService::sourceSummary(),
            'years' => InecVoterStatsService::electionYears(),
            'imports' => Database::fetchAll(
                "SELECT id, source_file, data_source, total_records, successful, failed, duplicates, status, created_at
                   FROM imports WHERE type = 'inec_voter_stats' ORDER BY id DESC LIMIT 50"
            ),
        ], 60);
    }

    /** Per-row import report (paged). */
    public function apiImportReport(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'auditor');
        $importId = (int) $id;
        $import = Database::fetch("SELECT * FROM imports WHERE id = :id AND type = 'inec_voter_stats'", ['id' => $importId]);
        if (!$import) { $this->errorJson('INEC import not found.', 404); }
        $page = $this->paginate(
            'SELECT ir.row_number, ir.status, ir.reason, ir.data_snapshot, ir.created_at
               FROM import_records ir WHERE ir.import_id = :i ORDER BY ir.row_number',
            ['i' => $importId],
            'SELECT COUNT(*) FROM import_records WHERE import_id = :i',
            ['i' => $importId],
            100
        );
        $this->successJson([
            'import' => $import,
            'rows' => $page['rows'],
            'pagination' => ['total' => $page['total'], 'page' => $page['page'], 'per_page' => $page['perPage'], 'pages' => $page['pages']],
        ]);
    }

    // ------------------------------------------------------------------ helpers
    private function rateLimitImport(): void
    {
        \Vts\Core\RateLimit::hit('import:' . Auth::id(), config('security.rate_limit.import.max'), config('security.rate_limit.import.window'));
        if (\Vts\Core\RateLimit::exceeded('import:' . Auth::id(), config('security.rate_limit.import.max'))) {
            $this->errorJson('Too many imports. Please try again later.', 429);
        }
    }

    private function parseUpload(): array
    {
        $file = Request::file('file');
        $sourceId = (int)Request::input('source_id', 0);
        $source = $sourceId > 0 ? Database::fetch('SELECT * FROM inec_data_sources WHERE id=:id', ['id' => $sourceId]) : null;
        $electionYear = (int)Request::input('election_year', 0) ?: (int)($source['election_year'] ?? 0);
        $level = InecVoterStatsService::normalizeLevel((string)Request::input('geo_level', 'polling_unit'));
        $meta = [
            'source_id' => $source ? (int)$source['id'] : null,
            'source_name' => $source['source_name'] ?? trim((string)Request::input('source_name')) ?: null,
            'source_url' => $source['source_url'] ?? trim((string)Request::input('source_url')) ?: null,
            'publication_date' => $source['publication_date'] ?? (trim((string)Request::input('publication_date')) ?: null),
            'election_year' => $electionYear,
            'geo_level' => $level,
            'verification_status' => $source['verification_status'] ?? 'pending',
            'source_file' => $file['name'] ?? null,
        ];
        if (!in_array($level, InecVoterStatsService::LEVELS, true)) { return [$meta, [], 'Invalid geo_level. Use polling_unit, ward, lga, or state.']; }
        if ($electionYear < 1999 || $electionYear > 2100) { return [$meta, [], 'A valid election_year is required (or select a source with an election year).']; }

        // JSON payload (structured) support
        $jsonPayload = trim((string)Request::input('json_payload', ''));
        if ($jsonPayload !== '') {
            $decoded = json_decode($jsonPayload, true);
            if (!is_array($decoded)) { return [$meta, [], 'Invalid JSON payload.']; }
            $rows = isset($decoded['rows']) && is_array($decoded['rows']) ? $decoded['rows'] : $decoded;
            if (!is_array($rows)) { return [$meta, [], 'JSON payload must be an array of rows or {"rows":[...]}.']; }
            return [$meta, array_values($rows), null];
        }

        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return [$meta, [], 'Please upload a CSV/JSON file (or paste JSON payload).'];
        }
        $name = (string)($file['name'] ?? '');
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $content = (string)file_get_contents($file['tmp_name']);
        if ($ext === 'json') {
            $decoded = json_decode($content, true);
            if (!is_array($decoded)) { return [$meta, [], 'Invalid JSON file.']; }
            $rows = isset($decoded['rows']) && is_array($decoded['rows']) ? $decoded['rows'] : $decoded;
            return [$meta, array_values(is_array($rows) ? $rows : []), null];
        }
        if ($ext === 'xlsx') {
            try {
                [$headers, $rows] = CsvService::parseXlsx($content);
            } catch (\Throwable $e) {
                return [$meta, [], 'Could not read XLSX: ' . $e->getMessage()];
            }
            if (empty($rows)) { return [$meta, [], 'The workbook contains no data rows.']; }
            return [$meta, $rows, null];
        }
        if ($ext === 'xls') {
            return [$meta, [], 'Legacy binary XLS is not supported. Export the official INEC sheet as XLSX, CSV (UTF-8) or JSON and import again.'];
        }
        // default CSV
        [$headers, $rows] = CsvService::parse($content);
        if (empty($rows)) { return [$meta, [], 'The file contains no data rows.']; }
        return [$meta, $rows, null];
    }

    public static function buildPreview(array $rows, array $meta): array
    {
        $summary = ['received' => count($rows), 'matched' => 0, 'imported' => 0, 'duplicates' => 0, 'invalid' => 0, 'unmatched' => 0, 'missing' => 0, 'exceptions' => 0];
        $normalized = [];
        $seen = [];
        foreach ($rows as $row) {
            if (!is_array($row)) { $summary['invalid']++; $summary['exceptions']++; $normalized[] = ['_status'=>'invalid','_reason'=>'Row is not an object/map.','_snapshot'=>[]]; continue; }
            $level = InecVoterStatsService::normalizeLevel((string)($row['geo_level'] ?? $row['level'] ?? $meta['geo_level']));
            $year = (int)($row['election_year'] ?? $meta['election_year']);
            $value = InecVoterStatsService::parseRegisteredVoters($row['registered_voters'] ?? $row['registered_voter'] ?? $row['voters'] ?? $row['total_registered_voters'] ?? null);
            $snapshot = $row;
            $entry = [
                'geo_level' => $level,
                'election_year' => $year,
                'state_id' => null,'lga_id'=>null,'ward_id'=>null,'polling_unit_id'=>null,
                'registered_voters' => $value['value'],
                '_status' => 'matched',
                '_reason' => null,
                '_notes' => null,
                '_mapping' => null,
                '_snapshot' => $snapshot,
            ];

            if (!in_array($level, InecVoterStatsService::LEVELS, true)) { $entry['_status']='invalid'; $entry['_reason']='Invalid geo_level.'; $summary['invalid']++; $summary['exceptions']++; $normalized[]=$entry; continue; }
            if ($year < 1999 || $year > 2100) { $entry['_status']='invalid'; $entry['_reason']='Invalid election_year.'; $summary['invalid']++; $summary['exceptions']++; $normalized[]=$entry; continue; }
            if (!$value['ok']) { $entry['_status']='invalid'; $entry['_reason']=$value['error']; $summary['invalid']++; $summary['exceptions']++; $normalized[]=$entry; continue; }

            $geo = InecVoterStatsService::resolveGeo($row, $level);
            if (!empty($geo['error'])) {
                $entry['_status'] = 'unmatched';
                $entry['_reason'] = $geo['error'];
                $summary['unmatched']++; $summary['exceptions']++; $normalized[]=$entry; continue;
            }
            $entry['state_id'] = $geo['state_id']; $entry['lga_id']=$geo['lga_id']; $entry['ward_id']=$geo['ward_id']; $entry['polling_unit_id']=$geo['polling_unit_id'];

            $officialCode = trim((string) ($row['source_identifier'] ?? $row['official_id'] ?? $row['official_code'] ?? $row['inec_code'] ?? ''));
            if ($officialCode !== '' || !empty($row['mapping_status'])) {
                $mapping = [
                    'geo_level' => $level,
                    'source_identifier' => $officialCode ?: $geo['matched_by'],
                    'source_name' => trim((string) ($row['source_name'] ?? '')) ?: ($meta['source_name'] ?? null),
                    'normalized_name' => trim((string) ($row['normalized_name'] ?? '')) ?: null,
                    'mapping_status' => trim((string) ($row['mapping_status'] ?? 'mapped')),
                    'confidence_note' => trim((string) ($row['confidence_note'] ?? '')) ?: null,
                    'source_id' => $meta['source_id'] ?? null,
                    'election_year' => $year,
                    'state_id' => $entry['state_id'],
                    'lga_id' => $entry['lga_id'],
                    'ward_id' => $entry['ward_id'],
                    'polling_unit_id' => $entry['polling_unit_id'],
                    'created_by' => Auth::id(),
                ];
                if (!empty($row['mapped_ids_json'])) {
                    $mapping['mapped_ids_json'] = $row['mapped_ids_json'];
                }
                $entry['_mapping'] = $mapping;
            }

            $dedupeKey = InecVoterStatsService::geoKey($entry);
            if (isset($seen[$dedupeKey])) {
                $entry['_status']='duplicate'; $entry['_reason']='Duplicate row for same geography + election year in this upload.';
                $summary['duplicates']++; $summary['matched']++; $normalized[]=$entry; continue;
            }
            $seen[$dedupeKey] = true;

            $existing = InecVoterStatsService::findCurrent($year, $level, $entry);
            if ($existing && (string)($existing['registered_voters'] ?? '') === (string)($entry['registered_voters'] ?? '') && (int)($existing['source_id'] ?? 0) === (int)($meta['source_id'] ?? 0)) {
                $entry['_status']='duplicate'; $entry['_reason']='Identical current record already exists (no change).';
                $summary['duplicates']++; $summary['matched']++; $normalized[]=$entry; continue;
            }

            if ($entry['registered_voters'] === null) {
                $entry['_status'] = 'missing';
                $summary['missing']++;
            }
            $summary['matched']++;
            $normalized[] = $entry;
        }
        $summary['imported'] = 0; // only on commit
        return ['summary' => $summary, 'rows' => $normalized];
    }

    private function recordRow(int $importId, int $rowNumber, string $status, ?string $reason, array $snapshot): void
    {
        Database::insert('import_records', [
            'import_id' => $importId,
            'row_number' => $rowNumber,
            'status' => $status,
            'reason' => $reason,
            'data_snapshot' => json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
    }

    private function scopeName(string $scope, int $id): ?string
    {
        return match ($scope) {
            'state' => Database::fetchColumn('SELECT name FROM states WHERE id=:id', ['id'=>$id]),
            'lga' => Database::fetchColumn('SELECT name FROM lgas WHERE id=:id', ['id'=>$id]),
            'ward' => Database::fetchColumn('SELECT name FROM wards WHERE id=:id', ['id'=>$id]),
            'polling_unit' => Database::fetchColumn('SELECT name FROM polling_units WHERE id=:id', ['id'=>$id]),
            default => null,
        };
    }
}
