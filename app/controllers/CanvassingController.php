<?php

declare(strict_types=1);

namespace Vts\Controllers;

use Vts\Core\Auth;
use Vts\Core\Controller;
use Vts\Core\Database;
use Vts\Core\Request;
use Vts\Core\Validator;

class CanvassingController extends Controller
{
    private const OUTCOMES = ['contacted', 'no_response', 'unavailable', 'follow_up_required', 'requested_info', 'opted_out', 'other'];
    private const TYPES = ['door_knock', 'phone', 'meeting', 'rally', 'community', 'other'];

    public function index(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator', 'field_agent', 'election_officer', 'auditor');
        $campaign = $this->primaryCampaign();
        $campaignId = $campaign ? (int)$campaign['id'] : 0;

        $q = trim((string) Request::input('q'));
        $outcome = (string) Request::input('outcome');
        $agentFilter = (int) Request::input('agent', 0);
        $dateFrom = (string) Request::input('from');

        $where = ['c.campaign_id = :campaignId'];
        $params = ['campaignId' => $campaignId];
        if ($q !== '') {
            $where[] = '(s.full_name LIKE :q OR s.phone LIKE :q OR s.supporter_no LIKE :q OR a.full_name LIKE :q)';
            $params['q'] = '%' . $q . '%';
        }
        if ($outcome !== '') {
            $where[] = 'c.outcome = :outcome';
            $params['outcome'] = $outcome;
        }
        if ($agentFilter) {
            $where[] = 'c.agent_id = :agent';
            $params['agent'] = $agentFilter;
        }
        if ($dateFrom !== '' && strtotime($dateFrom)) {
            $where[] = 'DATE(c.activity_date) >= :from';
            $params['from'] = date('Y-m-d', strtotime($dateFrom));
        }
        $whereSql = implode(' AND ', $where);

        $sql = "SELECT c.*, s.full_name AS supporter_name, s.supporter_no, a.full_name AS agent_name,
                       u.first_name AS user_first, u.last_name AS user_last
                  FROM canvassing c
                  LEFT JOIN supporters s ON s.id = c.supporter_id
                  LEFT JOIN agents a ON a.id = c.agent_id
                  LEFT JOIN users u ON u.id = c.user_id
                 WHERE $whereSql
                 ORDER BY c.activity_date DESC";
        $count = "SELECT COUNT(*) FROM canvassing c
                  LEFT JOIN supporters s ON s.id = c.supporter_id
                  LEFT JOIN agents a ON a.id = c.agent_id
                 WHERE $whereSql";
        $pagination = $this->paginate($sql, $params, $count, $params, 25);

        $agents = Database::fetchAll(
            'SELECT id, full_name FROM agents WHERE campaign_id = :c AND status = "active" ORDER BY full_name',
            ['c' => $campaignId]);

        $this->render('canvassing/index', [
            'pageTitle' => 'Canvassing',
            'pageSubtitle' => $campaign ? $campaign['name'] : '',
            'pagination' => $pagination,
            'agents' => $agents,
            'q' => $q,
            'outcome' => $outcome,
            'agentFilter' => $agentFilter,
            'dateFrom' => $dateFrom,
            'outcomes' => self::OUTCOMES,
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

        $this->render('canvassing/form', [
            'pageTitle' => 'Record Canvassing',
            'campaign' => $campaign,
            'supporters' => $supporters,
            'agents' => $agents,
            'preselectedSupporter' => $preselectedSupporter,
            'types' => self::TYPES,
            'outcomes' => self::OUTCOMES,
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
            'activity_date' => 'required|date',
            'activity_type' => 'required|in:' . implode(',', self::TYPES),
            'outcome' => 'required|in:' . implode(',', self::OUTCOMES),
        ]);
        if ($errors) {
            $this->errorJson('Please fix the highlighted fields.', 422, $errors);
        }

        $supporterId = (int)($data['supporter_id'] ?? 0) ?: null;
        $agentId = (int)($data['agent_id'] ?? 0) ?: null;
        $followUpRequired = in_array((string)($data['follow_up_required'] ?? '0'), ['1', 'on', 'true'], true) ? 1 : 0;

        $activityId = Database::insert('canvassing', [
            'campaign_id' => (int)$campaign['id'],
            'supporter_id' => $supporterId,
            'agent_id' => $agentId,
            'user_id' => Auth::id(),
            'activity_date' => date('Y-m-d H:i:s', strtotime($data['activity_date'])),
            'activity_type' => $data['activity_type'],
            'outcome' => $data['outcome'],
            'outcome_detail' => ($data['outcome_detail'] ?? '') !== '' ? trim($data['outcome_detail']) : null,
            'notes' => ($data['notes'] ?? '') !== '' ? trim($data['notes']) : null,
            'location_lat' => ($data['location_lat'] ?? '') !== '' ? (float)$data['location_lat'] : null,
            'location_lng' => ($data['location_lng'] ?? '') !== '' ? (float)$data['location_lng'] : null,
            'follow_up_required' => $followUpRequired,
            'created_by' => Auth::id(),
        ]);

        if ($supporterId) {
            $contactStatus = $data['outcome'] === 'opted_out' ? 'opted_out'
                : ($data['outcome'] === 'follow_up_required' ? 'follow_up' : 'contacted');
            Database::update('supporters', [
                'contact_status' => $contactStatus,
                'follow_up_status' => $followUpRequired ? 'pending' : 'none',
            ], 'id = :id', ['id' => $supporterId]);

            Database::insert('contact_history', [
                'supporter_id' => $supporterId,
                'user_id' => Auth::id(),
                'action' => 'canvassed',
                'details' => 'Canvassing ' . str_replace('_', ' ', $data['activity_type']) . ' → ' . str_replace('_', ' ', $data['outcome']),
            ]);

            if ($followUpRequired) {
                Database::insert('followups', [
                    'campaign_id' => (int)$campaign['id'],
                    'supporter_id' => $supporterId,
                    'canvassing_id' => $activityId,
                    'assigned_to_agent_id' => $agentId,
                    'title' => 'Follow-up after ' . str_replace('_', ' ', $data['activity_type']) . ' (' . str_replace('_', ' ', $data['outcome']) . ')',
                    'description' => ($data['notes'] ?? '') !== '' ? trim($data['notes']) : null,
                    'priority' => 'normal',
                    'status' => 'pending',
                    'created_by' => Auth::id(),
                ]);
            }
        }

        $this->audit('canvassing_create', 'canvassing', 'canvassing', $activityId,
            'Recorded ' . $data['activity_type'] . ' → ' . $data['outcome']);
        $this->successJson(['id' => $activityId], 'Canvassing activity recorded.');
    }

    public function show(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator', 'field_agent', 'auditor');
        $activity = Database::fetch(
            'SELECT c.*, s.full_name AS supporter_name, s.supporter_no, s.phone AS supporter_phone,
                    a.full_name AS agent_name, u.first_name AS user_first, u.last_name AS user_last
               FROM canvassing c
               LEFT JOIN supporters s ON s.id = c.supporter_id
               LEFT JOIN agents a ON a.id = c.agent_id
               LEFT JOIN users u ON u.id = c.user_id
              WHERE c.id = :id LIMIT 1',
            ['id' => (int)$id]);
        if (!$activity) {
            $this->errorJson('Activity not found.', 404);
        }
        $followups = Database::fetchAll(
            'SELECT f.*, a.full_name AS agent_name FROM followups f LEFT JOIN agents a ON a.id = f.assigned_to_agent_id
              WHERE f.canvassing_id = :id',
            ['id' => (int)$id]);
        $this->render('canvassing/show', [
            'pageTitle' => 'Canvassing Activity',
            'activity' => $activity,
            'followups' => $followups,
        ]);
    }
}
