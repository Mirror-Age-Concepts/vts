<?php

declare(strict_types=1);

namespace Vts\Controllers;

use Vts\Core\Auth;
use Vts\Core\Controller;
use Vts\Core\Database;
use Vts\Core\Request;
use Vts\Services\CsvService;

class GeographyController extends Controller
{
    public function index(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator', 'election_officer');
        $states = Database::fetchAll(
            'SELECT st.*,
                    (SELECT COUNT(*) FROM lgas l WHERE l.state_id = st.id) AS lga_count,
                    (SELECT COUNT(*) FROM supporters s JOIN lgas l ON l.id = s.lga_id WHERE l.state_id = st.id AND s.deleted_at IS NULL) AS supporter_count
               FROM states st ORDER BY st.name');

        $this->render('geography/index', [
            'pageTitle' => 'Geographic Structure',
            'pageSubtitle' => 'State → LGA → Ward → Polling Unit',
            'states' => $states,
        ]);
    }

    // -----------------------------------------------------------------------
    // JSON lookups (drill-down)
    // -----------------------------------------------------------------------

    public function lgas(string $state): void
    {
        $this->requireGeoRole();
        $rows = Database::fetchAll('SELECT id, name FROM lgas WHERE state_id = :s ORDER BY name', ['s' => (int)$state]);
        $this->successCachedJson($rows, 300);
    }

    public function wards(string $lga): void
    {
        $this->requireGeoRole();
        $rows = Database::fetchAll('SELECT id, name FROM wards WHERE lga_id = :l ORDER BY name', ['l' => (int)$lga]);
        $this->successCachedJson($rows, 300);
    }

    public function constituencies(string $state): void
    {
        $this->requireGeoRole();
        $rows = Database::fetchAll(
            "SELECT id, name, type FROM constituencies WHERE state_id = :s ORDER BY type, name",
            ['s' => (int)$state]);
        $this->successJson($rows);
    }

    public function pollingUnits(string $ward): void
    {
        $this->requireGeoRole();
        $rows = Database::fetchAll('SELECT id, name, code FROM polling_units WHERE ward_id = :w ORDER BY name', ['w' => (int)$ward]);
        $this->successCachedJson($rows, 300);
    }

    public function states(): void
    {
        $this->requireGeoRole();
        $this->successCachedJson(Database::fetchAll('SELECT id, name, code FROM states ORDER BY name'), 300);
    }

    // -----------------------------------------------------------------------
    // Manual entry
    // -----------------------------------------------------------------------

    public function saveState(): void
    {
        $this->requireGeoEdit();
        $name = trim((string) Request::input('name'));
        $code = strtoupper(trim((string) Request::input('code')));
        if ($name === '') {
            $this->errorJson('State name is required.');
        }
        if (Database::fetch('SELECT id FROM states WHERE name = :n', ['n' => $name])) {
            $this->errorJson('That state already exists.', 422);
        }
        $id = Database::insert('states', ['name' => $name, 'code' => $code ?: null]);
        $this->audit('geo_state_create', 'geography', 'states', $id, "Created state $name");
        $this->successJson(['id' => $id], 'State created.');
    }

    public function saveLga(): void
    {
        $this->requireGeoEdit();
        $stateId = (int) Request::input('state_id');
        $name = trim((string) Request::input('name'));
        if ($stateId <= 0 || $name === '') {
            $this->errorJson('State and LGA name are required.');
        }
        if (Database::fetch('SELECT id FROM lgas WHERE state_id = :s AND name = :n', ['s' => $stateId, 'n' => $name])) {
            $this->errorJson('That LGA already exists in the selected state.', 422);
        }
        $id = Database::insert('lgas', ['state_id' => $stateId, 'name' => $name]);
        $this->audit('geo_lga_create', 'geography', 'lgas', $id, "Created LGA $name");
        $this->successJson(['id' => $id], 'LGA created.');
    }

    public function saveWard(): void
    {
        $this->requireGeoEdit();
        $lgaId = (int) Request::input('lga_id');
        $name = trim((string) Request::input('name'));
        if ($lgaId <= 0 || $name === '') {
            $this->errorJson('LGA and ward name are required.');
        }
        if (Database::fetch('SELECT id FROM wards WHERE lga_id = :l AND name = :n', ['l' => $lgaId, 'n' => $name])) {
            $this->errorJson('That ward already exists in the selected LGA.', 422);
        }
        $id = Database::insert('wards', ['lga_id' => $lgaId, 'name' => $name]);
        $this->audit('geo_ward_create', 'geography', 'wards', $id, "Created ward $name");
        $this->successJson(['id' => $id], 'Ward created.');
    }

    public function savePollingUnit(): void
    {
        $this->requireGeoEdit();
        $wardId = (int) Request::input('ward_id');
        $name = trim((string) Request::input('name'));
        $code = trim((string) Request::input('code'));
        if ($wardId <= 0 || $name === '' || $code === '') {
            $this->errorJson('Ward, name and code are required.');
        }
        if (Database::fetch('SELECT id FROM polling_units WHERE code = :c', ['c' => $code])) {
            $this->errorJson('That polling-unit code already exists.', 422);
        }
        $id = Database::insert('polling_units', [
            'ward_id' => $wardId,
            'name' => $name,
            'code' => $code,
            'latitude' => Request::input('latitude') !== '' ? (float) Request::input('latitude') : null,
            'longitude' => Request::input('longitude') !== '' ? (float) Request::input('longitude') : null,
        ]);
        $this->audit('geo_pu_create', 'geography', 'polling_units', $id, "Created polling unit $code");
        $this->successJson(['id' => $id], 'Polling unit created.');
    }

    // -----------------------------------------------------------------------
    // Campaign areas
    // -----------------------------------------------------------------------

    public function areas(): void
    {
        $this->requireGeoRole();
        $campaign = $this->primaryCampaign();
        $campaignId = $campaign ? (int)$campaign['id'] : 0;
        $areas = Database::fetchAll(
            'SELECT a.*, s.name AS state_name, l.name AS lga_name, w.name AS ward_name,
                    (SELECT COUNT(*) FROM supporters x WHERE x.campaign_area_id = a.id AND x.deleted_at IS NULL) AS supporter_count
               FROM campaign_areas a
               LEFT JOIN states s ON s.id = a.state_id
               LEFT JOIN lgas l ON l.id = a.lga_id
               LEFT JOIN wards w ON w.id = a.ward_id
              WHERE a.campaign_id = :c ORDER BY a.name',
            ['c' => $campaignId]);
        $this->successJson($areas);
    }

    public function saveArea(): void
    {
        $this->requireGeoEdit();
        $campaign = $this->primaryCampaign();
        if (!$campaign) {
            $this->errorJson('Create a campaign first.', 422);
        }
        $name = trim((string) Request::input('name'));
        if ($name === '') {
            $this->errorJson('Area name is required.');
        }
        $id = Database::insert('campaign_areas', [
            'campaign_id' => (int)$campaign['id'],
            'name' => $name,
            'description' => Request::input('description') ?: null,
            'state_id' => (int) Request::input('state_id') ?: null,
            'lga_id' => (int) Request::input('lga_id') ?: null,
            'ward_id' => (int) Request::input('ward_id') ?: null,
            'latitude' => Request::input('latitude') !== '' ? (float) Request::input('latitude') : null,
            'longitude' => Request::input('longitude') !== '' ? (float) Request::input('longitude') : null,
        ]);
        $this->audit('geo_area_create', 'geography', 'campaign_areas', $id, "Created campaign area $name");
        $this->successJson(['id' => $id], 'Campaign area created.');
    }

    // -----------------------------------------------------------------------
    // CSV import
    // -----------------------------------------------------------------------

    public function showImport(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager');
        $this->render('geography/import', [
            'pageTitle' => 'Import Geography',
            'pageSubtitle' => 'Approved geographic dataset (CSV)',
        ]);
    }

    public function importCsv(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager');
        \Vts\Core\RateLimit::hit('import:' . Auth::id(), config('security.rate_limit.import.max'), config('security.rate_limit.import.window'));
        if (\Vts\Core\RateLimit::exceeded('import:' . Auth::id(), config('security.rate_limit.import.max'))) {
            $this->errorJson('Too many imports. Please try again later.', 429);
        }

        $file = Request::file('file');
        if (!$file || ($file['error'] ?? 1) !== UPLOAD_ERR_OK) {
            $this->errorJson('Please upload a valid CSV file.');
        }
        $type = (string) Request::input('type');
        if (!in_array($type, ['lga', 'ward', 'polling_unit'], true)) {
            $this->errorJson('Invalid import type.');
        }

        $content = file_get_contents($file['tmp_name']);
        [$headers, $rows] = CsvService::parse($content);
        if (empty($rows)) {
            $this->errorJson('The file contains no data rows.');
        }

        $importId = Database::insert('imports', [
            'campaign_id' => 1,
            'type' => $type,
            'source_file' => $file['name'],
            'total_records' => count($rows),
            'imported_by' => Auth::id(),
            'status' => 'processing',
        ]);

        $success = 0;
        $failed = 0;
        $duplicates = 0;
        $errors = [];

        Database::transaction(function () use ($type, $rows, $importId, &$success, &$failed, &$duplicates, &$errors) {
            foreach ($rows as $i => $row) {
                $rowNo = $i + 2; // 1-based + header
                try {
                    if ($type === 'lga') {
                        $stateName = trim($row['state'] ?? '');
                        $lgaName = trim($row['lga'] ?? '');
                        $state = Database::fetch('SELECT id FROM states WHERE name = :n', ['n' => $stateName]);
                        if (!$state) { throw new \Exception("State not found: $stateName"); }
                        if (Database::fetch('SELECT id FROM lgas WHERE state_id = :s AND name = :n', ['s' => $state['id'], 'n' => $lgaName])) {
                            $duplicates++;
                        } else {
                            Database::insert('lgas', ['state_id' => $state['id'], 'name' => $lgaName, 'code' => trim($row['code'] ?? '') ?: null]);
                            $success++;
                        }
                    } elseif ($type === 'ward') {
                        $lgaName = trim($row['lga'] ?? '');
                        $wardName = trim($row['ward'] ?? '');
                        $lga = Database::fetch('SELECT id FROM lgas WHERE name = :n', ['n' => $lgaName]);
                        if (!$lga) { throw new \Exception("LGA not found: $lgaName"); }
                        if (Database::fetch('SELECT id FROM wards WHERE lga_id = :l AND name = :n', ['l' => $lga['id'], 'n' => $wardName])) {
                            $duplicates++;
                        } else {
                            Database::insert('wards', ['lga_id' => $lga['id'], 'name' => $wardName, 'code' => trim($row['code'] ?? '') ?: null]);
                            $success++;
                        }
                    } else {
                        $wardName = trim($row['ward'] ?? '');
                        $puName = trim($row['name'] ?? $row['polling_unit'] ?? '');
                        $puCode = trim($row['code'] ?? '');
                        if ($puCode === '' || $puName === '') { throw new \Exception("Missing PU name/code"); }
                        $ward = Database::fetch('SELECT id FROM wards WHERE name = :n', ['n' => $wardName]);
                        if (!$ward) { throw new \Exception("Ward not found: $wardName"); }
                        if (Database::fetch('SELECT id FROM polling_units WHERE code = :c', ['c' => $puCode])) {
                            $duplicates++;
                        } else {
                            Database::insert('polling_units', [
                                'ward_id' => $ward['id'],
                                'name' => $puName,
                                'code' => $puCode,
                                'latitude' => !empty($row['latitude']) ? (float)$row['latitude'] : null,
                                'longitude' => !empty($row['longitude']) ? (float)$row['longitude'] : null,
                            ]);
                            $success++;
                        }
                    }
                } catch (\Throwable $e) {
                    $failed++;
                    if (count($errors) < 50) {
                        $errors[] = "Row $rowNo: " . $e->getMessage();
                    }
                }
            }
        });

        Database::update('imports', [
            'successful' => $success,
            'failed' => $failed,
            'duplicates' => $duplicates,
            'status' => 'completed',
            'error_log' => implode("\n", $errors) ?: null,
            'completed_at' => now_sql(),
        ], 'id = :id', ['id' => $importId]);

        $this->audit('geo_import', 'geography', 'imports', $importId,
            "Imported $type: $success ok, $duplicates duplicates, $failed failed");
        $this->successJson(['import_id' => $importId, 'successful' => $success, 'duplicates' => $duplicates, 'failed' => $failed],
            'Import completed.');
    }

    private function requireGeoRole(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator', 'election_officer', 'field_agent');
    }

    private function requireGeoEdit(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager');
    }
}
