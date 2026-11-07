<?php

declare(strict_types=1);

namespace Vts\Controllers;

use Vts\Core\Auth;
use Vts\Core\Controller;
use Vts\Core\Database;
use Vts\Core\Request;
use Vts\Core\RateLimit;
use Vts\Core\Validator;
use Vts\Services\CsvService;

class SupporterController extends Controller
{
    private const STATUSES = ['new', 'contacted', 'no_response', 'follow_up', 'opted_out', 'other'];

    public function index(): void
    {
        Auth::requireAuth();
        $campaign = $this->primaryCampaign();
        $campaignId = $campaign ? (int)$campaign['id'] : 0;

        $q = trim((string) Request::input('q'));
        $stateFilter = (int) Request::input('state', 0);
        $lgaFilter = (int) Request::input('lga', 0);
        $statusFilter = (string) Request::input('status');

        $where = ['s.campaign_id = :campaignId', 's.deleted_at IS NULL'];
        $params = ['campaignId' => $campaignId];
        if ($q !== '') {
            $where[] = '(s.full_name LIKE :q OR s.phone LIKE :q OR s.supporter_no LIKE :q OR s.email LIKE :q)';
            $params['q'] = '%' . $q . '%';
        }
        if ($stateFilter) {
            $where[] = 's.state_id = :stateId';
            $params['stateId'] = $stateFilter;
        }
        if ($lgaFilter) {
            $where[] = 's.lga_id = :lgaId';
            $params['lgaId'] = $lgaFilter;
        }
        if ($statusFilter !== '') {
            $where[] = 's.contact_status = :status';
            $params['status'] = $statusFilter;
        }

        $sql = 'SELECT s.*, l.name AS lga_name, w.name AS ward_name, a.full_name AS agent_name
                  FROM supporters s
                  LEFT JOIN lgas l ON l.id = s.lga_id
                  LEFT JOIN wards w ON w.id = s.ward_id
                  LEFT JOIN agents a ON a.id = s.assigned_agent_id
                 WHERE ' . implode(' AND ', $where) . '
                 ORDER BY s.created_at DESC';

        $count = 'SELECT COUNT(*) FROM supporters s WHERE ' . implode(' AND ', $where);
        $pagination = $this->paginate($sql, $params, $count, $params, 25);

        $states = Database::fetchAll('SELECT id, name FROM states ORDER BY name');
        $lgas = $lgaFilter || $stateFilter
            ? Database::fetchAll('SELECT id, name FROM lgas WHERE state_id = :s ORDER BY name', ['s' => $stateFilter])
            : [];

        $this->render('supporters/index', [
            'pageTitle' => 'Supporters',
            'pageSubtitle' => $campaign ? $campaign['name'] : '',
            'campaign' => $campaign,
            'pagination' => $pagination,
            'states' => $states,
            'lgas' => $lgas,
            'q' => $q,
            'stateFilter' => $stateFilter,
            'lgaFilter' => $lgaFilter,
            'statusFilter' => $statusFilter,
            'statuses' => self::STATUSES,
        ]);
    }

    public function create(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator', 'field_agent');
        $campaign = $this->primaryCampaign();
        if (!$campaign) {
            $this->flash('warning', 'Create a campaign before registering supporters.');
            $this->redirect('campaigns');
        }
        $agents = $this->activeAgents((int)$campaign['id']);
        $states = Database::fetchAll('SELECT id, name FROM states ORDER BY name');
        $areas = Database::fetchAll('SELECT id, name FROM campaign_areas WHERE campaign_id = :c ORDER BY name', ['c' => (int)$campaign['id']]);

        $this->render('supporters/form', [
            'pageTitle' => 'Register Supporter',
            'campaign' => $campaign,
            'supporter' => null,
            'agents' => $agents,
            'states' => $states,
            'areas' => $areas,
            'currentArea' => '',
            'lgas' => [],
            'wards' => [],
            'pus' => [],
            'prefillName' => trim((string) Request::input('name', '')),
            'prefillPhone' => trim((string) Request::input('phone', '')),
        ]);
    }

