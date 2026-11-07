<?php

declare(strict_types=1);

namespace Vts\Controllers;

use Vts\Core\Auth;
use Vts\Core\Controller;
use Vts\Core\Database;
use Vts\Core\Request;
use Vts\Core\Validator;

class IncidentController extends Controller
{
    private const CATEGORIES = ['security', 'violence', 'vandalism', 'disruption', 'intimidation', 'logistics', 'medical', 'other'];
    private const SEVERITIES = ['low', 'medium', 'high', 'critical'];
    private const STATUSES = ['open', 'investigating', 'escalated', 'resolved', 'closed'];

    public function index(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'election_officer', 'lga_coordinator', 'ward_coordinator');
        $campaign = $this->primaryCampaign();
        $campaignId = $campaign ? (int)$campaign['id'] : 0;

        $status = (string) Request::input('status');
        $severity = (string) Request::input('severity');

        $where = ['i.campaign_id = :campaignId'];
        $params = ['campaignId' => $campaignId];
        if ($status !== '') {
            $where[] = 'i.status = :status';
            $params['status'] = $status;
        }
        if ($severity !== '') {
            $where[] = 'i.severity = :severity';
            $params['severity'] = $severity;
        }
        $whereSql = implode(' AND ', $where);

        $rows = Database::fetchAll(
            "SELECT i.*, u.first_name AS reporter_first, u.last_name AS reporter_last,
                    a.full_name AS agent_name, esc.first_name AS escalated_first, esc.last_name AS escalated_last
               FROM incidents i
               LEFT JOIN users u ON u.id = i.reported_by
               LEFT JOIN agents a ON a.id = i.reported_by_agent_id
               LEFT JOIN users esc ON esc.id = i.escalated_to
              WHERE $whereSql
              ORDER BY FIELD(i.severity, 'critical','high','medium','low'), i.created_at DESC",
            $params);

        $escalationUsers = Database::fetchAll(
            'SELECT DISTINCT u.id, u.first_name, u.last_name FROM users u
              JOIN user_roles ur ON ur.user_id = u.id
              JOIN roles r ON r.id = ur.role_id
             WHERE u.deleted_at IS NULL AND r.`key` IN ("super_admin","campaign_director","election_officer","lga_coordinator")
             ORDER BY u.first_name');

        $this->render('incidents/index', [
            'pageTitle' => 'Incidents',
            'pageSubtitle' => $campaign ? $campaign['name'] : '',
            'campaign' => $campaign,
            'rows' => $rows,
            'escalationUsers' => $escalationUsers,
            'status' => $status,
            'severity' => $severity,
            'categories' => self::CATEGORIES,
            'severities' => self::SEVERITIES,
            'statuses' => self::STATUSES,
        ]);
    }

    public function save(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'election_officer', 'lga_coordinator', 'ward_coordinator');
        $campaign = $this->primaryCampaign();
        if (!$campaign) {
            $this->errorJson('Create a campaign first.', 422);
        }
        $data = Request::all();
        $errors = Validator::validate($data, [
            'title' => 'required|max:190',
            'category' => 'required|in:' . implode(',', self::CATEGORIES),
            'severity' => 'required|in:' . implode(',', self::SEVERITIES),
        ]);
        if ($errors) {
            $this->errorJson('Please fix the highlighted fields.', 422, $errors);
        }

        $id = Database::insert('incidents', [
            'campaign_id' => (int)$campaign['id'],
            'category' => $data['category'],
            'severity' => $data['severity'],
            'title' => trim($data['title']),
            'description' => ($data['description'] ?? '') !== '' ? trim($data['description']) : null,
            'location' => ($data['location'] ?? '') !== '' ? trim($data['location']) : null,
            'latitude' => ($data['latitude'] ?? '') !== '' ? (float)$data['latitude'] : null,
            'longitude' => ($data['longitude'] ?? '') !== '' ? (float)$data['longitude'] : null,
            'reported_by' => Auth::id(),
            'reported_by_agent_id' => (int)($data['reported_by_agent_id'] ?? 0) ?: null,
            'status' => 'open',
        ]);

