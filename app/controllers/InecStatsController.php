<?php

declare(strict_types=1);

namespace Vts\Controllers;

use Vts\Core\Auth;
use Vts\Core\Controller;
use Vts\Core\Database;
use Vts\Core\Request;
use Vts\Services\CsvService;
use Vts\Services\InecSourceArchive;
use Vts\Services\InecVoterStatsService;
use Vts\Services\InecSourceMonitorService;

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
        $selectedYear = (int)Request::input('election_year', 0) ?: ($years[0] ?? (int)date('Y'));
        $this->render('geography/inec_stats', [
            'pageTitle' => 'INEC Voter Statistics',
            'pageSubtitle' => 'Official aggregate registered-voter data (provenance + verification required)',
            'sources' => $sources,
            'recentImports' => $recentImports,
            'years' => $years,
            'selectedYear' => $selectedYear,
            'dashboard' => InecVoterStatsService::dashboardSummary($selectedYear),
            'zones' => InecVoterStatsService::zoneAggregation($selectedYear, 'any_current'),
            'comparison' => InecVoterStatsService::comparison(2023, 2027),
            'demographics' => InecVoterStatsService::demographics($selectedYear),
            'stateAnalytics' => InecVoterStatsService::stateAnalytics($selectedYear, 'any_current'),
            'mapData' => InecVoterStatsService::mapData($selectedYear, 'any_current'),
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
        if ($url !== '' && !preg_match('#^https?://#i', $url)) { $this->errorJson('Source URL must be an absolute http(s) URL.'); }
        if ($publicationDate !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $publicationDate)) { $this->errorJson('Publication date must use YYYY-MM-DD.'); }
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
        if (!in_array($status, ['verified', 'rejected'], true)) { $this->errorJson('verification_status must be verified or rejected.'); }
        if ($status === 'verified') {
            $check = InecVoterStatsService::canVerifySource($source);
            if (!$check['ok']) { $this->errorJson((string)$check['error'], 422); }
        }
        Database::update('inec_data_sources', [
            'verification_status' => $status,
            'verified_by' => Auth::id(),
            'verified_at' => date('Y-m-d H:i:s'),
            'notes' => trim((string)Request::input('notes')) ?: ($source['notes'] ?? null),
        ], 'id = :id', ['id' => (int)$id]);
        if ($status === 'verified') {
            // Explicit reviewer decision: promote the source's rows, including
            // previously rejected ones the reviewer has now accepted.
            Database::run("UPDATE inec_voter_statistics SET verification_status='verified' WHERE source_id=:sid AND verification_status <> 'verified'", ['sid' => (int)$id]);
        } elseif ($status === 'rejected') {
            Database::run("UPDATE inec_voter_statistics SET verification_status='rejected' WHERE source_id=:sid", ['sid' => (int)$id]);
        }
        $mirrored = InecVoterStatsService::syncPollingUnitMirrorForSource((int)$id);
        $this->audit('inec_source_verify', 'geography', 'inec_data_sources', (int)$id, "Source '{$source['source_name']}' verification set to $status; $mirrored polling-unit mirrors resynced");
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
        $reconciliation = self::previewReconciliation($preview['rows'], $meta);
        // Store preview in session for commit (avoids re-upload ambiguity).
        if (session_status() !== PHP_SESSION_ACTIVE) { \Vts\Core\Auth::startSession(); }
        $_SESSION['vts_inec_import_preview'] = [
            'meta' => $meta,
            'rows' => $preview['rows'], // normalized rows with resolution
            'summary' => $preview['summary'],
            'reconciliation' => $reconciliation,
            'created_at' => time(),
        ];
        $this->audit('inec_import_preview', 'geography', 'imports', null, 'INEC stats import preview: ' . json_encode($preview['summary']) . ' reconciliation=' . $reconciliation['status']);
        $this->successJson([
            'summary' => $preview['summary'],
            'reconciliation' => $reconciliation,
            'rows' => array_slice($preview['rows'], 0, 200),
            'truncated' => count($preview['rows']) > 200,
        ], 'Preview ready. Review before commit.');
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
        if ($rows === []) { $this->errorJson('The reviewed preview contains no rows.', 422); }

        $sourceId = (int)($meta['source_id'] ?? 0);
        if ($sourceId > 0) {
            $source = Database::fetch('SELECT id, verification_status FROM inec_data_sources WHERE id=:id', ['id' => $sourceId]);
            if (!$source) { $this->errorJson('The selected INEC source no longer exists.', 422); }
            if ($source['verification_status'] === 'rejected') {
                $this->errorJson('The selected source is rejected. Register or correct an official source before importing.', 422);
            }
        }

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

        try {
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
                        'checksum_sha256' => $meta['archive']['sha256'] ?? null,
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
                            'registered_voters_male' => $row['registered_voters_male'] ?? null,
                            'registered_voters_female' => $row['registered_voters_female'] ?? null,
                            'age_18_34' => $row['age_18_34'] ?? null,
                            'age_35_49' => $row['age_35_49'] ?? null,
                            'age_50_69' => $row['age_50_69'] ?? null,
                            'age_70_plus' => $row['age_70_plus'] ?? null,
                            'average_registered_voters_per_polling_unit' => $row['average_registered_voters_per_polling_unit'] ?? null,
                            'published_polling_units' => $row['published_polling_units'] ?? null,
                            'source_id' => $meta['source_id'] ?: null,
                            'import_id' => $importId,
                            'import_record_id' => null,
                            // Import never verifies. A reviewer must verify the
                            // source/rows explicitly after reviewing provenance.
                            'verification_status' => 'pending',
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
                        // Link the statistics row to its exact import record
                        // (row number + snapshot) for end-to-end traceability.
                        $recordId = $this->recordRow($importId, $rowNo, 'success', $status === 'missing' ? 'Imported as missing/pending (no registered_voter value).' : null, $snapshot + ['stat_id' => $statId]);
                        Database::update('inec_voter_statistics', ['import_record_id' => $recordId], 'id = :id', ['id' => $statId]);
                        $summary['imported']++;
                    } catch (\Throwable $e) {
                        $summary['exceptions']++;
                        $errors[] = "Row $rowNo: " . $e->getMessage();
                        $this->recordRow($importId, $rowNo, 'failed', $e->getMessage(), $snapshot);
                    }
                }

                if (!empty($meta['source_id']) && !empty($meta['archive'])) {
                    $this->attachArchiveToSource((int)$meta['source_id'], $meta['archive']);
                }
            });
        } catch (\Throwable $e) {
            Database::update('imports', [
                'status' => 'failed',
                'error_log' => $e->getMessage(),
                'completed_at' => now_sql(),
            ], 'id = :id', ['id' => $importId]);
            $this->errorJson('Import failed and was rolled back: ' . $e->getMessage(), 500);
        }

        Database::update('imports', [
            'successful' => $summary['imported'],
            'failed' => $summary['invalid'] + $summary['unmatched'] + count($errors),
            'duplicates' => $summary['duplicates'],
            'status' => 'completed',
            'error_log' => $errors ? implode("\n", array_slice($errors, 0, 100)) : null,
            'completed_at' => now_sql(),
        ], 'id = :id', ['id' => $importId]);

        $reconciliation = InecVoterStatsService::reconciliation((int)$meta['election_year']);

        unset($_SESSION['vts_inec_import_preview']);
        $this->audit('inec_import_commit', 'geography', 'imports', $importId, 'INEC stats import committed: ' . json_encode($summary) . ' reconciliation=' . $reconciliation['status']);
        $this->successJson([
            'import_id' => $importId,
            'summary' => $summary,
            'reconciliation' => [
                'status' => $reconciliation['status'],
                'national_polling_unit_rollup' => $reconciliation['national_polling_unit_rollup'],
                'conflicts' => $reconciliation['conflicts'],
            ],
        ], 'INEC voter statistics import completed (rows pending verification).');
    }

    // ------------------------------------------------------------------ API
    public function apiNational(): void { $this->apiScope('national', 0); }
    public function apiState(string $id): void { $this->apiScope('state', (int)$id); }
    public function apiLga(string $id): void { $this->apiScope('lga', (int)$id); }
    public function apiWard(string $id): void { $this->apiScope('ward', (int)$id); }
    public function apiPollingUnit(string $id): void { $this->apiScope('polling_unit', (int)$id); }

    private function apiScope(string $scope, int $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator', 'election_officer', 'field_agent', 'auditor');
        $year = $this->selectedYear();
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
            'basis' => $agg['basis'],
            'level_record' => $agg['level_record'] ?? null,
            'registered_voters_male' => $agg['level_record']['registered_voters_male'] ?? null,
            'registered_voters_female' => $agg['level_record']['registered_voters_female'] ?? null,
            'age_18_34' => $agg['level_record']['age_18_34'] ?? null,
            'age_35_49' => $agg['level_record']['age_35_49'] ?? null,
            'age_50_69' => $agg['level_record']['age_50_69'] ?? null,
            'age_70_plus' => $agg['level_record']['age_70_plus'] ?? null,
            'average_registered_voters_per_polling_unit' => $agg['level_record']['average_registered_voters_per_polling_unit'] ?? null,
            'published_polling_units' => $agg['level_record']['published_polling_units'] ?? null,
            'states_with_records' => $agg['states_with_records'] ?? null,
            'states_expected' => $agg['states_expected'] ?? null,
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

    /** National reconciliation summary (verified records only). */
    public function apiReconciliation(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator', 'election_officer', 'field_agent', 'auditor');
        $year = $this->selectedYear();
        $benchmark = (int)Request::input('benchmark', 0);
        $this->successCachedJson(
            InecVoterStatsService::reconciliation($year, $benchmark > 0 ? $benchmark : null),
            60
        );
    }

    /** CSV/XLSX export of verified current INEC records. */
    public function apiExport(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator', 'election_officer', 'field_agent', 'auditor');
        $year = $this->selectedYear();
        $format = strtolower(trim((string)Request::input('format', 'csv')));
        if (!in_array($format, ['csv', 'xlsx'], true)) {
            $this->errorJson('format must be csv or xlsx.');
        }

        $where = ["ivs.election_year = :y", 'ivs.is_current = 1', "ivs.verification_status = 'verified'"];
        $params = ['y' => $year];
        foreach (['state_id', 'lga_id', 'ward_id', 'polling_unit_id'] as $filter) {
            $value = (int)Request::input($filter, 0);
            if ($value > 0) {
                $where[] = "ivs.$filter = :$filter";
                $params[$filter] = $value;
            }
        }

        $rows = Database::fetchAll(
            "SELECT ivs.geo_level, s.name AS state_name, s.code AS state_code,
                    l.name AS lga_name, l.code AS lga_code,
                    w.name AS ward_name, w.code AS ward_code,
                    pu.name AS polling_unit_name, pu.code AS polling_unit_code,
                    ivs.election_year, ivs.registered_voters,
                    ivs.registered_voters_male, ivs.registered_voters_female,
                    ivs.age_18_34, ivs.age_35_49, ivs.age_50_69, ivs.age_70_plus,
                    ivs.average_registered_voters_per_polling_unit, ivs.published_polling_units,
                    src.source_name, src.source_url, src.source_ref,
                    ivs.verification_status, ivs.publication_date
               FROM inec_voter_statistics ivs
               LEFT JOIN states s ON s.id = ivs.state_id
               LEFT JOIN lgas l ON l.id = ivs.lga_id
               LEFT JOIN wards w ON w.id = ivs.ward_id
               LEFT JOIN polling_units pu ON pu.id = ivs.polling_unit_id
               LEFT JOIN inec_data_sources src ON src.id = ivs.source_id
              WHERE " . implode(' AND ', $where) . "
              ORDER BY s.name, l.name, w.name, pu.name, ivs.id",
            $params
        );
        if (!$rows) {
            $this->errorJson('No verified INEC records match these filters.', 404);
        }

        $headers = ['geo_level', 'state_name', 'state_code', 'lga_name', 'lga_code', 'ward_name', 'ward_code', 'polling_unit_name', 'polling_unit_code', 'election_year', 'registered_voters', 'registered_voters_male', 'registered_voters_female', 'age_18_34', 'age_35_49', 'age_50_69', 'age_70_plus', 'average_registered_voters_per_polling_unit', 'published_polling_units', 'source_name', 'source_url', 'source_ref', 'verification_status', 'publication_date'];
        try {
            $content = $format === 'xlsx' ? CsvService::toXlsx($rows, $headers) : CsvService::toCsv($rows, $headers);
        } catch (\Throwable $e) {
            $this->errorJson('Export failed: ' . $e->getMessage(), 500);
        }
        $filename = 'inec-registered-voters-' . $year . '-' . date('Ymd-His') . '.' . $format;
        $this->audit('inec_export', 'geography', 'inec_voter_statistics', null, 'Exported ' . count($rows) . " verified INEC rows as $format for $year");
        \Vts\Core\Response::download(
            $content,
            $filename,
            $format === 'xlsx'
                ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
                : 'text/csv; charset=utf-8'
        );
    }

    /** Roll back one completed import, restoring the rows it superseded. */
    public function rollbackImport(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager');
        try {
            $result = InecVoterStatsService::rollbackImport((int)$id, (int)Auth::id());
        } catch (\Throwable $e) {
            $this->errorJson($e->getMessage(), 422);
        }
        $this->flash('success', 'INEC import #' . (int)$id . ' rolled back (' . $result['removed'] . ' rows removed).');
        $this->redirect('geography/inec-stats');
    }

    public function apiCoverageState(string $id): void { $this->apiCoverage('state', (int)$id); }
    public function apiCoverageLga(string $id): void { $this->apiCoverage('lga', (int)$id); }
    public function apiCoverageWard(string $id): void { $this->apiCoverage('ward', (int)$id); }
    public function apiCoveragePollingUnit(string $id): void { $this->apiCoverage('polling_unit', (int)$id); }

    private function apiCoverage(string $scope, int $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator', 'election_officer', 'field_agent', 'auditor');
        $year = $this->selectedYear();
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
        $year = (int)Request::input('election_year', 0) ?: $this->selectedYear();
        $pu = Database::fetch('SELECT pu.*, w.name AS ward_name, w.id AS ward_id, l.name AS lga_name, l.id AS lga_id, s.name AS state_name, s.id AS state_id
                                 FROM polling_units pu JOIN wards w ON w.id=pu.ward_id JOIN lgas l ON l.id=w.lga_id JOIN states s ON s.id=l.state_id
                                WHERE pu.id=:id LIMIT 1', ['id' => (int)$id]);
        if (!$pu) { $this->errorJson('Polling unit not found.', 404); }
        $params = ['pu' => (int)$id];
        $yearSql = '';
        if ($year > 0) { $yearSql = ' AND ivs.election_year = :y'; $params['y'] = $year; }
        // Reviewers/auditors see full provenance history; field roles see only
        // verified current records so nothing unverified is exposed as official.
        $canReview = Auth::hasRole('super_admin', 'campaign_director', 'data_manager', 'auditor');
        $visibilitySql = $canReview ? '' : " AND ivs.verification_status = 'verified' AND ivs.is_current = 1";
        $stats = Database::fetchAll(
            "SELECT ivs.*, src.source_name, src.source_url, src.source_ref, src.publisher, src.publication_date AS source_publication_date
               FROM inec_voter_statistics ivs
               LEFT JOIN inec_data_sources src ON src.id = ivs.source_id
              WHERE ivs.polling_unit_id = :pu AND ivs.geo_level='polling_unit' $yearSql $visibilitySql
              ORDER BY ivs.election_year DESC, ivs.is_current DESC, ivs.id DESC", $params);
        $this->successCachedJson([
            'polling_unit' => $pu,
            'statistics' => $stats,
            'election_year' => $year ?: null,
            'history_visible' => $canReview,
        ], 60);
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

    /** Dashboard/source summary used by the UI and implementation reports. */
    public function apiSummary(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'auditor', 'lga_coordinator', 'ward_coordinator', 'election_officer', 'field_agent');
        $year = $this->selectedYear();
        $this->successCachedJson([
            'election_year' => $year,
            'dashboard' => InecVoterStatsService::dashboardSummary($year),
            'sources' => InecVoterStatsService::sourceSummary(),
            'years' => InecVoterStatsService::electionYears(),
            'zones' => InecVoterStatsService::zoneAggregation($year),
            'imports' => Auth::hasRole('super_admin', 'campaign_director', 'data_manager', 'auditor')
                ? Database::fetchAll(
                    "SELECT id, source_file, data_source, total_records, successful, failed, duplicates, status, created_at
                       FROM imports WHERE type = 'inec_voter_stats' ORDER BY id DESC LIMIT 50"
                )
                : [],
        ], 60);
    }

    public function apiZones(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator', 'election_officer', 'field_agent', 'auditor');
        $year = $this->selectedYear();
        $verification = trim((string) Request::input('verification', 'any_current'));
        if (!in_array($verification, ['verified','pending','any_current'], true)) { $verification = 'any_current'; }
        $payload = InecVoterStatsService::zoneAggregation($year, $verification);
        $payload['note'] = 'Zone totals are derived from current state records. Pending/unverified rows are labeled and must not be presented as official verified data.';
        $this->successCachedJson($payload, 60);
    }

    public function apiDemographics(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator', 'election_officer', 'field_agent', 'auditor');
        $year = $this->selectedYear();
        $this->successCachedJson(\Vts\Services\InecVoterStatsService::demographics($year), 120);
    }

    public function apiStateAnalytics(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator', 'election_officer', 'field_agent', 'auditor');
        $year = $this->selectedYear();
        $zone = trim((string)Request::input('zone', '')) ?: null;
        $q = trim((string)Request::input('q', '')) ?: null;
        $sort = trim((string)Request::input('sort', 'registered_voters')) ?: 'registered_voters';
        $dir = strtolower(trim((string)Request::input('dir', 'desc'))) === 'asc' ? 'asc' : 'desc';
        $payload = \Vts\Services\InecVoterStatsService::stateAnalytics($year, 'any_current', $zone, $q, $sort, $dir);
        $compareYear = (int)Request::input('compare_year', 0);
        if ($compareYear > 0) {
            $cmp = \Vts\Services\InecVoterStatsService::stateAnalytics($compareYear, 'any_current');
            $byId = [];
            foreach ($cmp['rows'] as $r) { $byId[(int)$r['state_id']] = $r; }
            foreach ($payload['rows'] as &$r) {
                $prev = $byId[(int)$r['state_id']]['registered_voters'] ?? null;
                $cur = $r['registered_voters'];
                $r['compare_year'] = $compareYear;
                $r['compare_registered_voters'] = $prev;
                $r['absolute_change'] = ($cur !== null && $prev !== null) ? ((int)$cur - (int)$prev) : null;
                $r['percentage_change'] = ($cur !== null && $prev !== null && (int)$prev > 0) ? round((((int)$cur - (int)$prev) / (int)$prev) * 100, 4) : null;
            }
            unset($r);
        }
        $this->successCachedJson($payload, 120);
    }

    public function apiMapData(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator', 'election_officer', 'field_agent', 'auditor');
        $year = $this->selectedYear();
        $this->successCachedJson(\Vts\Services\InecVoterStatsService::mapData($year, 'any_current'), 120);
    }

    public function apiStateRanking(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator', 'election_officer', 'field_agent', 'auditor');
        $year = $this->selectedYear();
        $rows = Database::fetchAll("SELECT s.id,s.name,s.code, ivs.registered_voters, ivs.verification_status, ivs.updated_at
            FROM inec_voter_statistics ivs JOIN states s ON s.id=ivs.state_id
            WHERE ivs.election_year=:y AND ivs.geo_level='state' AND ivs.is_current=1
            ORDER BY ivs.registered_voters DESC, s.name ASC", ['y'=>$year]) ?: [];
        $rank=0; $prev=null;
        foreach ($rows as &$r) { $rank++; $r['rank']=$rank; $r['is_verified'] = ($r['verification_status']==='verified'); }
        $this->successCachedJson(['election_year'=>$year,'rows'=>$rows,'note'=>'Pending/unverified rows are labeled and must not be presented as official verified data.'], 60);
    }

    public function apiComparison(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator', 'election_officer', 'field_agent', 'auditor');
        $yearsRaw = trim((string) Request::input('years', '2023,2027'));
        $parts = array_values(array_filter(array_map('intval', preg_split('/[^0-9]+/', $yearsRaw) ?: [])));
        $base = $parts[0] ?? 2023;
        $compare = $parts[1] ?? 2027;
        $this->successCachedJson(InecVoterStatsService::comparison($base, $compare), 60);
    }

    public function apiSourceStatus(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'auditor');
        try {
            $registry = Database::fetchAll('SELECT * FROM inec_source_registry ORDER BY election_year DESC, id DESC LIMIT 100') ?: [];
            $runs = Database::fetchAll('SELECT * FROM inec_sync_runs ORDER BY id DESC LIMIT 50') ?: [];
        } catch (\Throwable $e) {
            $registry = [];
            $runs = [];
        }
        $this->successCachedJson([
            'registry' => $registry,
            'runs' => $runs,
            'note' => 'Source registry/sync scaffolding only. No fictitious INEC endpoint is configured. Official 2027 aggregate dataset remains unverified until primary source is captured.',
        ], 30);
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
            'archive' => null,
        ];
        if (!in_array($level, InecVoterStatsService::LEVELS, true)) { return [$meta, [], 'Invalid geo_level. Use polling_unit, ward, lga, or state.']; }
        if ($electionYear < 1999 || $electionYear > 2100) { return [$meta, [], 'A valid election_year is required (or select a source with an election year).']; }

        // JSON payload (structured) support
        $jsonPayload = trim((string)Request::input('json_payload', ''));
        if ($jsonPayload !== '') {
            try {
                $meta['archive'] = InecSourceArchive::store(
                    $jsonPayload,
                    'inec-payload-' . date('Ymd-His') . '.json',
                    ['format' => 'json', 'election_year' => $electionYear, 'geo_level' => $level, 'submitted_via' => 'json_payload']
                );
                $meta['checksum_sha256'] = $meta['archive']['sha256'];
                $rows = CsvService::parseJson($jsonPayload);
            } catch (\Throwable $e) {
                return [$meta, [], 'Invalid JSON payload: ' . $e->getMessage()];
            }
            return [$meta, $rows, null];
        }

        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return [$meta, [], 'Please upload a CSV/XLSX/JSON file (or paste JSON payload).'];
        }
        $name = (string)($file['name'] ?? '');
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $content = (string)file_get_contents($file['tmp_name']);
        if ($content === '') {
            return [$meta, [], 'The uploaded file is empty.'];
        }
        // Preserve the original bytes before any parsing/transformation.
        try {
            $meta['archive'] = InecSourceArchive::store($content, $name, [
                'format' => $ext,
                'election_year' => $electionYear,
                'geo_level' => $level,
                'submitted_via' => 'upload',
            ]);
            $meta['checksum_sha256'] = $meta['archive']['sha256'];
        } catch (\Throwable $e) {
            return [$meta, [], 'Could not archive the source file: ' . $e->getMessage()];
        }
        if ($ext === 'json') {
            try {
                $rows = CsvService::parseJson($content);
            } catch (\Throwable $e) {
                return [$meta, [], 'Invalid JSON file: ' . $e->getMessage()];
            }
            return [$meta, $rows, null];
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
            $male = InecVoterStatsService::parseRegisteredVoters($row['registered_voters_male'] ?? $row['male_registered_voters'] ?? $row['male'] ?? null);
            $female = InecVoterStatsService::parseRegisteredVoters($row['registered_voters_female'] ?? $row['female_registered_voters'] ?? $row['female'] ?? null);
            $publishedPus = InecVoterStatsService::parseRegisteredVoters($row['published_polling_units'] ?? $row['polling_unit_count'] ?? null);
            $age1834 = InecVoterStatsService::parseRegisteredVoters($row['age_18_34'] ?? $row['age_18-34'] ?? $row['age18_34'] ?? null);
            $age3549 = InecVoterStatsService::parseRegisteredVoters($row['age_35_49'] ?? $row['age_35-49'] ?? $row['age35_49'] ?? null);
            $age5069 = InecVoterStatsService::parseRegisteredVoters($row['age_50_69'] ?? $row['age_50-69'] ?? $row['age50_69'] ?? null);
            $age70plus = InecVoterStatsService::parseRegisteredVoters($row['age_70_plus'] ?? $row['age_70+'] ?? $row['age70_plus'] ?? null);
            $averageRaw = $row['average_registered_voters_per_polling_unit'] ?? $row['average_voters_per_polling_unit'] ?? $row['average_per_polling_unit'] ?? null;
            $average = null;
            $averageError = null;
            if ($averageRaw !== null && trim((string)$averageRaw) !== '') {
                $averageNormalized = str_replace([',', ' '], '', trim((string)$averageRaw));
                if (!is_numeric($averageNormalized) || (float)$averageNormalized < 0) {
                    $averageError = 'average_registered_voters_per_polling_unit must be a non-negative number or blank.';
                } else {
                    $average = round((float)$averageNormalized, 2);
                }
            }
            $snapshot = $row;
            $notesRaw = trim((string)($row['notes'] ?? $row['source_notes'] ?? ''));
            $entry = [
                'geo_level' => $level,
                'election_year' => $year,
                'state_id' => null,'lga_id'=>null,'ward_id'=>null,'polling_unit_id'=>null,
                'registered_voters' => $value['value'],
                'registered_voters_male' => $male['value'],
                'registered_voters_female' => $female['value'],
                'age_18_34' => $age1834['value'],
                'age_35_49' => $age3549['value'],
                'age_50_69' => $age5069['value'],
                'age_70_plus' => $age70plus['value'],
                'average_registered_voters_per_polling_unit' => $average,
                'published_polling_units' => $publishedPus['value'],
                '_status' => 'matched',
                '_reason' => null,
                '_notes' => $notesRaw !== '' ? mb_substr($notesRaw, 0, 500) : null,
                '_mapping' => null,
                '_snapshot' => $snapshot,
            ];

            if (!in_array($level, InecVoterStatsService::LEVELS, true)) { $entry['_status']='invalid'; $entry['_reason']='Invalid geo_level.'; $summary['invalid']++; $summary['exceptions']++; $normalized[]=$entry; continue; }
            if ($year < 1999 || $year > 2100) { $entry['_status']='invalid'; $entry['_reason']='Invalid election_year.'; $summary['invalid']++; $summary['exceptions']++; $normalized[]=$entry; continue; }
            if (!$value['ok']) { $entry['_status']='invalid'; $entry['_reason']=$value['error']; $summary['invalid']++; $summary['exceptions']++; $normalized[]=$entry; continue; }
            if (!$male['ok'] || !$female['ok']) {
                $entry['_status']='invalid'; $entry['_reason']=$male['error'] ?? $female['error']; $summary['invalid']++; $summary['exceptions']++; $normalized[]=$entry; continue;
            }
            if (!$age1834['ok'] || !$age3549['ok'] || !$age5069['ok'] || !$age70plus['ok']) {
                $entry['_status']='invalid'; $entry['_reason']=$age1834['error'] ?? $age3549['error'] ?? $age5069['error'] ?? $age70plus['error']; $summary['invalid']++; $summary['exceptions']++; $normalized[]=$entry; continue;
            }
            if (!$publishedPus['ok']) {
                $entry['_status']='invalid'; $entry['_reason']=$publishedPus['error']; $summary['invalid']++; $summary['exceptions']++; $normalized[]=$entry; continue;
            }
            if ($averageError !== null) {
                $entry['_status']='invalid'; $entry['_reason']=$averageError; $summary['invalid']++; $summary['exceptions']++; $normalized[]=$entry; continue;
            }
            $ageGender = InecVoterStatsService::validateAgeAndGender($entry);
            if (!$ageGender['ok']) {
                $entry['_status']='invalid'; $entry['_reason']=implode(' ', $ageGender['issues']); $summary['invalid']++; $summary['exceptions']++; $normalized[]=$entry; continue;
            }
            if ($entry['published_polling_units'] !== null && (int)$entry['published_polling_units'] <= 0) {
                $entry['_status']='invalid'; $entry['_reason']='published_polling_units must be greater than zero when provided.'; $summary['invalid']++; $summary['exceptions']++; $normalized[]=$entry; continue;
            }

            $geo = InecVoterStatsService::resolveGeo($row, $level);
            if (!empty($geo['error'])) {
                $entry['_status'] = 'unmatched';
                $entry['_reason'] = $geo['error'];
                $summary['unmatched']++; $summary['exceptions']++; $normalized[]=$entry; continue;
            }
            $entry['state_id'] = $geo['state_id']; $entry['lga_id']=$geo['lga_id']; $entry['ward_id']=$geo['ward_id']; $entry['polling_unit_id']=$geo['polling_unit_id'];

            $officialCode = trim((string) ($row['polling_unit_code'] ?? $row['pu_code'] ?? $row['source_identifier'] ?? $row['official_id'] ?? $row['official_code'] ?? $row['inec_code'] ?? ''));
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
            if ($existing && (string)($existing['registered_voters'] ?? '') === (string)($entry['registered_voters'] ?? '')) {
                $sameSource = (int)($existing['source_id'] ?? 0) === (int)($meta['source_id'] ?? 0);
                $entry['_status']='duplicate';
                $entry['_reason']=$sameSource
                    ? 'Identical current record already exists (no change).'
                    : 'Identical current value already exists from another source (no change).';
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

    private function recordRow(int $importId, int $rowNumber, string $status, ?string $reason, array $snapshot): int
    {
        return Database::insert('import_records', [
            'import_id' => $importId,
            'row_number' => $rowNumber,
            'status' => $status,
            'reason' => $reason,
            'data_snapshot' => json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
    }

    private function selectedYear(): int
    {
        $year = (int)Request::input('election_year', 0);
        if ($year > 0) { return $year; }
        $years = InecVoterStatsService::electionYears();
        return $years[0] ?? (int)date('Y');
    }

    /**
     * Compare previewed values per state with already-verified state totals.
     * This is advisory only: it never changes the incoming figures.
     */
    public static function previewReconciliation(array $rows, array $meta): array
    {
        $year = (int)($meta['election_year'] ?? 0);
        $byState = [];
        $nationalPreview = null;
        $nationalMale = null;
        $nationalFemale = null;
        $counts = [
            'rows' => 0,
            'with_value' => 0,
            'missing_value' => 0,
            'without_state' => 0,
            'national_rows' => 0,
            'duplicate_rows' => 0,
        ];
        foreach ($rows as $row) {
            $status = $row['_status'] ?? 'invalid';
            if ($status === 'duplicate') { $counts['duplicate_rows']++; continue; }
            if (!in_array($status, ['matched', 'missing'], true)) { continue; }
            $counts['rows']++;
            if (($row['geo_level'] ?? '') === 'national') {
                $counts['national_rows']++;
                if ($row['registered_voters'] === null) {
                    $counts['missing_value']++;
                } else {
                    $counts['with_value']++;
                    $nationalPreview = ($nationalPreview ?? 0) + (int)$row['registered_voters'];
                    if (($row['registered_voters_male'] ?? null) !== null) {
                        $nationalMale = ($nationalMale ?? 0) + (int)$row['registered_voters_male'];
                    }
                    if (($row['registered_voters_female'] ?? null) !== null) {
                        $nationalFemale = ($nationalFemale ?? 0) + (int)$row['registered_voters_female'];
                    }
                }
                continue;
            }
            if (empty($row['state_id'])) { $counts['without_state']++; continue; }
            if ($row['registered_voters'] === null) { $counts['missing_value']++; continue; }
            $counts['with_value']++;
            $sid = (int)$row['state_id'];
            $byState[$sid] = ($byState[$sid] ?? 0) + (int)$row['registered_voters'];
        }

        $allStates = Database::fetchAll('SELECT id, name FROM states ORDER BY name') ?: [];
        $expectedStates = count($allStates);
        $missingPreviewStates = [];
        foreach ($allStates as $state) {
            if (!array_key_exists((int)$state['id'], $byState)) {
                $missingPreviewStates[] = (string)$state['name'];
            }
        }

        $published = [];
        if ($year > 0) {
            foreach (Database::fetchAll(
                "SELECT state_id, registered_voters FROM inec_voter_statistics
                  WHERE geo_level='state' AND election_year=:y AND is_current=1
                    AND verification_status='verified' AND registered_voters IS NOT NULL",
                ['y' => $year]
            ) ?: [] as $record) {
                if ($record['state_id'] !== null) {
                    $published[(int)$record['state_id']] = (int)$record['registered_voters'];
                }
            }
        }

        $conflicts = [];
        foreach ($byState as $sid => $sum) {
            if (array_key_exists($sid, $published) && $published[$sid] !== $sum) {
                $conflicts[] = [
                    'state_id' => $sid,
                    'state' => (string)(Database::fetchColumn('SELECT name FROM states WHERE id=:id', ['id' => $sid]) ?: $sid),
                    'published_state_total' => $published[$sid],
                    'preview_total' => $sum,
                    'difference' => $published[$sid] - $sum,
                ];
            }
        }

        $publishedNational = null;
        if ($year > 0) {
            $nationalRecord = InecVoterStatsService::levelRecordForScope('national', 0, $year);
            if ($nationalRecord && $nationalRecord['registered_voters'] !== null) {
                $publishedNational = (int)$nationalRecord['registered_voters'];
            }
        }
        $nationalDifference = ($publishedNational !== null && $nationalPreview !== null) ? $publishedNational - $nationalPreview : null;
        if ($nationalDifference !== null && $nationalDifference !== 0) {
            $conflicts[] = [
                'level' => 'national',
                'published_national_total' => $publishedNational,
                'preview_total' => $nationalPreview,
                'difference' => $nationalDifference,
            ];
        }

        $previewStateSum = $byState !== [] ? array_sum($byState) : null;
        $previewStateCount = count($byState);
        $stateSumDifference = ($nationalPreview !== null && $previewStateSum !== null)
            ? $nationalPreview - $previewStateSum : null;
        if ($stateSumDifference !== null && $stateSumDifference !== 0) {
            $conflicts[] = [
                'level' => 'preview_national_vs_states',
                'published_national_total' => $nationalPreview,
                'preview_total' => $previewStateSum,
                'difference' => $stateSumDifference,
            ];
        }
        $previewGenderTotal = ($nationalMale !== null && $nationalFemale !== null) ? $nationalMale + $nationalFemale : null;
        $previewGenderMatches = ($previewGenderTotal !== null && $nationalPreview !== null)
            ? $previewGenderTotal === $nationalPreview : null;
        if ($previewGenderMatches === false) {
            $conflicts[] = [
                'level' => 'preview_national_gender',
                'published_national_total' => $nationalPreview,
                'preview_total' => $previewGenderTotal,
                'difference' => $nationalPreview - $previewGenderTotal,
            ];
        }

        $covered = count(array_intersect_key($byState, $published));
        $internalConsistent = $stateSumDifference === null || $stateSumDifference === 0;
        $allStatesWithNational = $previewStateCount === $expectedStates && $expectedStates > 0 && $nationalPreview !== null;
        if ($counts['rows'] === 0) {
            $status = 'no_rows';
        } elseif ($conflicts !== []) {
            $status = 'conflict';
        } elseif ($byState === []) {
            $status = 'no_comparable_values';
        } elseif ($internalConsistent && $counts['duplicate_rows'] === 0
            && ($allStatesWithNational || ($covered === count($byState) && $published !== []))) {
            $status = 'consistent';
        } else {
            $status = 'partial';
        }

        return [
            'status' => $status,
            'election_year' => $year ?: null,
            'preview_state_total' => $previewStateSum,
            'preview_states' => $previewStateCount,
            'states_expected' => $expectedStates,
            'states_missing_from_preview' => $missingPreviewStates,
            'national_preview_total' => $nationalPreview,
            'national_preview_male' => $nationalMale,
            'national_preview_female' => $nationalFemale,
            'national_preview_gender_total' => $previewGenderTotal,
            'national_preview_gender_matches' => $previewGenderMatches,
            'state_sum_difference_from_national' => $stateSumDifference,
            'national_published_total' => $publishedNational,
            'national_difference' => $nationalDifference,
            'states_with_preview_values' => $previewStateCount,
            'states_with_published_totals' => count($published),
            'conflicts' => $conflicts,
            'counts' => $counts,
            'note' => 'Advisory comparison only; incoming figures are never adjusted to match published totals.',
        ];
    }

    /** Attach archiving/provenance metadata to an existing source row. */
    private function attachArchiveToSource(int $sourceId, array $archive): void
    {
        $row = Database::fetch('SELECT metadata_json, checksum_sha256, retrieved_at FROM inec_data_sources WHERE id=:id', ['id' => $sourceId]);
        if (!$row) { return; }
        $metadata = json_decode((string)($row['metadata_json'] ?? ''), true);
        if (!is_array($metadata)) { $metadata = []; }

        $archives = [];
        foreach (is_array($metadata['archives'] ?? null) ? $metadata['archives'] : [] as $entry) {
            if (is_array($entry) && !empty($entry['sha256'])) {
                $archives[(string)$entry['sha256']] = $entry;
            }
        }
        $archives[(string)$archive['sha256']] = [
            'sha256' => $archive['sha256'],
            'original_filename' => $archive['original_filename'],
            'stored_path' => $archive['stored_path'],
            'sidecar_path' => $archive['sidecar_path'] ?? null,
            'size' => $archive['size'],
            'archived_at' => $archive['archived_at'],
            'format' => $archive['format'] ?? null,
            'geo_level' => $archive['geo_level'] ?? null,
        ];
        $metadata['archives'] = array_values($archives);

        Database::update('inec_data_sources', [
            'metadata_json' => json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'checksum_sha256' => $row['checksum_sha256'] ?: $archive['sha256'],
            'retrieved_at' => $row['retrieved_at'] ?: date('Y-m-d H:i:s'),
        ], 'id=:id', ['id' => $sourceId]);
    }

    // ------------------------------------------------------------------ Source registry / monitoring (VTS-INEC.4.2)
    public function sourceRegistry(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'auditor');
        $sources = Database::fetchAll('SELECT r.*, u.first_name, u.last_name FROM inec_source_registry r LEFT JOIN users u ON u.id=r.created_by ORDER BY r.election_year DESC, r.id DESC');
        $runs = Database::fetchAll('SELECT sr.*, r.name AS registry_name FROM inec_sync_runs sr LEFT JOIN inec_source_registry r ON r.id=sr.registry_id ORDER BY sr.id DESC LIMIT 50');
        $this->render('geography/inec_source_registry', [
            'pageTitle' => 'INEC Source Registry & Monitoring',
            'pageSubtitle' => 'Official INEC source registration, connection tests, and monitored retrieval (no auto-publish)',
            'sources' => $sources,
            'runs' => $runs,
            'allowedHosts' => InecSourceMonitorService::ALLOWED_HOSTS,
        ]);
    }

    public function saveRegistrySource(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager');
        $id = (int)Request::input('id', 0);
        $name = trim((string)Request::input('name'));
        $url = trim((string)Request::input('url'));
        $kind = trim((string)Request::input('source_kind', 'official_page')) ?: 'official_page';
        $year = Request::input('election_year') !== '' && Request::input('election_year') !== null ? (int)Request::input('election_year') : null;
        $enabled = (int)Request::input('is_enabled', 1) === 1 ? 1 : 0;
        $notes = trim((string)Request::input('notes')) ?: null;
        $freq = trim((string)Request::input('monitoring_frequency', 'daily')) ?: 'daily';
        if ($name === '') { $this->errorJson('Source name is required.'); }
        $v = InecSourceMonitorService::validateUrl($url);
        if (!$v['ok']) { $this->errorJson('URL rejected: ' . ($v['error'] ?? 'invalid')); }
        $meta = ['publisher' => trim((string)Request::input('publisher', 'Independent National Electoral Commission (INEC)')), 'source_category' => trim((string)Request::input('source_category', 'publication_page')), 'dataset_type' => trim((string)Request::input('dataset_type', 'registered_voter_statistics')), 'expected_format' => trim((string)Request::input('expected_format', 'html/pdf/csv/xlsx/json')), 'monitoring_frequency' => $freq, 'description' => trim((string)Request::input('description', ''))];
        $payload = [
            'name' => $name,
            'source_kind' => $kind,
            'url' => $v['normalized_url'],
            'election_year' => $year,
            'is_enabled' => $enabled,
            'allow_auto_sync' => 0, // never auto-publish/import
            'verification_status' => 'pending',
            'notes' => $notes,
            'metadata_json' => json_encode($meta, JSON_UNESCAPED_SLASHES),
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        if ($id > 0) {
            Database::update('inec_source_registry', $payload, 'id = :id', ['id' => $id]);
            $this->audit('inec_source_registry_update', 'geography', 'inec_source_registry', $id, "Updated INEC registry source: $name");
        } else {
            $payload['created_by'] = Auth::id();
            $payload['created_at'] = date('Y-m-d H:i:s');
            $id = (int)Database::insert('inec_source_registry', $payload);
            $this->audit('inec_source_registry_create', 'geography', 'inec_source_registry', $id, "Created INEC registry source: $name");
        }
        $this->flash('success', 'Source registry entry saved (pending verification, no auto-publish).');
        $this->redirect('geography/inec-sources/registry');
    }

    public function toggleRegistrySource(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager');
        $row = Database::fetch('SELECT id,is_enabled,name FROM inec_source_registry WHERE id=:id', ['id' => (int)$id]);
        if (!$row) { $this->errorJson('Registry source not found.', 404); }
        $new = ((int)$row['is_enabled'] === 1) ? 0 : 1;
        Database::update('inec_source_registry', ['is_enabled' => $new, 'updated_at' => date('Y-m-d H:i:s')], 'id=:id', ['id' => (int)$id]);
        $this->audit('inec_source_registry_toggle', 'geography', 'inec_source_registry', (int)$id, 'Registry source ' . ($new ? 'enabled' : 'disabled') . ': ' . $row['name']);
        $this->flash('success', 'Registry source ' . ($new ? 'enabled' : 'disabled') . '.');
        $this->redirect('geography/inec-sources/registry');
    }

    public function testRegistrySource(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'auditor');
        $row = Database::fetch('SELECT * FROM inec_source_registry WHERE id=:id', ['id' => (int)$id]);
        if (!$row) { $this->errorJson('Registry source not found.', 404); }
        $result = InecSourceMonitorService::testConnection((string)$row['url']);
        $this->audit('inec_source_registry_test', 'geography', 'inec_source_registry', (int)$id, 'Connection test: ' . ($result['ok'] ? 'ok' : 'failed') . ' ' . ($result['http_status'] ?? ''));
        $this->successJson($result, $result['ok'] ? 'Connection test completed.' : 'Connection test failed.');
    }

    public function checkRegistrySource(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager');
        $row = Database::fetch('SELECT * FROM inec_source_registry WHERE id=:id', ['id' => (int)$id]);
        if (!$row) { $this->errorJson('Registry source not found.', 404); }
        $result = InecSourceMonitorService::checkRegistrySource((int)$id, Auth::id(), 'manual');
        $this->audit('inec_source_registry_check', 'geography', 'inec_source_registry', (int)$id, 'Source check: ' . ($result['status'] ?? 'unknown'));
        $this->successJson($result, ($result['ok'] ?? false) ? 'Source checked.' : 'Source check completed with issues.');
    }

    public function downloadRegistryCandidate(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager');
        $row = Database::fetch('SELECT * FROM inec_source_registry WHERE id=:id', ['id' => (int)$id]);
        if (!$row) { $this->errorJson('Registry source not found.', 404); }
        $url = trim((string)Request::input('url'));
        $v = InecSourceMonitorService::isAllowedDownloadUrl($url);
        if (!$v['ok']) { $this->errorJson('Download URL rejected: ' . ($v['error'] ?? 'invalid')); }
        $result = InecSourceMonitorService::downloadCandidateForRegistry((int)$id, $v['normalized_url'], Auth::id());
        $this->audit('inec_source_registry_download', 'geography', 'inec_source_registry', (int)$id, 'Candidate download: ' . (($result['ok'] ?? false) ? 'ok' : 'failed') . ' ' . ($result['sha256'] ?? ''));
        if (!($result['ok'] ?? false)) { $this->errorJson('Download failed: ' . ($result['error'] ?? 'unknown')); }
        // Do not expose internal filesystem paths.
        unset($result['staging_path']);
        if (isset($result['archive']['stored_path'])) $result['archive']['stored_path'] = '[private]';
        if (isset($result['archive']['sidecar_path'])) $result['archive']['sidecar_path'] = '[private]';
        $this->successJson($result, 'File downloaded to private staging/archive. No automatic import/verification/publication performed.');
    }

    public function registryRuns(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'auditor');
        $runs = Database::fetchAll('SELECT id,registry_id,run_type,status,request_url,http_status,etag,last_modified,checksum_sha256,file_size_bytes,started_at,finished_at,error_message,metadata_json FROM inec_sync_runs WHERE registry_id=:id ORDER BY id DESC LIMIT 100', ['id' => (int)$id]);
        $this->successJson(['runs' => $runs]);
    }

    public function apiRegistry(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'auditor');
        $rows = Database::fetchAll('SELECT * FROM inec_source_registry ORDER BY election_year DESC, id DESC LIMIT 200') ?: [];
        $this->successJson(['registry' => $rows]);
    }

    public function seedRegistry(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager');
        $seeds = [
            ['name' => 'INEC Homepage (official publication monitor)', 'url' => 'https://www.inecnigeria.org/', 'source_kind' => 'official_page', 'election_year' => 2027, 'notes' => 'Official INEC homepage. Publication-monitoring source only; not a confirmed 2027 register download endpoint.'],
            ['name' => 'INEC PVC Statistics Page (official monitor)', 'url' => 'https://inecnigeria.org/statistics/pvc', 'source_kind' => 'official_page', 'election_year' => 2027, 'notes' => 'Official PVC statistics page. PVC collection stats are not registered-voter totals. Monitoring only.'],
            ['name' => 'INEC 2027 General Elections Update (official publication monitor)', 'url' => 'https://www.inecnigeria.org/elections/2027-general-elections-update', 'source_kind' => 'official_page', 'election_year' => 2027, 'notes' => 'Official 2027 election update page. Publication-monitoring source only; no confirmed aggregate download endpoint.'],
        ];
        $created = 0;
        foreach ($seeds as $s) {
            $v = InecSourceMonitorService::validateUrl($s['url']);
            if (!$v['ok']) continue;
            $exists = Database::fetch('SELECT id FROM inec_source_registry WHERE url = :u AND (election_year <=> :y)', ['u' => $v['normalized_url'], 'y' => $s['election_year']]);
            if ($exists) continue;
            Database::insert('inec_source_registry', [
                'name' => $s['name'],
                'source_kind' => $s['source_kind'],
                'url' => $v['normalized_url'],
                'election_year' => $s['election_year'],
                'is_enabled' => 1,
                'allow_auto_sync' => 0,
                'verification_status' => 'pending',
                'notes' => $s['notes'],
                'metadata_json' => json_encode(['publisher' => 'Independent National Electoral Commission (INEC)', 'source_category' => 'publication_page', 'dataset_type' => 'registered_voter_statistics', 'expected_format' => 'html/pdf/csv/xlsx/json', 'monitoring_frequency' => 'daily', 'seeded' => true], JSON_UNESCAPED_SLASHES),
                'created_by' => Auth::id(),
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $created++;
        }
        $this->audit('inec_source_registry_seed', 'geography', 'inec_source_registry', null, "Seeded $created official INEC registry sources");
        $this->flash('success', "Seeded $created official INEC source registry entries (existing entries preserved).");
        $this->redirect('geography/inec-sources/registry');
    }

    private function scopeName(string $scope, int $id): ?string
    {
        return match ($scope) {
            'national' => 'Nigeria',
            'state' => Database::fetchColumn('SELECT name FROM states WHERE id=:id', ['id'=>$id]),
            'lga' => Database::fetchColumn('SELECT name FROM lgas WHERE id=:id', ['id'=>$id]),
            'ward' => Database::fetchColumn('SELECT name FROM wards WHERE id=:id', ['id'=>$id]),
            'polling_unit' => Database::fetchColumn('SELECT name FROM polling_units WHERE id=:id', ['id'=>$id]),
            default => null,
        };
    }
}
