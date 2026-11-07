<?php

declare(strict_types=1);

namespace Vts\Controllers;

use Vts\Core\Auth;
use Vts\Core\Controller;
use Vts\Core\Database;
use Vts\Core\Request;
use Vts\Core\Validator;

class EventController extends Controller
{
    private const TYPES = ['rally', 'meeting', 'door_knock', 'community_meeting', 'canvass', 'town_hall', 'other'];
    private const STATUSES = ['scheduled', 'in_progress', 'completed', 'cancelled'];

    public function index(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'event_manager', 'ward_coordinator', 'lga_coordinator');
        $campaign = $this->primaryCampaign();
        $campaignId = $campaign ? (int)$campaign['id'] : 0;

        $events = Database::fetchAll(
            "SELECT e.*, u.first_name AS coordinator_first, u.last_name AS coordinator_last,
                    (SELECT COUNT(*) FROM event_attendance a WHERE a.event_id = e.id AND a.attended = 1) AS attended_count,
                    (SELECT COUNT(*) FROM event_attendance a WHERE a.event_id = e.id) AS invited_count
               FROM events e
               LEFT JOIN users u ON u.id = e.coordinator_id
              WHERE e.campaign_id = :c
              ORDER BY FIELD(e.status, 'in_progress','scheduled','completed','cancelled'), e.starts_at DESC",
            ['c' => $campaignId]);

        $coordinators = Database::fetchAll(
            'SELECT DISTINCT u.id, u.first_name, u.last_name FROM users u
              JOIN user_roles ur ON ur.user_id = u.id
              JOIN roles r ON r.id = ur.role_id
             WHERE u.deleted_at IS NULL AND r.`key` IN ("event_manager","lga_coordinator","ward_coordinator","field_agent")
             ORDER BY u.first_name');

        $this->render('events/index', [
            'pageTitle' => 'Events',
            'pageSubtitle' => $campaign ? $campaign['name'] : '',
            'campaign' => $campaign,
            'events' => $events,
            'coordinators' => $coordinators,
            'types' => self::TYPES,
            'statuses' => self::STATUSES,
        ]);
    }

    public function save(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'event_manager');
        $campaign = $this->primaryCampaign();
        if (!$campaign) {
            $this->errorJson('Create a campaign first.', 422);
        }
        $data = Request::all();
        $errors = Validator::validate($data, [
            'name' => 'required|max:190',
            'event_type' => 'required|in:' . implode(',', self::TYPES),
            'starts_at' => 'required|date',
        ]);
        if ($errors) {
            $this->errorJson('Please fix the highlighted fields.', 422, $errors);
        }

        $id = Database::insert('events', [
            'campaign_id' => (int)$campaign['id'],
            'name' => trim($data['name']),
            'event_type' => $data['event_type'],
            'venue' => ($data['venue'] ?? '') !== '' ? trim($data['venue']) : null,
            'starts_at' => date('Y-m-d H:i:s', strtotime($data['starts_at'])),
            'ends_at' => ($data['ends_at'] ?? '') !== '' && strtotime($data['ends_at']) ? date('Y-m-d H:i:s', strtotime($data['ends_at'])) : null,
            'coordinator_id' => (int)($data['coordinator_id'] ?? 0) ?: null,
            'expected_attendance' => (int)($data['expected_attendance'] ?? 0) ?: null,
            'status' => 'scheduled',
            'created_by' => Auth::id(),
        ]);