    public function store(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator', 'field_agent');
        $campaign = $this->primaryCampaign();
        if (!$campaign) {
            $this->errorJson('Create a campaign first.', 422);
        }
        $data = Request::all();
        $errors = Validator::validate($data, [
            'full_name' => 'required|max:190',
            'phone' => 'phone',
            'email' => 'email|max:190',
        ]);
        if ($errors) {
            $this->errorJson('Please fix the highlighted fields.', 422, $errors);
        }

        if (trim((string)($data['constituency_id'] ?? '')) === '' && trim((string)($data['campaign_area_name'] ?? '')) === '') {
            $this->errorJson('Campaign area is required.', 422);
        }

        $phone = normalize_phone($data['phone'] ?? null);
        $email = strtolower(trim($data['email'] ?? ''));
        $campaignId = (int)$campaign['id'];

        $dup = Database::fetch(
            'SELECT id FROM supporters WHERE campaign_id = :c AND deleted_at IS NULL AND (phone = :p OR (email <> "" AND email = :e)) LIMIT 1',
            ['c' => $campaignId, 'p' => $phone, 'e' => $email]);
        if ($dup) {
            $this->errorJson('A contact with that phone or email already exists in this campaign.', 422);
        }

        $supporterNo = $this->generateSupporterNo($campaign);
        $consent = in_array((string)($data['consent_given'] ?? '0'), ['1', 'on', 'true'], true) ? 1 : 0;
        $campaignAreaId = $this->resolveCampaignArea($campaignId, $data);

        $supporterId = Database::transaction(function () use ($data, $campaignId, $supporterNo, $phone, $email, $consent, $campaignAreaId) {
            $id = Database::insert('supporters', [
                'campaign_id' => $campaignId,
                'supporter_no' => $supporterNo,
                'full_name' => trim($data['full_name']),
                'phone' => $phone,
                'email' => $email ?: null,
                'gender' => ($data['gender'] ?? '') !== '' ? $data['gender'] : null,
                'date_of_birth' => ($data['date_of_birth'] ?? '') !== '' ? $data['date_of_birth'] : null,
                'state_id' => (int)($data['state_id'] ?? 0) ?: null,
                'lga_id' => (int)($data['lga_id'] ?? 0) ?: null,
                'ward_id' => (int)($data['ward_id'] ?? 0) ?: null,
                'polling_unit_id' => (int)($data['polling_unit_id'] ?? 0) ?: null,
                'campaign_area_id' => $campaignAreaId,
                'address' => ($data['address'] ?? '') !== '' ? trim($data['address']) : null,
                'registration_date' => today_sql(),
                'registration_source' => 'manual',
                'consent_given' => $consent,
                'consent_note' => $consent ? 'Consent captured during registration.' : null,
                'communication_pref' => ($data['communication_pref'] ?? '') !== '' ? $data['communication_pref'] : null,
                'assigned_agent_id' => (int)($data['assigned_agent_id'] ?? 0) ?: null,
                'reference' => ($data['reference'] ?? '') !== '' ? trim($data['reference']) : null,
                'notes' => ($data['notes'] ?? '') !== '' ? trim($data['notes']) : null,
                'created_by' => Auth::id(),
            ]);
            Database::insert('contact_history', [
                'supporter_id' => $id,
                'user_id' => Auth::id(),
                'action' => 'created',
                'details' => 'Registered via web portal',
            ]);
            return $id;
        });

        $this->audit('supporter_create', 'supporter', 'supporter', $supporterId,
            'Registered ' . trim($data['full_name']) . ' (' . $supporterNo . ')');
        $this->successJson(['id' => $supporterId, 'supporter_no' => $supporterNo], 'Supporter registered.');
    }

    public function show(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator', 'field_agent', 'communications_officer', 'election_officer', 'auditor');
        $supporter = $this->findSupporter((int)$id);
        $history = Database::fetchAll(
            'SELECT ch.*, u.first_name AS user_first, u.last_name AS user_last
               FROM contact_history ch LEFT JOIN users u ON u.id = ch.user_id
              WHERE ch.supporter_id = :id ORDER BY ch.created_at DESC',
            ['id' => (int)$id]);
        $canvassing = Database::fetchAll(
            'SELECT c.*, a.full_name AS agent_name, u.first_name AS user_first
               FROM canvassing c LEFT JOIN agents a ON a.id = c.agent_id LEFT JOIN users u ON u.id = c.user_id
              WHERE c.supporter_id = :id ORDER BY c.activity_date DESC',
            ['id' => (int)$id]);
        $followups = Database::fetchAll(
            'SELECT f.*, a.full_name AS agent_name FROM followups f LEFT JOIN agents a ON a.id = f.assigned_to_agent_id
              WHERE f.supporter_id = :id ORDER BY f.created_at DESC',
            ['id' => (int)$id]);
        $campaign = Database::fetch('SELECT id, name FROM campaigns WHERE id = :c', ['c' => (int)$supporter['campaign_id']]);

        $this->render('supporters/show', [
            'pageTitle' => 'Supporter Profile',
            'supporter' => $supporter,
            'campaign' => $campaign,
            'history' => $history,
            'canvassing' => $canvassing,
            'followups' => $followups,
        ]);
    }

