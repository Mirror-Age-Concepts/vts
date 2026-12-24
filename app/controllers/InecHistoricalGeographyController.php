<?php

declare(strict_types=1);

namespace Vts\Controllers;

use Vts\Core\Auth;
use Vts\Core\Controller;
use Vts\Core\Database;
use Vts\Core\Request;
use Vts\Services\InecHistoricalGeographyService;
use Vts\Services\InecSourceArchive;

class InecHistoricalGeographyController extends Controller
{
    public function index(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'auditor');
        $years = InecHistoricalGeographyService::availableYears();
        $selectedYear = (int) Request::input('election_year', 0) ?: ($years[0] ?? 2023);
        $versionId = (int) Request::input('version_id', 0) ?: null;
        $summary = InecHistoricalGeographyService::summary($versionId, $selectedYear);
        $versions = InecHistoricalGeographyService::versions($selectedYear);
        $sources = Database::fetchAll(
            'SELECT id, source_name, source_type, source_url, source_ref, publisher, election_year, publication_date, checksum_sha256, verification_status, metadata_json
               FROM inec_data_sources ORDER BY election_year DESC, id DESC'
        );
        $mappings = ['rows' => [], 'total' => 0, 'page' => 1, 'per_page' => 50, 'pages' => 0];
        $resolvedVersionId = $summary['version_id'] ?? $versionId;
        if ($resolvedVersionId) {
            $mappings = InecHistoricalGeographyService::listMappings((int) $resolvedVersionId, [
                'geo_level' => (string) Request::input('map_level', ''),
                'mapping_type' => (string) Request::input('map_type', ''),
                'approval_status' => (string) Request::input('map_status', ''),
                'search' => (string) Request::input('map_q', ''),
            ], (int) Request::input('map_page', 1), 50);
        }
        $this->render('geography/inec_geography', [
            'pageTitle' => 'INEC Historical Geography',
            'pageSubtitle' => 'Official election-year geography register (codes preserved; no voter counts)',
            'years' => $years,
            'selectedYear' => $selectedYear,
            'summary' => $summary,
            'versions' => $versions,
            'sources' => $sources,
            'mappings' => $mappings,
            'filters' => [
                'map_level' => (string) Request::input('map_level', ''),
                'map_type' => (string) Request::input('map_type', ''),
                'map_status' => (string) Request::input('map_status', ''),
                'map_q' => (string) Request::input('map_q', ''),
            ],
        ]);
    }

    public function previewImport(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager');
        $this->rateLimitImport();
        [$meta, $path, $error] = $this->parseUpload();
        if ($error) {
            $this->errorJson($error);
        }
        try {
            $preview = InecHistoricalGeographyService::preview($path, $meta);
        } catch (\Throwable $e) {
            @unlink($path);
            $this->errorJson('Preview failed: ' . $e->getMessage());
        }
        $token = bin2hex(random_bytes(16));
        $staged = storage_path('inec-archive/staged-' . $token . '.csv');
        if (!@rename($path, $staged)) {
            @unlink($path);
            $this->errorJson('Could not stage the uploaded register for commit.');
        }
        if (session_status() !== PHP_SESSION_ACTIVE) {
            Auth::startSession();
        }
        $_SESSION['vts_inec_geo_preview'] = [
            'token' => $token,
            'path' => $staged,
            'meta' => $meta,
            'summary' => $preview['summary'],
            'reconciliation' => $preview['reconciliation'],
            'created_at' => time(),
        ];
        $this->audit('inec_geo_import_preview', 'geography', 'inec_geo_versions', null,
            'INEC historical geography preview: ' . json_encode($preview['summary']));
        $this->successJson([
            'summary' => $preview['summary'],
            'reconciliation' => $preview['reconciliation'],
        ], 'Preview ready. Review reconciliation and mapping approvals before commit.');
    }

    public function commitImport(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager');
        $this->rateLimitImport();
        if (session_status() !== PHP_SESSION_ACTIVE) {
            Auth::startSession();
        }
        $preview = $_SESSION['vts_inec_geo_preview'] ?? null;
        if (!$preview || empty($preview['path']) || !is_file($preview['path']) || (time() - (int) ($preview['created_at'] ?? 0)) > 3600) {
            $this->errorJson('No geography import preview found (or it expired). Please preview the register again.', 422);
        }
        $meta = is_array($preview['meta'] ?? null) ? $preview['meta'] : [];
        $meta['source_id'] = (int) Request::input('source_id', (int) ($meta['source_id'] ?? 0));
        $meta['election_year'] = (int) Request::input('election_year', (int) ($meta['election_year'] ?? 0));
        $meta['version_label'] = trim((string) Request::input('version_label', (string) ($meta['version_label'] ?? ''))) ?: ($meta['version_label'] ?? 'official');
        $meta['notes'] = trim((string) Request::input('notes', (string) ($meta['notes'] ?? ''))) ?: ($meta['notes'] ?? null);
        try {
            $result = InecHistoricalGeographyService::commit($preview['path'], $meta, (int) Auth::id());
        } catch (\Throwable $e) {
            $this->errorJson($e->getMessage(), 422);
        }
        @unlink((string) $preview['path']);
        unset($_SESSION['vts_inec_geo_preview']);
        $msg = !empty($result['idempotent'])
            ? ($result['message'] ?? 'This exact official register was already imported.')
            : 'Official historical geography register committed (pending verification).';
        $this->successJson($result, $msg);
    }

    public function verifyVersion(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager');
        try {
            $result = InecHistoricalGeographyService::verifyVersion((int) $id, (int) Auth::id(), trim((string) Request::input('notes')));
        } catch (\Throwable $e) {
            $this->errorJson($e->getMessage(), 422);
        }
        $this->flash('success', !empty($result['already_verified']) ? 'Geography version was already verified.' : 'Geography version verified.');
        $this->redirect('geography/inec-geography?version_id=' . (int) $id);
    }

    public function approveMapping(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager');
        $mapping = Database::fetch('SELECT version_id FROM inec_geo_unit_mappings WHERE id = :id', ['id' => (int) $id]);
        try {
            InecHistoricalGeographyService::approveMapping(
                (int) $id,
                (int) Auth::id(),
                (int) Request::input('target_vts_id', 0) ?: null,
                trim((string) Request::input('mapping_type', '')) ?: null,
                trim((string) Request::input('evidence', '')) ?: null,
                (string) Request::input('confirm_unresolved', '') === '1'
            );
        } catch (\Throwable $e) {
            $this->errorJson($e->getMessage(), 422);
        }
        $this->flash('success', 'Mapping approved.');
        $vid = $mapping ? (int) $mapping['version_id'] : 0;
        $this->redirect('geography/inec-geography' . ($vid > 0 ? '?version_id=' . $vid : ''));
    }

    public function bulkApprove(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager');
        $versionId = (int) Request::input('version_id', 0);
        $types = Request::input('mapping_types');
        if (is_string($types)) {
            $types = array_filter(array_map('trim', explode(',', $types)));
        }
        if (!is_array($types)) {
            $types = [];
        }
        try {
            $count = InecHistoricalGeographyService::bulkApproveMappings($versionId, (int) Auth::id(), $types, (string) Request::input('confirm_unresolved', '') === '1');
        } catch (\Throwable $e) {
            $this->errorJson($e->getMessage(), 422);
        }
        $this->flash('success', "Approved {$count} pending mapping(s).");
        $this->redirect('geography/inec-geography?version_id=' . $versionId);
    }

    public function rollbackVersion(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager');
        try {
            $result = InecHistoricalGeographyService::rollbackVersion((int) $id, (int) Auth::id());
        } catch (\Throwable $e) {
            $this->errorJson($e->getMessage(), 422);
        }
        $msg = !empty($result['already_rolled_back'])
            ? 'Geography version was already rolled back.'
            : 'Geography version rolled back (' . (int) $result['removed_units'] . ' units removed).';
        $this->flash('success', $msg);
        $this->redirect('geography/inec-geography');
    }

    public function apiSummary(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator', 'election_officer', 'field_agent', 'auditor');
        $year = (int) Request::input('election_year', 0) ?: null;
        $versionId = (int) Request::input('version_id', 0) ?: null;
        $this->successCachedJson(InecHistoricalGeographyService::summary($versionId, $year), 60);
    }

    public function apiReconciliation(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator', 'election_officer', 'field_agent', 'auditor');
        $versionId = (int) Request::input('version_id', 0);
        $year = (int) Request::input('election_year', 0) ?: null;
        $version = InecHistoricalGeographyService::pickVersion($versionId ?: null, $year);
        if (!$version) {
            $this->errorJson('No historical geography version found.', 404);
        }
        $this->successCachedJson(InecHistoricalGeographyService::reconciliation((int) $version['id'], $year), 60);
    }

    public function apiVersions(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator', 'election_officer', 'field_agent', 'auditor');
        $year = (int) Request::input('election_year', 0) ?: null;
        $this->successCachedJson(['versions' => InecHistoricalGeographyService::versions($year)], 60);
    }

    public function apiUnits(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator', 'election_officer', 'field_agent', 'auditor');
        $version = InecHistoricalGeographyService::pickVersion((int) Request::input('version_id', 0) ?: null, (int) Request::input('election_year', 0) ?: null);
        if (!$version) {
            $this->errorJson('No historical geography version found.', 404);
        }
        $result = InecHistoricalGeographyService::listUnits((int) $version['id'], [
            'geo_level' => (string) Request::input('geo_level', ''),
            'state_code' => (string) Request::input('state_code', ''),
            'lga_code' => (string) Request::input('lga_code', ''),
            'ward_code' => (string) Request::input('ward_code', ''),
            'search' => (string) Request::input('q', ''),
        ], (int) Request::input('page', 1), (int) Request::input('per_page', 100));
        $this->successCachedJson($result + ['version_id' => (int) $version['id']], 60);
    }

    public function apiMappings(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator', 'election_officer', 'field_agent', 'auditor');
        $version = InecHistoricalGeographyService::pickVersion((int) Request::input('version_id', 0) ?: null, (int) Request::input('election_year', 0) ?: null);
        if (!$version) {
            $this->errorJson('No historical geography version found.', 404);
        }
        $result = InecHistoricalGeographyService::listMappings((int) $version['id'], [
            'geo_level' => (string) Request::input('geo_level', ''),
            'mapping_type' => (string) Request::input('mapping_type', ''),
            'approval_status' => (string) Request::input('approval_status', ''),
            'state_code' => (string) Request::input('state_code', ''),
            'lga_code' => (string) Request::input('lga_code', ''),
            'ward_code' => (string) Request::input('ward_code', ''),
            'search' => (string) Request::input('q', ''),
        ], (int) Request::input('page', 1), (int) Request::input('per_page', 100));
        $this->successCachedJson($result + ['version_id' => (int) $version['id']], 60);
    }

    public function apiMobileSummary(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator', 'election_officer', 'field_agent', 'auditor');
        $year = (int) Request::input('election_year', 0) ?: null;
        $this->successCachedJson(InecHistoricalGeographyService::mobileSummary($year), 120);
    }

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
        $sourceId = (int) Request::input('source_id', 0);
        $source = $sourceId > 0 ? Database::fetch('SELECT * FROM inec_data_sources WHERE id=:id', ['id' => $sourceId]) : null;
        $electionYear = (int) Request::input('election_year', 0) ?: (int) ($source['election_year'] ?? 0);
        $meta = [
            'source_id' => $source ? (int) $source['id'] : null,
            'source_name' => $source['source_name'] ?? trim((string) Request::input('source_name')) ?: null,
            'source_url' => $source['source_url'] ?? trim((string) Request::input('source_url')) ?: null,
            'publication_date' => $source['publication_date'] ?? (trim((string) Request::input('publication_date')) ?: null),
            'election_year' => $electionYear,
            'version_label' => trim((string) Request::input('version_label', '2023-official-register')) ?: '2023-official-register',
            'election_reference' => trim((string) Request::input('election_reference', '2023 Nigerian General Election')) ?: '2023 Nigerian General Election',
            'notes' => trim((string) Request::input('notes')) ?: null,
            'source_filename' => $file['name'] ?? null,
            'archive' => null,
        ];
        if ($electionYear < 1999 || $electionYear > 2100) {
            return [$meta, '', 'A valid election_year is required (or select a source with an election year).'];
        }
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return [$meta, '', 'Please upload the official INEC geography CSV register.'];
        }
        $name = (string) ($file['name'] ?? 'inec-register.csv');
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (!in_array($ext, ['csv', 'txt'], true)) {
            return [$meta, '', 'The official geography register must be uploaded as CSV.'];
        }
        $content = (string) file_get_contents($file['tmp_name']);
        if ($content === '') {
            return [$meta, '', 'The uploaded file is empty.'];
        }
        try {
            $meta['archive'] = InecSourceArchive::store($content, $name, [
                'format' => $ext,
                'election_year' => $electionYear,
                'submitted_via' => 'geography_register_upload',
                'data_kind' => 'official_geography_register',
            ]);
            $meta['source_sha256'] = $meta['archive']['sha256'];
            $meta['source_filename'] = $name;
        } catch (\Throwable $e) {
            return [$meta, '', 'Could not archive the register file: ' . $e->getMessage()];
        }
        $tmp = storage_path('inec-archive/upload-' . bin2hex(random_bytes(8)) . '.csv');
        if (file_put_contents($tmp, $content) === false) {
            return [$meta, '', 'Could not stage uploaded register for preview.'];
        }
        return [$meta, $tmp, null];
    }
}