        $this->audit('event_create', 'event', 'event', $id, 'Created event: ' . trim($data['name']));
        $this->successJson(['id' => $id], 'Event created.');
    }

    public function changeStatus(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'event_manager', 'ward_coordinator', 'lga_coordinator');
        $event = Database::fetch('SELECT * FROM events WHERE id = :id', ['id' => (int)$id]);
        if (!$event) {
            $this->errorJson('Event not found.', 404);
        }
        $status = (string) Request::input('status');
        if (!in_array($status, self::STATUSES, true)) {
            $this->errorJson('Invalid status.');
        }
        Database::update('events', ['status' => $status], 'id = :id', ['id' => (int)$id]);
        $this->audit('event_status', 'event', 'event', (int)$id, "Event status → $status");
        $this->successJson([], 'Event status updated.');
    }

    public function show(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'event_manager', 'ward_coordinator', 'lga_coordinator');
        $event = Database::fetch(
            'SELECT e.*, u.first_name AS coordinator_first, u.last_name AS coordinator_last
               FROM events e
               LEFT JOIN users u ON u.id = e.coordinator_id
              WHERE e.id = :id',
            ['id' => (int)$id]);
        if (!$event) {
            $this->errorJson('Event not found.', 404);
        }

        $attendance = Database::fetchAll(
            'SELECT ea.*, s.full_name AS supporter_name, s.supporter_no, s.phone,
                    a.full_name AS agent_name, a.agent_code
               FROM event_attendance ea
               LEFT JOIN supporters s ON s.id = ea.supporter_id
               LEFT JOIN agents a ON a.id = ea.agent_id
              WHERE ea.event_id = :id
              ORDER BY ea.attended DESC, ea.created_at DESC',
            ['id' => (int)$id]);

        $assignedSupporters = Database::fetchAll(
            "SELECT s.id, s.full_name, s.supporter_no, s.phone,
                    (SELECT COUNT(*) FROM event_attendance ea WHERE ea.event_id = :eid AND ea.supporter_id = s.id) AS already
               FROM supporters s
              WHERE s.campaign_id = :c AND s.deleted_at IS NULL
                AND s.lga_id IS NOT NULL
              ORDER BY s.full_name LIMIT 200",
            ['eid' => (int)$event['id'], 'c' => (int)$event['campaign_id']]);

        $agents = Database::fetchAll(
            'SELECT id, full_name, agent_code FROM agents
              WHERE campaign_id = :c AND status = "active" ORDER BY full_name',
            ['c' => (int)$event['campaign_id']]);

        $campaign = Database::fetch('SELECT id, name FROM campaigns WHERE id = :c', ['c' => (int)$event['campaign_id']]);

        $this->render('events/show', [
            'pageTitle' => $event['name'],
            'pageSubtitle' => $campaign ? $campaign['name'] : '',
            'campaign' => $campaign,
            'event' => $event,
            'attendance' => $attendance,
            'assignedSupporters' => $assignedSupporters,
            'agents' => $agents,
            'statuses' => self::STATUSES,
        ]);
    }

    public function recordAttendance(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'event_manager', 'ward_coordinator', 'lga_coordinator');
        $event = Database::fetch('SELECT * FROM events WHERE id = :id', ['id' => (int)$id]);
        if (!$event) {
            $this->errorJson('Event not found.', 404);
        }
        $supporterId = (int) Request::input('supporter_id');
        $agentId = (int) Request::input('agent_id');
        $attended = (int)(bool) Request::input('attended');

        if ($supporterId <= 0 && $agentId <= 0) {
            $this->errorJson('Select a supporter or agent to record attendance.');
        }

        // Upsert attendance row.
        $existing = null;
        if ($supporterId > 0) {
            $existing = Database::fetch(
                'SELECT id FROM event_attendance WHERE event_id = :e AND supporter_id = :s LIMIT 1',
                ['e' => (int)$event['id'], 's' => $supporterId]);
        } elseif ($agentId > 0) {
            $existing = Database::fetch(
                'SELECT id FROM event_attendance WHERE event_id = :e AND agent_id = :a LIMIT 1',
                ['e' => (int)$event['id'], 'a' => $agentId]);
        }

        if ($existing) {
            Database::update('event_attendance', ['attended' => $attended], 'id = :id', ['id' => (int)$existing['id']]);
            $recordId = (int)$existing['id'];
            $created = false;
        } else {
            $recordId = (int) Database::insert('event_attendance', [
                'event_id' => (int)$event['id'],
                'supporter_id' => $supporterId > 0 ? $supporterId : null,
                'agent_id' => $agentId > 0 ? $agentId : null,
                'attended' => $attended,
            ]);
            $created = true;
        }

        $this->audit('event_attendance', 'event', 'event', (int)$event['id'],
            ($created ? 'Recorded' : 'Updated') . ' attendance (record #' . $recordId . ')');
        $this->successJson(['id' => $recordId], 'Attendance saved.');
    }

    public function saveReport(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'event_manager', 'ward_coordinator', 'lga_coordinator');
        $event = Database::fetch('SELECT * FROM events WHERE id = :id', ['id' => (int)$id]);
        if (!$event) {
            $this->errorJson('Event not found.', 404);
        }
        $report = trim((string) Request::input('report'));
        Database::update('events', [
            'report' => $report !== '' ? $report : null,
            'status' => $event['status'] === 'scheduled' ? 'completed' : $event['status'],
        ], 'id = :id', ['id' => (int)$event['id']]);
        $this->audit('event_report', 'event', 'event', (int)$event['id'], 'Submitted event report');
        $this->successJson([], 'Report saved.');
    }
}