    public function edit(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator');
        $supporter = $this->findSupporter((int)$id);
        $campaign = $this->primaryCampaign();
        $agents = $this->activeAgents((int)$supporter['campaign_id']);
        $states = Database::fetchAll('SELECT id, name FROM states ORDER BY name');
        $lgas = $supporter['state_id'] ? Database::fetchAll('SELECT id, name FROM lgas WHERE state_id = :s ORDER BY name', ['s' => (int)$supporter['state_id']]) : [];
        $wards = $supporter['lga_id'] ? Database::fetchAll('SELECT id, name FROM wards WHERE lga_id = :l ORDER BY name', ['l' => (int)$supporter['lga_id']]) : [];
        $pus = $supporter['ward_id'] ? Database::fetchAll('SELECT id, name, code FROM polling_units WHERE ward_id = :w ORDER BY name', ['w' => (int)$supporter['ward_id']]) : [];
        $areas = Database::fetchAll('SELECT id, name FROM campaign_areas WHERE campaign_id = :c ORDER BY name', ['c' => (int)$supporter['campaign_id']]);

        $this->render('supporters/form', [
            'pageTitle' => 'Edit Supporter',
            'campaign' => $campaign,
            'supporter' => $supporter,
            'agents' => $agents,
            'states' => $states,
            'lgas' => $lgas,
            'wards' => $wards,
            'pus' => $pus,
            'areas' => $areas,
            'currentArea' => $supporter['area_name'] ?? '',
        ]);
    }

    public function update(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator');
        $supporter = $this->findSupporter((int)$id);
        $data = Request::all();
        $errors = Validator::validate($data, ['full_name' => 'required|max:190']);
        if ($errors) {
            $this->errorJson('Please fix the highlighted fields.', 422, $errors);
        }

        if (trim((string)($data['constituency_id'] ?? '')) === '' && trim((string)($data['campaign_area_name'] ?? '')) === '') {
            $this->errorJson('Campaign area is required.', 422);
        }

        $consent = in_array((string)($data['consent_given'] ?? '0'), ['1', 'on', 'true'], true) ? 1 : 0;
        $campaignAreaId = $this->resolveCampaignArea((int)$supporter['campaign_id'], $data);

        Database::update('supporters', [
            'full_name' => trim($data['full_name']),
            'phone' => normalize_phone($data['phone'] ?? null),
            'email' => strtolower(trim($data['email'] ?? '')) ?: null,
            'gender' => ($data['gender'] ?? '') !== '' ? $data['gender'] : null,
            'date_of_birth' => ($data['date_of_birth'] ?? '') !== '' ? $data['date_of_birth'] : null,
            'state_id' => (int)($data['state_id'] ?? 0) ?: null,
            'lga_id' => (int)($data['lga_id'] ?? 0) ?: null,
            'ward_id' => (int)($data['ward_id'] ?? 0) ?: null,
            'polling_unit_id' => (int)($data['polling_unit_id'] ?? 0) ?: null,
            'campaign_area_id' => $campaignAreaId,
            'address' => ($data['address'] ?? '') !== '' ? trim($data['address']) : null,
            'consent_given' => $consent,
            'communication_pref' => ($data['communication_pref'] ?? '') !== '' ? $data['communication_pref'] : null,
            'assigned_agent_id' => (int)($data['assigned_agent_id'] ?? 0) ?: null,
            'reference' => ($data['reference'] ?? '') !== '' ? trim($data['reference']) : null,
            'notes' => ($data['notes'] ?? '') !== '' ? trim($data['notes']) : null,
        ], 'id = :id', ['id' => (int)$id]);

        Database::insert('contact_history', [
            'supporter_id' => (int)$id,
            'user_id' => Auth::id(),
            'action' => 'updated',
            'details' => 'Profile updated',
        ]);
        $this->audit('supporter_update', 'supporter', 'supporter', (int)$id, 'Updated supporter profile');
        $this->successJson(['id' => (int)$id], 'Supporter updated.');
    }

