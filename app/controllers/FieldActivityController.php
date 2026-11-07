<?php

declare(strict_types=1);

namespace Vts\Controllers;

use Vts\Core\Auth;
use Vts\Core\Controller;
use Vts\Core\Database;
use Vts\Core\Request;

/**
 * Module 10 — GPS & Field Activity.
 *
 * GPS is used to support authorized field operations (agent check-in/out,
 * activity start/end, captured coordinates) and never to covertly track
 * individual supporters.
 */
class FieldActivityController extends Controller
{
    private const TYPES = ['field_work', 'canvassing', 'meeting', 'rally', 'community', 'supervision', 'other'];
    private const MANAGER_ROLES = ['super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator'];

    public function index(): void
    {
        Auth::requireRole(...array_merge(self::MANAGER_ROLES, ['field_agent']));
        $campaign = $this->primaryCampaign();
        $campaignId = $campaign ? (int)$campaign['id'] : 0;

        $isManager = Auth::hasRole(...self::MANAGER_ROLES);
        $myAgent = $isManager ? null : $this->myAgent();
        $agentFilter = $isManager ? (int) Request::input('agent', 0) : 0;

        $where = ['fa.campaign_id = :campaignId'];
        $params = ['campaignId' => $campaignId];
        if (!$isManager && $myAgent) {
            $where[] = 'fa.agent_id = :agentId';
            $params['agentId'] = (int)$myAgent['id'];
        } elseif (!$isManager) {
            $where[] = 'fa.agent_id = -1';
        }
        if ($agentFilter) {
            $where[] = 'fa.agent_id = :agentFilter';
            $params['agentFilter'] = $agentFilter;
        }
        $whereSql = implode(' AND ', $where);

        $sql = "SELECT fa.*, a.full_name AS agent_name, a.agent_code,
                       (SELECT COUNT(*) FROM gps_logs g WHERE g.field_activity_id = fa.id) AS gps_points
                  FROM field_activities fa
                  LEFT JOIN agents a ON a.id = fa.agent_id
                 WHERE $whereSql
                 ORDER BY fa.started_at DESC";
        $count = "SELECT COUNT(*) FROM field_activities fa WHERE $whereSql";
        $pagination = $this->paginate($sql, $params, $count, $params, 25);

        $activeSession = $myAgent
            ? Database::fetch(
                'SELECT * FROM field_activities WHERE agent_id = :a AND status = "started" ORDER BY started_at DESC LIMIT 1',
                ['a' => (int)$myAgent['id']]
            )
            : null;

        $agents = $isManager && $campaignId
            ? Database::fetchAll(
                'SELECT id, full_name, agent_code FROM agents WHERE campaign_id = :c AND status = "active" ORDER BY full_name',
                ['c' => $campaignId]
            )
            : [];

        $this->render('field_activities/index', [
            'pageTitle' => 'Field Activity & GPS',
            'pageSubtitle' => $campaign ? $campaign['name'] : '',
            'campaign' => $campaign,
            'pagination' => $pagination,
            'activeSession' => $activeSession,
            'myAgent' => $myAgent,
            'agents' => $agents,
            'agentFilter' => $agentFilter,
            'isManager' => $isManager,
            'types' => self::TYPES,
        ]);
    }

    public function show(string $id): void
    {
        Auth::requireRole(...array_merge(self::MANAGER_ROLES, ['field_agent', 'auditor']));
        $activity = Database::fetch(
            'SELECT fa.*, a.full_name AS agent_name, a.agent_code, u.first_name AS user_first, u.last_name AS user_last
               FROM field_activities fa
               LEFT JOIN agents a ON a.id = fa.agent_id
               LEFT JOIN users u ON u.id = a.user_id
              WHERE fa.id = :id LIMIT 1',
            ['id' => (int)$id]
        );
        if (!$activity) {
            $this->errorJson('Field activity not found.', 404);
        }

        $points = Database::fetchAll(
            'SELECT * FROM gps_logs WHERE field_activity_id = :id ORDER BY captured_at ASC',
            ['id' => (int)$id]
        );
        $assignments = Database::fetchAll(
            'SELECT aa.*, l.name AS lga_name, w.name AS ward_name, pu.name AS pu_name, ca.name AS area_name
               FROM agent_assignments aa
               LEFT JOIN lgas l ON l.id = aa.lga_id
               LEFT JOIN wards w ON w.id = aa.ward_id
               LEFT JOIN polling_units pu ON pu.id = aa.polling_unit_id
               LEFT JOIN campaign_areas ca ON ca.id = aa.campaign_area_id
              WHERE aa.agent_id = :aid AND aa.status = "active"',
            ['aid' => (int)$activity['agent_id']]
        );

        $this->render('field_activities/show', [
            'pageTitle' => 'Field Activity',
            'activity' => $activity,
            'points' => $points,
            'assignments' => $assignments,
        ]);
    }

