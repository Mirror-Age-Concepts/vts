<?php

declare(strict_types=1);

namespace Vts\Controllers;

use Vts\Core\Auth;
use Vts\Core\Controller;
use Vts\Core\Database;
use Vts\Core\Request;
use Vts\Core\Validator;

class AgentController extends Controller
{
    public function index(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator', 'election_officer', 'event_manager');
        $campaign = $this->primaryCampaign();
        $campaignId = $campaign ? (int)$campaign['id'] : 0;

        $q = trim((string) Request::input('q'));
        $status = (string) Request::input('status');
        $where = ['a.deleted_at IS NULL'];
        $params = [];
        if ($campaignId) {
            $where[] = 'a.campaign_id = :c';
            $params['c'] = $campaignId;
        }
        if ($q !== '') {
            $where[] = '(a.full_name LIKE :q OR a.phone LIKE :q OR a.agent_code LIKE :q)';
            $params['q'] = '%' . $q . '%';
        }
        if ($status !== '') {
            $where[] = 'a.status = :st';
            $params['st'] = $status;
        }

        $sql = 'SELECT a.*, u.email AS user_email,
                       (SELECT COUNT(*) FROM canvassing c WHERE c.agent_id = a.id) AS activities,
                       (SELECT COUNT(*) FROM followups f WHERE f.assigned_to_agent_id = a.id AND f.status NOT IN ("completed","cancelled")) AS open_followups,
                       (SELECT GROUP_CONCAT(l.name ORDER BY l.name SEPARATOR ", ")
                          FROM agent_assignments aa JOIN lgas l ON l.id = aa.lga_id
                         WHERE aa.agent_id = a.id AND aa.status = "active") AS assigned_lgas
                  FROM agents a
                  LEFT JOIN users u ON u.id = a.user_id
                 WHERE ' . implode(' AND ', $where) . '
                 ORDER BY a.created_at DESC';

        $count = 'SELECT COUNT(*) FROM agents a WHERE ' . implode(' AND ', $where);
        $pagination = $this->paginate($sql, $params, $count, $params, 25);

        $this->render('agents/index', [
            'pageTitle' => 'Field Agents',
            'pagination' => $pagination,
            'q' => $q,
            'status' => $status,
        ]);
    }

    public function create(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager');
        $campaign = $this->primaryCampaign();
        $campaigns = Database::fetchAll(
            'SELECT id, name, election_type, is_primary FROM campaigns WHERE deleted_at IS NULL ORDER BY is_primary DESC, name');
        if (!$campaigns) {
            $this->flash('warning', 'Create a campaign before registering agents.');
            $this->redirect('campaigns');
        }
        $states = Database::fetchAll('SELECT id, name FROM states ORDER BY name');
        $areas = Database::fetchAll('SELECT id, name FROM campaign_areas WHERE campaign_id = :c ORDER BY name', ['c' => $campaign ? (int)$campaign['id'] : 0]);
        $this->render('agents/form', [
            'pageTitle' => 'Register Agent',
            'campaign' => $campaign,
            'campaigns' => $campaigns,
            'agent' => null,
            'states' => $states,
            'areas' => $areas,
        ]);
    }

    public function store(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager');
        $campaign = $this->primaryCampaign();
        $data = Request::all();
        $errors = Validator::validate($data, [
            'full_name' => 'required|max:190',
            'phone' => 'required|phone',
        ]);
        if ($errors) {
            $this->errorJson('Please fix the highlighted fields.', 422, $errors);
        }

        $campaignId = (int)($data['campaign_id'] ?? 0);
        if ($campaignId <= 0 && $campaign) {
            $campaignId = (int)$campaign['id'];
        }
        $campaignRow = Database::fetch('SELECT id FROM campaigns WHERE id = :id AND deleted_at IS NULL', ['id' => $campaignId]);
        if (!$campaignRow) {
            $this->errorJson('Please select a campaign.', 422);
        }

        $agentCode = $this->generateAgentCode($campaignId);

        $agentId = Database::insert('agents', [
            'campaign_id' => $campaignId,
            'agent_code' => $agentCode,
            'full_name' => trim($data['full_name']),
            'phone' => normalize_phone($data['phone']),
            'email' => strtolower(trim($data['email'] ?? '')) ?: null,
            'verified' => 0,
            'status' => 'pending',
            'created_by' => Auth::id(),
        ]);

        // Optionally create a login account for the agent
        if (!empty($data['create_account']) && !empty($data['email'])) {
            $this->createAgentUser($agentId, $data);
        }

        $this->audit('agent_create', 'agent', 'agent', $agentId, "Registered agent: {$data['full_name']} ({$agentCode})");
        $this->successJson(['id' => $agentId, 'agent_code' => $agentCode], 'Agent registered.');
    }