    public function deactivate(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager');
        $supporter = $this->findSupporter((int)$id);
        Database::update('supporters', ['deleted_at' => now_sql()], 'id = :id', ['id' => (int)$id]);
        $this->audit('supporter_deactivate', 'supporter', 'supporter', (int)$id, 'Deactivated supporter record');
        $this->successJson([], 'Supporter deactivated.');
    }

    public function assignAgent(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator');
        $supporter = $this->findSupporter((int)$id);
        $agentId = (int) Request::input('agent_id');
        if ($agentId <= 0) {
            $this->errorJson('Select an agent.');
        }
        Database::update('supporters', ['assigned_agent_id' => $agentId], 'id = :id', ['id' => (int)$id]);
        Database::insert('contact_history', [
            'supporter_id' => (int)$id,
            'user_id' => Auth::id(),
            'action' => 'assigned',
            'details' => 'Assigned to agent #' . $agentId,
        ]);
        $this->audit('supporter_assign', 'supporter', 'supporter', (int)$id, 'Assigned agent to supporter');
        $this->successJson([], 'Agent assigned.');
    }

    // -----------------------------------------------------------------------
    // Import
    // -----------------------------------------------------------------------

    public function showImport(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager');
        $this->render('supporters/import', [
            'pageTitle' => 'Import Supporters',
            'pageSubtitle' => 'CSV / XLSX-style data import',
        ]);
    }