        $this->audit('incident_create', 'incident', 'incident', $id, 'Reported incident: ' . trim($data['title']));
        $this->successJson(['id' => $id], 'Incident reported.');
    }

    public function changeStatus(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'election_officer', 'lga_coordinator');
        $incident = Database::fetch('SELECT * FROM incidents WHERE id = :id', ['id' => (int)$id]);
        if (!$incident) {
            $this->errorJson('Incident not found.', 404);
        }
        $data = Request::all();
        $status = (string)($data['status'] ?? '');
        if (!in_array($status, self::STATUSES, true)) {
            $this->errorJson('Invalid status.');
        }
        $resolution = trim((string)($data['resolution'] ?? ''));
        Database::update('incidents', [
            'status' => $status,
            'resolution' => $resolution !== '' ? $resolution : null,
            'resolved_at' => in_array($status, ['resolved', 'closed'], true) ? now_sql() : null,
        ], 'id = :id', ['id' => (int)$id]);
        $this->audit('incident_status', 'incident', 'incident', (int)$id, "Incident status → $status");
        $this->successJson([], 'Incident updated.');
    }

    public function escalate(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'election_officer', 'lga_coordinator');
        $incident = Database::fetch('SELECT * FROM incidents WHERE id = :id', ['id' => (int)$id]);
        if (!$incident) {
            $this->errorJson('Incident not found.', 404);
        }
        $escalatedTo = (int) Request::input('escalated_to');
        if ($escalatedTo <= 0) {
            $this->errorJson('Select a user to escalate to.');
        }
        $status = (string) Request::input('status');
        if (!in_array($status, self::STATUSES, true)) {
            $status = 'escalated';
        }
        Database::update('incidents', [
            'escalated_to' => $escalatedTo,
            'status' => $status,
        ], 'id = :id', ['id' => (int)$id]);

        Database::insert('notifications', [
            'user_id' => $escalatedTo,
            'title' => 'Incident escalated',
            'message' => 'Incident #' . $id . ' — ' . mb_substr($incident['title'], 0, 120),
            'type' => 'incident',
        ]);

        $this->audit('incident_escalate', 'incident', 'incident', (int)$id, "Escalated to user #$escalatedTo");
        $this->successJson([], 'Incident escalated.');
    }

    public function show(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'election_officer', 'lga_coordinator', 'ward_coordinator', 'auditor');
        $incident = Database::fetch(
            'SELECT i.*, u.first_name AS reporter_first, u.last_name AS reporter_last,
                    a.full_name AS agent_name, a.agent_code,
                    esc.first_name AS escalated_first, esc.last_name AS escalated_last,
                    l.name AS lga_name, w.name AS ward_name, pu.name AS pu_name
               FROM incidents i
               LEFT JOIN users u ON u.id = i.reported_by
               LEFT JOIN agents a ON a.id = i.reported_by_agent_id
               LEFT JOIN users esc ON esc.id = i.escalated_to
               LEFT JOIN lgas l ON l.id = i.lga_id
               LEFT JOIN wards w ON w.id = i.ward_id
               LEFT JOIN polling_units pu ON pu.id = i.polling_unit_id
              WHERE i.id = :id LIMIT 1',
            ['id' => (int)$id]);
        if (!$incident) {
            $this->errorJson('Incident not found.', 404);
        }

        $evidence = Database::fetchAll(
            'SELECT ie.*, u.first_name AS uploader_first, u.last_name AS uploader_last
               FROM incident_evidence ie
               LEFT JOIN users u ON u.id = ie.uploaded_by
              WHERE ie.incident_id = :id ORDER BY ie.created_at DESC',
            ['id' => (int)$id]);

        $timeline = Database::fetchAll(
            'SELECT al.*, u.first_name AS user_first, u.last_name AS user_last
               FROM audit_logs al
               LEFT JOIN users u ON u.id = al.user_id
              WHERE al.entity_type = "incident" AND al.entity_id = :id
              ORDER BY al.created_at DESC LIMIT 25',
            ['id' => (int)$id]);

        $escalationUsers = Database::fetchAll(
            'SELECT DISTINCT u.id, u.first_name, u.last_name FROM users u
              JOIN user_roles ur ON ur.user_id = u.id
              JOIN roles r ON r.id = ur.role_id
             WHERE u.deleted_at IS NULL AND r.`key` IN ("super_admin","campaign_director","election_officer","lga_coordinator")
             ORDER BY u.first_name');

        $campaign = Database::fetch('SELECT id, name FROM campaigns WHERE id = :c', ['c' => (int)$incident['campaign_id']]);

        $this->render('incidents/show', [
            'pageTitle' => 'Incident #' . $id,
            'pageSubtitle' => $campaign ? $campaign['name'] : '',
            'campaign' => $campaign,
            'incident' => $incident,
            'evidence' => $evidence,
            'timeline' => $timeline,
            'escalationUsers' => $escalationUsers,
            'categories' => self::CATEGORIES,
            'severities' => self::SEVERITIES,
            'statuses' => self::STATUSES,
        ]);
    }

    public function addEvidence(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'election_officer', 'lga_coordinator', 'ward_coordinator');
        $incident = Database::fetch('SELECT * FROM incidents WHERE id = :id', ['id' => (int)$id]);
        if (!$incident) {
            $this->errorJson('Incident not found.', 404);
        }

        $file = Request::file('file');
        if (!$file || ($file['error'] ?? 1) !== UPLOAD_ERR_OK) {
            $this->errorJson('Please select a file to upload.');
        }
        if ($file['size'] > config('upload.max_size')) {
            $this->errorJson('File exceeds the maximum size of ' . (int)(config('upload.max_size') / 1024 / 1024) . 'MB.', 422);
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = (string) finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        $allowed = array_merge(config('upload.allowed_mime'), ['application/pdf', 'image/gif', 'image/bmp']);
        if (!in_array($mime, $allowed, true)) {
            $this->errorJson('File type not allowed.');
        }

        $dir = config('upload.dir') . '/incidents/' . (int)$id;
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $ext = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            'image/bmp' => 'bmp',
            'application/pdf' => 'pdf',
        ][$mime] ?? null;
        if ($ext === null) {
            $this->errorJson('File type not allowed.');
        }
        $stored = 'incident_' . (int)$id . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $stored)) {
            $this->errorJson('Failed to store the uploaded file.', 500);
        }

        Database::insert('incident_evidence', [
            'incident_id' => (int)$id,
            'file_path' => '/uploads/incidents/' . (int)$id . '/' . $stored,
            'file_name' => $file['name'],
            'mime_type' => $mime,
            'size_bytes' => (int)$file['size'],
            'description' => trim((string) Request::input('description')) ?: null,
            'uploaded_by' => Auth::id(),
        ]);

        $this->audit('incident_evidence', 'incident', 'incident', (int)$id, 'Uploaded evidence file: ' . $file['name']);
        $this->successJson([], 'Evidence attached.');
    }
}