    public function show(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator', 'election_officer');
        $agent = $this->findAgent((int)$id);
        $assignments = Database::fetchAll(
            'SELECT aa.*, s.name AS state_name, l.name AS lga_name, w.name AS ward_name, pu.name AS pu_name, ca.name AS area_name
               FROM agent_assignments aa
               LEFT JOIN states s ON s.id = aa.state_id
               LEFT JOIN lgas l ON l.id = aa.lga_id
               LEFT JOIN wards w ON w.id = aa.ward_id
               LEFT JOIN polling_units pu ON pu.id = aa.polling_unit_id
               LEFT JOIN campaign_areas ca ON ca.id = aa.campaign_area_id
              WHERE aa.agent_id = :id AND aa.status = "active"',
            ['id' => (int)$id]);
        $activities = Database::fetchAll(
            'SELECT c.*, s.full_name AS supporter_name FROM canvassing c
              LEFT JOIN supporters s ON s.id = c.supporter_id
              WHERE c.agent_id = :id ORDER BY c.activity_date DESC LIMIT 20',
            ['id' => (int)$id]);
        $stats = [
            'activities' => (int) Database::fetchColumn('SELECT COUNT(*) FROM canvassing WHERE agent_id = :id', ['id' => (int)$id]),
            'contacts_handled' => (int) Database::fetchColumn('SELECT COUNT(DISTINCT supporter_id) FROM canvassing WHERE agent_id = :id', ['id' => (int)$id]),
            'open_followups' => (int) Database::fetchColumn('SELECT COUNT(*) FROM followups WHERE assigned_to_agent_id = :id AND status NOT IN ("completed","cancelled")', ['id' => (int)$id]),
            'completed_followups' => (int) Database::fetchColumn('SELECT COUNT(*) FROM followups WHERE assigned_to_agent_id = :id AND status = "completed"', ['id' => (int)$id]),
        ];
        $states = Database::fetchAll('SELECT id, name FROM states ORDER BY name');
        $lgas = $assignments[0]['lga_id'] ?? null;
        $this->render('agents/show', [
            'pageTitle' => 'Agent Profile',
            'agent' => $agent,
            'assignments' => $assignments,
            'activities' => $activities,
            'stats' => $stats,
            'states' => $states,
        ]);
    }

    public function edit(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager');
        $agent = $this->findAgent((int)$id);
        $campaign = $this->primaryCampaign();
        $campaigns = Database::fetchAll(
            'SELECT id, name, election_type, is_primary FROM campaigns WHERE deleted_at IS NULL ORDER BY is_primary DESC, name');
        $states = Database::fetchAll('SELECT id, name FROM states ORDER BY name');
        $areas = Database::fetchAll('SELECT id, name FROM campaign_areas WHERE campaign_id = :c ORDER BY name', ['c' => (int)$agent['campaign_id']]);
        $this->render('agents/form', [
            'pageTitle' => 'Edit Agent',
            'campaign' => $campaign,
            'campaigns' => $campaigns,
            'agent' => $agent,
            'states' => $states,
            'areas' => $areas,
        ]);
    }

    public function update(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager');
        $agent = $this->findAgent((int)$id);
        $data = Request::all();
        $errors = Validator::validate($data, [
            'full_name' => 'required|max:190',
            'phone' => 'required|phone',
        ]);
        if ($errors) {
            $this->errorJson('Please fix the highlighted fields.', 422, $errors);
        }
        Database::update('agents', [
            'full_name' => trim($data['full_name']),
            'phone' => normalize_phone($data['phone']),
            'email' => strtolower(trim($data['email'] ?? '')) ?: null,
        ], 'id = :id', ['id' => (int)$id]);
        $this->audit('agent_update', 'agent', 'agent', (int)$id, 'Updated agent profile');
        $this->successJson(['id' => (int)$id], 'Agent updated.');
    }