    public function importCsv(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager');
        $campaign = $this->primaryCampaign();
        if (!$campaign) {
            $this->errorJson('Create a campaign first.', 422);
        }
        RateLimit::hit('import:' . Auth::id(), config('security.rate_limit.import.max'), config('security.rate_limit.import.window'));
        if (RateLimit::exceeded('import:' . Auth::id(), config('security.rate_limit.import.max'))) {
            $this->errorJson('Too many imports. Please try again later.', 429);
        }

        $file = Request::file('file');
        if (!$file || ($file['error'] ?? 1) !== UPLOAD_ERR_OK) {
            $this->errorJson('Please upload a valid CSV file.');
        }
        if ($file['size'] > config('import.max_size')) {
            $this->errorJson('File exceeds the maximum allowed size.', 422);
        }

        $content = file_get_contents($file['tmp_name']);
        [$headers, $rows] = CsvService::parse($content);
        if (empty($rows)) {
            $this->errorJson('The file contains no data rows.');
        }
        if (count($rows) > config('import.max_rows')) {
            $this->errorJson('File exceeds the maximum of ' . config('import.max_rows') . ' records.', 422);
        }

        $campaignId = (int)$campaign['id'];
        $importId = Database::insert('imports', [
            'campaign_id' => $campaignId,
            'type' => 'supporters',
            'source_file' => $file['name'],
            'data_source' => Request::input('data_source') ?: null,
            'total_records' => count($rows),
            'imported_by' => Auth::id(),
            'status' => 'processing',
        ]);

        $success = 0;
        $failed = 0;
        $duplicates = 0;
        $errors = [];

        Database::transaction(function () use ($rows, $campaignId, $importId, &$success, &$failed, &$duplicates, &$errors) {
            foreach ($rows as $i => $row) {
                $rowNo = $i + 2;
                try {
                    $fullName = trim($row['full_name'] ?? $row['name'] ?? '');
                    $phone = normalize_phone($row['phone'] ?? null);
                    $email = strtolower(trim($row['email'] ?? ''));
                    if ($fullName === '') {
                        throw new \Exception('Missing full_name');
                    }
                    if ($phone && Database::fetch('SELECT id FROM supporters WHERE campaign_id = :c AND phone = :p AND deleted_at IS NULL', ['c' => $campaignId, 'p' => $phone])) {
                        $duplicates++;
                        ImportController::recordRow($importId, $rowNo, 'duplicate', 'Duplicate phone ' . ($phone ?? ''), $row);
                        continue;
                    }
                    $lgaName = trim($row['lga'] ?? '');
                    $wardName = trim($row['ward'] ?? '');
                    $puName = trim($row['polling_unit'] ?? '');
                    $lgaId = $wardId = $puId = null;
                    if ($lgaName !== '') {
                        $lga = Database::fetch('SELECT id, state_id FROM lgas WHERE name = :n LIMIT 1', ['n' => $lgaName]);
                        if ($lga) {
                            $lgaId = (int)$lga['id'];
                            $stateId = (int)$lga['state_id'];
                        }
                    }
                    if ($wardName !== '' && $lgaId) {
                        $ward = Database::fetch('SELECT id FROM wards WHERE lga_id = :l AND name = :n LIMIT 1', ['l' => $lgaId, 'n' => $wardName]);
                        if ($ward) {
                            $wardId = (int)$ward['id'];
                        }
                    }
                    if ($puName !== '' && $wardId) {
                        $pu = Database::fetch('SELECT id FROM polling_units WHERE ward_id = :w AND (name = :n OR code = :c) LIMIT 1', ['w' => $wardId, 'n' => $puName, 'c' => $puName]);
                        if ($pu) {
                            $puId = (int)$pu['id'];
                        }
                    }

                    $supporterId = Database::insert('supporters', [
                        'campaign_id' => $campaignId,
                        'supporter_no' => $this->generateSupporterNoById($campaignId),
                        'full_name' => $fullName,
                        'phone' => $phone,
                        'email' => $email ?: null,
                        'gender' => ($row['gender'] ?? '') !== '' ? strtoupper(substr($row['gender'], 0, 1)) : null,
                        'state_id' => $stateId ?? null,
                        'lga_id' => $lgaId,
                        'ward_id' => $wardId,
                        'polling_unit_id' => $puId,
                        'address' => ($row['address'] ?? '') !== '' ? trim($row['address']) : null,
                        'registration_date' => ($row['registration_date'] ?? '') !== '' && strtotime($row['registration_date']) ? date('Y-m-d', strtotime($row['registration_date'])) : today_sql(),
                        'registration_source' => 'import',
                        'consent_given' => (int)(bool)($row['consent'] ?? 0),
                        'support_level' => ($row['support_level'] ?? '') !== '' ? trim($row['support_level']) : null,
                        'communication_pref' => ($row['communication_pref'] ?? '') !== '' ? trim($row['communication_pref']) : null,
                        'created_by' => Auth::id(),
                    ]);
                    Database::insert('contact_history', [
                        'supporter_id' => $supporterId,
                        'user_id' => Auth::id(),
                        'action' => 'imported',
                        'details' => 'Imported via CSV (' . ($row['source'] ?? 'bulk') . ')',
                    ]);
                    $success++;
                    ImportController::recordRow($importId, $rowNo, 'success', null, ['supporter_id' => $supporterId]);
                } catch (\Throwable $e) {
                    $failed++;
                    if (count($errors) < 50) {
                        $errors[] = "Row $rowNo: " . $e->getMessage();
                    }
                    ImportController::recordRow($importId, $rowNo, 'failed', $e->getMessage(), $row);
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

        $this->audit('supporter_import', 'supporter', 'imports', $importId,
            "Imported supporters: $success ok, $duplicates duplicates, $failed failed");
        $this->successJson(['import_id' => $importId, 'successful' => $success, 'duplicates' => $duplicates, 'failed' => $failed],
            'Import completed.');
    }

    // -----------------------------------------------------------------------
    // Export
    // -----------------------------------------------------------------------

    public function export(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'communications_officer');
        $campaign = $this->primaryCampaign();
        $campaignId = $campaign ? (int)$campaign['id'] : 0;

        $q = trim((string) Request::input('q'));
        $params = ['c' => $campaignId];
        $where = 's.campaign_id = :c AND s.deleted_at IS NULL';
        if ($q !== '') {
            $where .= ' AND (s.full_name LIKE :q OR s.phone LIKE :q OR s.supporter_no LIKE :q)';
            $params['q'] = '%' . $q . '%';
        }

        $rows = Database::fetchAll(
            "SELECT s.supporter_no, s.full_name, s.phone, s.email, s.gender, s.address,
                    st.name AS state_name, l.name AS lga_name, w.name AS ward_name, pu.name AS pu_name,
                    s.contact_status, s.follow_up_status, s.communication_pref, s.support_level,
                    a.full_name AS agent_name, s.registration_date, s.registration_source
               FROM supporters s
               LEFT JOIN states st ON st.id = s.state_id
               LEFT JOIN lgas l ON l.id = s.lga_id
               LEFT JOIN wards w ON w.id = s.ward_id
               LEFT JOIN polling_units pu ON pu.id = s.polling_unit_id
               LEFT JOIN agents a ON a.id = s.assigned_agent_id
              WHERE $where ORDER BY s.supporter_no",
            $params);

        $headers = ['supporter_no', 'full_name', 'phone', 'email', 'gender', 'address', 'state', 'lga', 'ward', 'polling_unit', 'contact_status', 'follow_up_status', 'communication_pref', 'support_level', 'agent', 'registration_date', 'registration_source'];
        $csv = CsvService::toCsv($rows, $headers);

        $this->audit('supporter_export', 'supporter', 'supporter', null, 'Exported supporter data');
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="supporters_' . date('Ymd_His') . '.csv"');
        echo "\xEF\xBB\xBF" . $csv;
        exit;
    }

    // -----------------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------------

    /**
     * Resolve the supporter's campaign area from a selected INEC constituency
     * (constituency_id) or a manually typed name (campaign_area_name).
     * Returns the campaign_areas.id for the campaign, creating the row if needed.
     */
    private function resolveCampaignArea(int $campaignId, array $data): ?int
    {
        $name = '';
        $stateId = (int)($data['state_id'] ?? 0) ?: null;

        $constituencyId = (int)($data['constituency_id'] ?? 0);
        if ($constituencyId > 0) {
            $c = Database::fetch('SELECT id, name FROM constituencies WHERE id = :id LIMIT 1', ['id' => $constituencyId]);
            if ($c) {
                $name = trim($c['name']);
                $stateId = (int) Database::fetchColumn('SELECT state_id FROM constituencies WHERE id = :id', ['id' => $constituencyId], 0) ?: $stateId;
            }
        } elseif (trim((string)($data['campaign_area_name'] ?? '')) !== '') {
            $name = trim((string) $data['campaign_area_name']);
        }

        if ($name === '') {
            return null;
        }

        $existing = Database::fetch(
            'SELECT id FROM campaign_areas WHERE campaign_id = :c AND name = :n LIMIT 1',
            ['c' => $campaignId, 'n' => $name]);
        if ($existing) {
            return (int) $existing['id'];
        }

        return Database::insert('campaign_areas', [
            'campaign_id' => $campaignId,
            'name' => $name,
            'state_id' => $stateId,
        ]);
    }

    private function findSupporter(int $id): array
    {        $row = Database::fetch(
            'SELECT s.*, st.name AS state_name, l.name AS lga_name, w.name AS ward_name,
                    pu.name AS pu_name, pu.code AS pu_code, a.full_name AS agent_name,
                    ca.name AS area_name
               FROM supporters s
               LEFT JOIN states st ON st.id = s.state_id
               LEFT JOIN lgas l ON l.id = s.lga_id
               LEFT JOIN wards w ON w.id = s.ward_id
               LEFT JOIN polling_units pu ON pu.id = s.polling_unit_id
               LEFT JOIN agents a ON a.id = s.assigned_agent_id
               LEFT JOIN campaign_areas ca ON ca.id = s.campaign_area_id
              WHERE s.id = :id AND s.deleted_at IS NULL LIMIT 1',
            ['id' => $id]);
        if (!$row) {
            $this->errorJson('Supporter not found.', 404);
        }
        return $row;
    }

    private function activeAgents(int $campaignId): array
    {
        return Database::fetchAll(
            'SELECT a.id, a.full_name, a.agent_code FROM agents a
              WHERE a.campaign_id = :c AND a.status = "active" ORDER BY a.full_name',
            ['c' => $campaignId]);
    }

    private function generateSupporterNo(array $campaign): string
    {
        $next = Database::fetchColumn('SELECT COUNT(*) + 1 FROM supporters WHERE campaign_id = :c', ['c' => (int)$campaign['id']]);
        $prefix = 'VTS' . str_pad((string)($campaign['id'] ?? 0), 2, '0', STR_PAD_LEFT);
        return sprintf('%s-%04d-%05d', $prefix, date('Y'), $next);
    }

    private function generateSupporterNoById(int $campaignId): string
    {
        $next = Database::fetchColumn('SELECT COUNT(*) + 1 FROM supporters WHERE campaign_id = :c', ['c' => $campaignId]);
        return sprintf('VTS%02d-%04d-%05d', $campaignId, date('Y'), $next);
    }
}