    public function start(): void
    {
        Auth::requireRole(...array_merge(self::MANAGER_ROLES, ['field_agent']));
        $campaign = $this->primaryCampaign();
        if (!$campaign) {
            $this->errorJson('Create a campaign first.', 422);
        }
        $uid = (int) Auth::id();
        $isManager = Auth::hasRole(...self::MANAGER_ROLES);

        $agent = $isManager
            ? Database::fetch(
                'SELECT * FROM agents WHERE id = :id AND deleted_at IS NULL LIMIT 1',
                ['id' => (int) Request::input('agent_id', 0)]
            )
            : $this->myAgent();
        if (!$agent) {
            $this->errorJson('No verified agent record is linked to this account. Contact the administrator.', 422);
        }

        $open = Database::fetch(
            'SELECT id FROM field_activities WHERE agent_id = :a AND status = "started" LIMIT 1',
            ['a' => (int)$agent['id']]
        );
        if ($open) {
            $this->errorJson('This agent already has an active field activity. End it first.', 422);
        }

        $type = (string) Request::input('activity_type');
        if (!in_array($type, self::TYPES, true)) {
            $type = 'field_work';
        }
        $notes = trim((string) Request::input('notes'));

        $activityId = Database::insert('field_activities', [
            'campaign_id' => (int)$campaign['id'],
            'agent_id' => (int)$agent['id'],
            'activity_type' => $type,
            'status' => 'started',
            'started_at' => now_sql(),
            'notes' => $notes !== '' ? $notes : null,
        ]);

        // Initial check-in point.
        $this->captureGpsPoint($activityId, (int)$agent['id'], $uid);

        $this->audit('field_activity_start', 'field_activity', 'field_activity', $activityId,
            'Agent ' . $agent['full_name'] . ' started ' . str_replace('_', ' ', $type));
        $this->successJson(['id' => $activityId], 'Field activity started.');
    }

    public function checkin(string $id): void
    {
        Auth::requireRole(...array_merge(self::MANAGER_ROLES, ['field_agent']));
        $activity = $this->findActivity((int)$id);
        $this->authorizeActivity($activity);

        $this->captureGpsPoint((int)$activity['id'], (int)$activity['agent_id'], (int)Auth::id(), true);
        $this->audit('field_activity_gps', 'field_activity', 'field_activity', (int)$activity['id'], 'GPS point captured');
        $this->successJson([], 'Location captured.');
    }

    public function end(string $id): void
    {
        Auth::requireRole(...array_merge(self::MANAGER_ROLES, ['field_agent']));
        $activity = $this->findActivity((int)$id);
        $this->authorizeActivity($activity);

        if ($activity['status'] !== 'started') {
            $this->errorJson('This field activity is not active.', 422);
        }

        // Optional final point.
        $this->captureGpsPoint((int)$activity['id'], (int)$activity['agent_id'], (int)Auth::id());

        $notes = trim((string) Request::input('notes'));
        Database::update('field_activities', [
            'status' => 'completed',
            'ended_at' => now_sql(),
            'notes' => $notes !== '' ? $notes : $activity['notes'],
        ], 'id = :id', ['id' => (int)$activity['id']]);

        $this->audit('field_activity_end', 'field_activity', 'field_activity', (int)$activity['id'], 'Field activity ended');
        $this->successJson([], 'Field activity ended.');
    }

    // -----------------------------------------------------------------------

    private function captureGpsPoint(int $activityId, int $agentId, int $userId, bool $required = false): void
    {
        $lat = Request::input('latitude');
        $lng = Request::input('longitude');
        if ($lat === null && $lng === null) {
            if ($required) {
                $this->errorJson('GPS coordinates are required.');
            }
            return;
        }
        if (!is_numeric($lat) || !is_numeric($lng) || (float)$lat < -90 || (float)$lat > 90 || (float)$lng < -180 || (float)$lng > 180) {
            $this->errorJson('Invalid GPS coordinates.');
        }
        $accuracy = Request::input('accuracy_m');
        Database::insert('gps_logs', [
            'field_activity_id' => $activityId,
            'agent_id' => $agentId,
            'user_id' => $userId,
            'latitude' => (float)$lat,
            'longitude' => (float)$lng,
            'accuracy_m' => is_numeric($accuracy) ? (float)$accuracy : null,
            'captured_at' => now_sql(),
            'source' => 'device',
        ]);
    }

    private function findActivity(int $id): array
    {
        $activity = Database::fetch('SELECT * FROM field_activities WHERE id = :id', ['id' => $id]);
        if (!$activity) {
            $this->errorJson('Field activity not found.', 404);
        }
        return $activity;
    }

    private function authorizeActivity(array $activity): void
    {
        if (Auth::hasRole(...self::MANAGER_ROLES)) {
            return;
        }
        $myAgent = $this->myAgent();
        if (!$myAgent || (int)$myAgent['id'] !== (int)$activity['agent_id']) {
            $this->errorJson('Forbidden: you can only manage your own field activities.', 403);
        }
    }

    private function myAgent(): ?array
    {
        return Database::fetch(
            'SELECT * FROM agents WHERE user_id = :uid AND deleted_at IS NULL LIMIT 1',
            ['uid' => (int) Auth::id()]
        ) ?: null;
    }
}
