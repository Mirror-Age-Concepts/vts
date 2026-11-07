<?php

declare(strict_types=1);

namespace Vts\Controllers;

use Vts\Core\Auth;
use Vts\Core\Controller;
use Vts\Core\Database;
use Vts\Core\Request;
use Vts\Core\Validator;

class FollowupController extends Controller
{
    private const PRIORITIES = ['low', 'normal', 'high', 'urgent'];

    public function index(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator', 'field_agent', 'auditor');
        $campaign = $this->primaryCampaign();
        $campaignId = $campaign ? (int)$campaign['id'] : 0;

        $status = (string) Request::input('status');
        $priority = (string) Request::input('priority');
        $assignedToMe = (int) Request::input('mine', 0);

        $where = ['f.campaign_id = :campaignId'];
        $params = ['campaignId' => $campaignId];
        if ($status !== '') {
            $where[] = 'f.status = :status';
            $params['status'] = $status;
        }
        if ($priority !== '') {
            $where[] = 'f.priority = :priority';
            $params['priority'] = $priority;
        }
        if ($assignedToMe) {
            $agent = Database::fetch('SELECT id FROM agents WHERE user_id = :uid LIMIT 1', ['uid' => Auth::id()]);
            $agentId = $agent ? (int)$agent['id'] : 0;
            $where[] = '(f.assigned_to_user_id = :uid OR f.assigned_to_agent_id = :aid)';
            $params['uid'] = Auth::id();
            $params['aid'] = $agentId ?: -1;
        }
        $whereSql = implode(' AND ', $where);

        $sql = "SELECT f.*, s.full_name AS supporter_name, s.supporter_no, a.full_name AS agent_name,
                       u.first_name AS user_first, u.last_name AS user_last
                  FROM followups f
                  LEFT JOIN supporters s ON s.id = f.supporter_id
                  LEFT JOIN agents a ON a.id = f.assigned_to_agent_id
                  LEFT JOIN users u ON u.id = f.assigned_to_user_id
                 WHERE $whereSql
                 ORDER BY f.status != 'completed', f.due_date IS NULL, f.due_date ASC, f.priority DESC, f.created_at DESC";
        $count = "SELECT COUNT(*) FROM followups f WHERE $whereSql";
        $pagination = $this->paginate($sql, $params, $count, $params, 25);

        $this->render('followups/index', [
            'pageTitle' => 'Follow-ups',
            'pageSubtitle' => $campaign ? $campaign['name'] : '',
            'pagination' => $pagination,
            'status' => $status,
            'priority' => $priority,
            'assignedToMe' => $assignedToMe,
            'priorities' => self::PRIORITIES,
        ]);
    }