    public function changeStatus(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator');
        $agent = $this->findAgent((int)$id);
        $status = (string) Request::input('status');
        if (!in_array($status, ['pending', 'active', 'suspended', 'inactive'], true)) {
            $this->errorJson('Invalid status.');
        }
        Database::update('agents', ['status' => $status], 'id = :id', ['id' => (int)$id]);
        if ($status === 'suspended' || $status === 'inactive') {
            Database::update('agent_assignments', ['status' => 'inactive'], 'agent_id = :id', ['id' => (int)$id]);
        }
        $this->audit('agent_status', 'agent', 'agent', (int)$id, "Status changed to $status");
        $this->successJson([], 'Agent status updated.');
    }

    public function verify(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager');
        $agent = $this->findAgent((int)$id);
        $verified = (int)$agent['verified'] === 1 ? 0 : 1;
        Database::update('agents', ['verified' => $verified], 'id = :id', ['id' => (int)$id]);
        $this->audit('agent_verify', 'agent', 'agent', (int)$id, $verified ? 'Verified agent' : 'Unverified agent');
        $this->successJson(['verified' => $verified], $verified ? 'Agent verified.' : 'Verification removed.');
    }

    public function assignArea(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'election_officer');
        $agent = $this->findAgent((int)$id);
        $data = Request::all();
        $stateId = (int)($data['state_id'] ?? 0);
        $lgaId = (int)($data['lga_id'] ?? 0);
        $wardId = (int)($data['ward_id'] ?? 0);
        $puId = (int)($data['polling_unit_id'] ?? 0);
        $areaId = (int)($data['campaign_area_id'] ?? 0);

        if ($stateId <= 0 && $lgaId <= 0 && $wardId <= 0 && $areaId <= 0) {
            $this->errorJson('Select at least one geographic level.');
        }

        Database::insert('agent_assignments', [
            'agent_id' => (int)$id,
            'campaign_id' => (int)$agent['campaign_id'],
            'state_id' => $stateId ?: null,
            'lga_id' => $lgaId ?: null,
            'ward_id' => $wardId ?: null,
            'polling_unit_id' => $puId ?: null,
            'campaign_area_id' => $areaId ?: null,
            'assigned_by' => Auth::id(),
        ]);
        Database::update('agents', ['status' => 'active'], 'id = :id', ['id' => (int)$id]);
        $this->audit('agent_assign_area', 'agent', 'agent', (int)$id, 'Assigned geographic area to agent');
        $this->successJson([], 'Area assigned to agent.');
    }

    private function findAgent(int $id): array
    {
        $agent = Database::fetch('SELECT a.*, u.email AS user_email FROM agents a LEFT JOIN users u ON u.id = a.user_id WHERE a.id = :id AND a.deleted_at IS NULL LIMIT 1', ['id' => $id]);
        if (!$agent) {
            $this->errorJson('Agent not found.', 404);
        }
        return $agent;
    }

    private function generateAgentCode(int $campaignId): string
    {
        $next = Database::fetchColumn('SELECT COUNT(*) + 1 FROM agents WHERE campaign_id = :c', ['c' => $campaignId]);
        return sprintf('AGT%02d%04d', $campaignId, $next);
    }

    private function createAgentUser(int $agentId, array $data): void
    {
        $email = strtolower(trim($data['email']));
        if (Database::fetch('SELECT id FROM users WHERE email = :e', ['e' => $email])) {
            return;
        }
        $role = Database::fetch('SELECT id FROM roles WHERE `key` = "field_agent"');
        if (!$role) {
            return;
        }
        $password = 'Agent@' . bin2hex(random_bytes(3));
        $userId = Database::insert('users', [
            'first_name' => explode(' ', trim($data['full_name']))[0],
            'last_name' => implode(' ', array_slice(explode(' ', trim($data['full_name'])), 1)) ?: 'Agent',
            'email' => $email,
            'phone' => normalize_phone($data['phone']),
            'password_hash' => Auth::hashPassword($password),
            'status' => 1,
            'must_change_password' => 1,
            'created_by' => Auth::id(),
        ]);
        Database::insert('user_roles', ['user_id' => $userId, 'role_id' => (int)$role['id']]);
        Database::update('agents', ['user_id' => $userId], 'id = :id', ['id' => $agentId]);
        $this->successJson(['id' => $agentId, 'login' => $email, 'temp_password' => $password],
            'Agent registered with a login account.');
    }
}