    public function create(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator', 'field_agent');
        $campaign = $this->primaryCampaign();
        if (!$campaign) {
            $this->flash('warning', 'Create a campaign first.');
            $this->redirect('campaigns');
        }
        $campaignId = (int)$campaign['id'];
        $preselectedSupporter = (int) Request::input('supporter_id', 0);

        $supporters = Database::fetchAll(
            'SELECT id, full_name, supporter_no FROM supporters WHERE campaign_id = :c AND deleted_at IS NULL ORDER BY full_name',
            ['c' => $campaignId]);
        $agents = Database::fetchAll(
            'SELECT id, full_name, agent_code FROM agents WHERE campaign_id = :c AND status = "active" ORDER BY full_name',
            ['c' => $campaignId]);
        $users = Database::fetchAll(
            'SELECT DISTINCT u.id, u.first_name, u.last_name FROM users u
              JOIN user_roles ur ON ur.user_id = u.id
              JOIN roles r ON r.id = ur.role_id
             WHERE u.deleted_at IS NULL AND r.`key` IN ("lga_coordinator","ward_coordinator","field_agent","election_officer")
             ORDER BY u.first_name');
        $canvassing = Database::fetchAll(
            'SELECT c.id, c.activity_date, c.outcome, s.full_name AS supporter_name
               FROM canvassing c LEFT JOIN supporters s ON s.id = c.supporter_id
              WHERE c.campaign_id = :c AND c.follow_up_required = 1 ORDER BY c.activity_date DESC LIMIT 100',
            ['c' => $campaignId]);

        $this->render('followups/form', [
            'pageTitle' => 'Create Follow-up',
            'campaign' => $campaign,
            'supporters' => $supporters,
            'agents' => $agents,
            'users' => $users,
            'canvassing' => $canvassing,
            'preselectedSupporter' => $preselectedSupporter,
            'priorities' => self::PRIORITIES,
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
            'supporter_id' => 'required|numeric',
            'title' => 'required|max:190',
            'priority' => 'required|in:' . implode(',', self::PRIORITIES),
        ]);
        if ($errors) {
            $this->errorJson('Please fix the highlighted fields.', 422, $errors);
        }

        $id = Database::insert('followups', [
            'campaign_id' => (int)$campaign['id'],
            'supporter_id' => (int)$data['supporter_id'],
            'canvassing_id' => (int)($data['canvassing_id'] ?? 0) ?: null,
            'assigned_to_agent_id' => (int)($data['assigned_to_agent_id'] ?? 0) ?: null,
            'assigned_to_user_id' => (int)($data['assigned_to_user_id'] ?? 0) ?: null,
            'title' => trim($data['title']),
            'description' => ($data['description'] ?? '') !== '' ? trim($data['description']) : null,
            'priority' => $data['priority'],
            'due_date' => ($data['due_date'] ?? '') !== '' && strtotime($data['due_date']) ? date('Y-m-d', strtotime($data['due_date'])) : null,
            'reminder_at' => ($data['reminder_at'] ?? '') !== '' && strtotime($data['reminder_at']) ? date('Y-m-d H:i:s', strtotime($data['reminder_at'])) : null,
            'status' => 'pending',
            'created_by' => Auth::id(),
        ]);

        Database::update('supporters', ['follow_up_status' => 'pending'], 'id = :id', ['id' => (int)$data['supporter_id']]);
        Database::insert('contact_history', [
            'supporter_id' => (int)$data['supporter_id'],
            'user_id' => Auth::id(),
            'action' => 'follow_up_created',
            'details' => 'Follow-up created: ' . trim($data['title']),
        ]);
        $this->audit('followup_create', 'followup', 'followup', $id, 'Created follow-up: ' . trim($data['title']));
        $this->successJson(['id' => $id], 'Follow-up created.');
    }

    public function show(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator', 'field_agent', 'auditor');
        $followup = $this->findFollowup((int)$id);
        $history = Database::fetchAll(
            'SELECT ch.*, u.first_name AS user_first, u.last_name AS user_last
               FROM contact_history ch LEFT JOIN users u ON u.id = ch.user_id
              WHERE ch.supporter_id = :id ORDER BY ch.created_at DESC LIMIT 5',
            ['id' => (int)$followup['supporter_id']]);
        $this->render('followups/show', [
            'pageTitle' => 'Follow-up',
            'followup' => $followup,
            'history' => $history,
        ]);
    }

    public function edit(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator');
        $followup = $this->findFollowup((int)$id);
        $campaign = $this->primaryCampaign();
        $campaignId = $campaign ? (int)$campaign['id'] : 0;
        $supporters = Database::fetchAll(
            'SELECT id, full_name, supporter_no FROM supporters WHERE campaign_id = :c AND deleted_at IS NULL ORDER BY full_name',
            ['c' => $campaignId]);
        $agents = Database::fetchAll(
            'SELECT id, full_name, agent_code FROM agents WHERE campaign_id = :c AND status = "active" ORDER BY full_name',
            ['c' => $campaignId]);
        $users = Database::fetchAll(
            'SELECT DISTINCT u.id, u.first_name, u.last_name FROM users u
              JOIN user_roles ur ON ur.user_id = u.id
              JOIN roles r ON r.id = ur.role_id
             WHERE u.deleted_at IS NULL AND r.`key` IN ("lga_coordinator","ward_coordinator","field_agent","election_officer")
             ORDER BY u.first_name');

        $this->render('followups/form', [
            'pageTitle' => 'Edit Follow-up',
            'campaign' => $campaign,
            'followup' => $followup,
            'supporters' => $supporters,
            'agents' => $agents,
            'users' => $users,
            'canvassing' => [],
            'preselectedSupporter' => (int)$followup['supporter_id'],
            'priorities' => self::PRIORITIES,
        ]);
    }

    public function update(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator');
        $followup = $this->findFollowup((int)$id);
        $data = Request::all();
        $errors = Validator::validate($data, [
            'title' => 'required|max:190',
            'priority' => 'required|in:' . implode(',', self::PRIORITIES),
        ]);
        if ($errors) {
            $this->errorJson('Please fix the highlighted fields.', 422, $errors);
        }
        Database::update('followups', [
            'title' => trim($data['title']),
            'description' => ($data['description'] ?? '') !== '' ? trim($data['description']) : null,
            'priority' => $data['priority'],
            'due_date' => ($data['due_date'] ?? '') !== '' && strtotime($data['due_date']) ? date('Y-m-d', strtotime($data['due_date'])) : null,
            'reminder_at' => ($data['reminder_at'] ?? '') !== '' && strtotime($data['reminder_at']) ? date('Y-m-d H:i:s', strtotime($data['reminder_at'])) : null,
            'assigned_to_agent_id' => (int)($data['assigned_to_agent_id'] ?? 0) ?: null,
            'assigned_to_user_id' => (int)($data['assigned_to_user_id'] ?? 0) ?: null,
        ], 'id = :id', ['id' => (int)$id]);
        $this->audit('followup_update', 'followup', 'followup', (int)$id, 'Updated follow-up');
        $this->successJson([], 'Follow-up updated.');
    }

    public function complete(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator', 'field_agent');
        $followup = $this->findFollowup((int)$id);
        $result = trim((string) Request::input('result', ''));
        Database::update('followups', [
            'status' => 'completed',
            'result' => $result !== '' ? $result : null,
            'completed_at' => now_sql(),
        ], 'id = :id', ['id' => (int)$id]);
        Database::update('supporters', ['follow_up_status' => 'completed'], 'id = :id', ['id' => (int)$followup['supporter_id']]);
        Database::insert('contact_history', [
            'supporter_id' => (int)$followup['supporter_id'],
            'user_id' => Auth::id(),
            'action' => 'follow_up_completed',
            'details' => $result !== '' ? $result : 'Follow-up completed',
        ]);
        $this->audit('followup_complete', 'followup', 'followup', (int)$id, 'Completed follow-up');
        $this->successJson([], 'Follow-up completed.');
    }

    public function start(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator', 'field_agent');
        $followup = $this->findFollowup((int)$id);
        if (in_array($followup['status'], ['completed', 'cancelled'], true)) {
            $this->errorJson('This follow-up is already closed.', 422);
        }
        Database::update('followups', [
            'status' => 'in_progress',
            'started_at' => now_sql(),
        ], 'id = :id', ['id' => (int)$id]);
        $this->audit('followup_start', 'followup', 'followup', (int)$id, 'Started working on follow-up');
        $this->successJson([], 'Follow-up marked as in progress.');
    }

    public function cancel(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator');
        $followup = $this->findFollowup((int)$id);
        if (in_array($followup['status'], ['completed', 'cancelled'], true)) {
            $this->errorJson('This follow-up is already closed.', 422);
        }
        $reason = trim((string) Request::input('reason', ''));
        Database::update('followups', [
            'status' => 'cancelled',
            'cancelled_at' => now_sql(),
            'cancelled_reason' => $reason !== '' ? $reason : null,
        ], 'id = :id', ['id' => (int)$id]);
        $this->audit('followup_cancel', 'followup', 'followup', (int)$id, $reason !== '' ? $reason : 'Cancelled follow-up');
        $this->successJson([], 'Follow-up cancelled.');
    }

    private function findFollowup(int $id): array
    {
        $row = Database::fetch(
            'SELECT f.*, s.full_name AS supporter_name, s.supporter_no, s.phone AS supporter_phone,
                    a.full_name AS agent_name, u.first_name AS user_first, u.last_name AS user_last
               FROM followups f
               LEFT JOIN supporters s ON s.id = f.supporter_id
               LEFT JOIN agents a ON a.id = f.assigned_to_agent_id
               LEFT JOIN users u ON u.id = f.assigned_to_user_id
              WHERE f.id = :id LIMIT 1',
            ['id' => $id]);
        if (!$row) {
            $this->errorJson('Follow-up not found.', 404);
        }
        return $row;
    }
}
