<?php

declare(strict_types=1);

namespace Vts\Controllers;

use Vts\Core\Auth;
use Vts\Core\Controller;
use Vts\Core\Database;
use Vts\Core\Request;
use Vts\Core\Validator;

class CampaignController extends Controller
{
    public function __construct()
    {
        Auth::requireRole('super_admin', 'campaign_director');
    }

    public function index(): void
    {
        $campaigns = Database::fetchAll(
            'SELECT c.*, a.full_name AS aspirant_name, a.photo_path,
                    (SELECT COUNT(*) FROM supporters s WHERE s.campaign_id = c.id AND s.deleted_at IS NULL) AS supporters,
                    (SELECT COUNT(*) FROM agents g WHERE g.campaign_id = c.id) AS agents,
                    (SELECT COUNT(*) FROM canvassing v WHERE v.campaign_id = c.id) AS activities
               FROM campaigns c
               LEFT JOIN aspirants a ON a.id = c.aspirant_id
              WHERE c.deleted_at IS NULL
              ORDER BY c.is_primary DESC, c.created_at DESC');

        $aspirants = Database::fetchAll('SELECT * FROM aspirants WHERE deleted_at IS NULL ORDER BY full_name');

        $this->render('campaigns/index', [
            'pageTitle' => 'Campaigns',
            'campaigns' => $campaigns,
            'aspirants' => $aspirants,
        ]);
    }

    public function create(): void
    {
        $aspirants = Database::fetchAll('SELECT * FROM aspirants WHERE deleted_at IS NULL ORDER BY full_name');
        $positions = Database::fetchAll('SELECT id, name, level FROM positions ORDER BY sort_order');
        $this->render('campaigns/form', [
            'pageTitle' => 'Create Campaign',
            'campaign' => null,
            'aspirants' => $aspirants,
            'positions' => $positions,
        ]);
    }

    public function store(): void
    {
        $data = Request::all();
        $errors = Validator::validate($data, [
            'name' => 'required|max:190',
            'position' => 'required|max:150',
            'election_type' => 'required|in:general,by-election,primary,local',
            'start_date' => 'required|date',
        ]);
        if ($errors) {
            $this->errorJson('Please fix the highlighted fields.', 422, $errors);
        }

        $id = Database::insert('campaigns', [
            'name' => trim($data['name']),
            'aspirant_id' => (int)($data['aspirant_id'] ?? 0) ?: null,
            'election_type' => $data['election_type'],
            'position' => trim($data['position']),
            'start_date' => $data['start_date'],
            'end_date' => ($data['end_date'] ?? '') !== '' ? $data['end_date'] : null,
            'status' => 'draft',
            'description' => ($data['description'] ?? '') !== '' ? $data['description'] : null,
            'created_by' => Auth::id(),
        ]);

        // First campaign becomes primary by default
        $count = Database::fetchColumn('SELECT COUNT(*) FROM campaigns');
        if ((int)$count === 1) {
            Database::update('campaigns', ['is_primary' => 1], 'id = :id', ['id' => $id]);
        }

        $this->audit('campaign_create', 'campaign', 'campaign', $id, 'Created campaign: ' . trim($data['name']));
        $this->successJson(['id' => $id], 'Campaign created.');
    }

    public function show(string $id): void
    {
        $campaign = $this->findCampaign((int)$id);
        $stats = [
            'supporters' => (int) Database::fetchColumn('SELECT COUNT(*) FROM supporters WHERE campaign_id = :c AND deleted_at IS NULL', ['c' => (int)$id]),
            'agents' => (int) Database::fetchColumn('SELECT COUNT(*) FROM agents WHERE campaign_id = :c', ['c' => (int)$id]),
            'activities' => (int) Database::fetchColumn('SELECT COUNT(*) FROM canvassing WHERE campaign_id = :c', ['c' => (int)$id]),
            'followups' => (int) Database::fetchColumn('SELECT COUNT(*) FROM followups WHERE campaign_id = :c', ['c' => (int)$id]),
            'events' => (int) Database::fetchColumn('SELECT COUNT(*) FROM events WHERE campaign_id = :c', ['c' => (int)$id]),
        ];
        $areas = Database::fetchAll('SELECT * FROM campaign_areas WHERE campaign_id = :c ORDER BY name', ['c' => (int)$id]);
        $this->render('campaigns/show', [
            'pageTitle' => 'Campaign Details',
            'campaign' => $campaign,
            'stats' => $stats,
            'areas' => $areas,
        ]);
    }

    public function edit(string $id): void
    {
        $campaign = $this->findCampaign((int)$id);
        $aspirants = Database::fetchAll('SELECT * FROM aspirants WHERE deleted_at IS NULL ORDER BY full_name');
        $positions = Database::fetchAll('SELECT id, name, level FROM positions ORDER BY sort_order');
        $this->render('campaigns/form', [
            'pageTitle' => 'Edit Campaign',
            'campaign' => $campaign,
            'aspirants' => $aspirants,
            'positions' => $positions,
        ]);
    }

    public function update(string $id): void
    {
        $this->findCampaign((int)$id);
        $data = Request::all();
        $errors = Validator::validate($data, [
            'name' => 'required|max:190',
            'position' => 'required|max:150',
            'start_date' => 'required|date',
        ]);
        if ($errors) {
            $this->errorJson('Please fix the highlighted fields.', 422, $errors);
        }
        Database::update('campaigns', [
            'name' => trim($data['name']),
            'aspirant_id' => (int)($data['aspirant_id'] ?? 0) ?: null,
            'election_type' => $data['election_type'] ?? 'general',
            'position' => trim($data['position']),
            'start_date' => $data['start_date'],
            'end_date' => ($data['end_date'] ?? '') !== '' ? $data['end_date'] : null,
            'description' => ($data['description'] ?? '') !== '' ? $data['description'] : null,
        ], 'id = :id', ['id' => (int)$id]);
        $this->audit('campaign_update', 'campaign', 'campaign', (int)$id, 'Updated campaign');
        $this->successJson(['id' => (int)$id], 'Campaign updated.');
    }

    public function changeStatus(string $id): void
    {
        $campaign = $this->findCampaign((int)$id);
        $status = (string) Request::input('status');
        if (!in_array($status, ['draft', 'active', 'completed', 'paused', 'archived'], true)) {
            $this->errorJson('Invalid status.');
        }
        Database::update('campaigns', ['status' => $status], 'id = :id', ['id' => (int)$id]);
        if ($status === 'active') {
            Database::run('UPDATE campaigns SET is_primary = (id = :id)', ['id' => (int)$id]);
        }
        $this->audit('campaign_status', 'campaign', 'campaign', (int)$id, "Status changed to $status");
        $this->successJson([], 'Campaign status updated.');
    }

    public function team(string $id): void
    {
        $campaign = $this->findCampaign((int)$id);
        $members = Database::fetchAll(
            'SELECT ct.*, u.first_name, u.last_name, u.email, u.phone,
                    (SELECT GROUP_CONCAT(r.name SEPARATOR ", ")
                       FROM user_roles ur JOIN roles r ON r.id = ur.role_id
                      WHERE ur.user_id = u.id) AS role_names
               FROM campaign_team ct
               JOIN users u ON u.id = ct.user_id
              WHERE ct.campaign_id = :c
              ORDER BY ct.is_lead DESC, u.last_name ASC, u.first_name ASC',
            ['c' => (int)$id]
        );
        $users = Database::fetchAll(
            'SELECT u.id, u.first_name, u.last_name, u.email, u.status
               FROM users u
              WHERE u.deleted_at IS NULL
              ORDER BY u.last_name ASC, u.first_name ASC'
        );
        $this->render('campaigns/team', [
            'pageTitle' => 'Campaign Team',
            'campaign' => $campaign,
            'members' => $members,
            'users' => $users,
        ]);
    }

    public function storeTeamMember(string $id): void
    {
        $this->findCampaign((int)$id);
        $userId = (int) Request::input('user_id');
        $designation = trim((string) Request::input('designation'));
        $isLead = (int) Request::input('is_lead') === 1 ? 1 : 0;

        if ($userId <= 0) {
            $this->errorJson('Please select a user.');
        }
        $user = Database::fetch('SELECT id FROM users WHERE id = :id AND deleted_at IS NULL', ['id' => $userId]);
        if (!$user) {
            $this->errorJson('User not found.', 404);
        }
        $exists = Database::fetch(
            'SELECT id FROM campaign_team WHERE campaign_id = :c AND user_id = :u',
            ['c' => (int)$id, 'u' => $userId]
        );
        if ($exists) {
            $this->errorJson('This user is already on the campaign team.');
        }

        $memberId = Database::insert('campaign_team', [
            'campaign_id' => (int)$id,
            'user_id' => $userId,
            'designation' => $designation !== '' ? $designation : null,
            'is_lead' => $isLead,
            'status' => 1,
            'created_by' => Auth::id(),
        ]);
        if ($isLead) {
            Database::run(
                'UPDATE campaign_team SET is_lead = 0 WHERE campaign_id = :c AND id <> :id',
                ['c' => (int)$id, 'id' => $memberId]
            );
        }

        $this->audit('team_add', 'team', 'campaign_team', $memberId,
            "Added user #{$userId} to campaign #{$id}" . ($isLead ? ' as lead' : ''));
        $this->successJson(['id' => $memberId], 'Team member added.');
    }

    public function updateTeamMember(string $id): void
    {
        $member = Database::fetch('SELECT * FROM campaign_team WHERE id = :id', ['id' => (int)$id]);
        if (!$member) {
            $this->errorJson('Team member not found.', 404);
        }

        $designation = trim((string) Request::input('designation', $member['designation'] ?? ''));
        $isLead = (int) Request::input('is_lead', (int)$member['is_lead']);
        $status = (int) Request::input('status', (int)$member['status']);

        Database::update('campaign_team', [
            'designation' => $designation !== '' ? $designation : null,
            'is_lead' => $isLead,
            'status' => $status,
        ], 'id = :id', ['id' => (int)$id]);

        if ($isLead) {
            Database::run(
                'UPDATE campaign_team SET is_lead = 0 WHERE campaign_id = :c AND id <> :id',
                ['c' => (int)$member['campaign_id'], 'id' => (int)$id]
            );
        }

        $this->audit('team_update', 'team', 'campaign_team', (int)$id, 'Updated team member');
        $this->successJson([], 'Team member updated.');
    }

    public function removeTeamMember(string $id): void
    {
        $member = Database::fetch('SELECT * FROM campaign_team WHERE id = :id', ['id' => (int)$id]);
        if (!$member) {
            $this->errorJson('Team member not found.', 404);
        }
        Database::delete('campaign_team', 'id = :id', ['id' => (int)$id]);
        $this->audit('team_remove', 'team', 'campaign_team', (int)$id,
            'Removed user #' . $member['user_id'] . ' from campaign #' . $member['campaign_id']);
        $this->successJson([], 'Team member removed.');
    }

    public function aspirants(): void
    {
        $aspirants = Database::fetchAll(
            'SELECT a.*, p.name AS party_name, p.acronym AS party_acronym,
                    (SELECT COUNT(*) FROM campaigns c WHERE c.aspirant_id = a.id) AS campaign_count
               FROM aspirants a
               LEFT JOIN parties p ON p.id = a.party_id
              WHERE a.deleted_at IS NULL ORDER BY a.full_name');
        $parties = Database::fetchAll('SELECT id, name, acronym FROM parties WHERE status = 1 ORDER BY name');
        $positions = Database::fetchAll('SELECT id, name, level FROM positions ORDER BY sort_order');
        $this->render('campaigns/aspirants', [
            'pageTitle' => 'Aspirant Profile',
            'aspirants' => $aspirants,
            'parties' => $parties,
            'positions' => $positions,
        ]);
    }

    public function saveAspirant(): void
    {
        $data = Request::all();
        $errors = Validator::validate($data, [
            'full_name' => 'required|max:190',
            'position' => 'required|max:150',
        ]);
        if ($errors) {
            $this->errorJson('Please fix the highlighted fields.', 422, $errors);
        }

        $fields = [
            'full_name' => trim($data['full_name']),
            'position' => trim($data['position']),
            'party_id' => (int)($data['party_id'] ?? 0) ?: null,
            'constituency' => ($data['constituency'] ?? '') !== '' ? trim($data['constituency']) : null,
            'biography' => ($data['biography'] ?? '') !== '' ? trim($data['biography']) : null,
            'slogan' => ($data['slogan'] ?? '') !== '' ? trim($data['slogan']) : null,
            'phone' => normalize_phone($data['phone'] ?? null),
            'email' => ($data['email'] ?? '') !== '' ? strtolower(trim($data['email'])) : null,
        ];

        $social = [];
        foreach ((array)($data['social'] ?? []) as $platform => $url) {
            $url = trim((string)$url);
            if ($url === '') {
                continue;
            }
            if (!preg_match('#^https?://#i', $url)) {
                $url = 'https://' . $url;
            }
            if (!filter_var($url, FILTER_VALIDATE_URL)) {
                $this->errorJson('The ' . ucfirst($platform) . ' link is not a valid URL.', 422);
            }
            $social[$platform] = $url;
        }
        $fields['social_links'] = $social ? json_encode($social) : null;

        // Upload photo if provided
        $photo = Request::file('photo_path');
        if ($photo && ($photo['error'] ?? 1) === UPLOAD_ERR_OK) {
            $fields['photo_path'] = $this->storeUpload($photo, 'aspirants');
        }
        $logo = Request::file('logo_path');
        if ($logo && ($logo['error'] ?? 1) === UPLOAD_ERR_OK) {
            $fields['logo_path'] = $this->storeUpload($logo, 'branding');
        }

        if (!empty($data['id'])) {
            $existing = Database::fetch('SELECT * FROM aspirants WHERE id = :id', ['id' => (int)$data['id']]);
            if (!$existing) {
                $this->errorJson('Aspirant not found.', 404);
            }
            Database::update('aspirants', $fields, 'id = :id', ['id' => (int)$data['id']]);
            $aspirantId = (int)$data['id'];
            $this->audit('aspirant_update', 'aspirant', 'aspirant', $aspirantId, 'Updated aspirant profile');
        } else {
            $fields['created_by'] = Auth::id();
            $aspirantId = Database::insert('aspirants', $fields);
            $this->audit('aspirant_create', 'aspirant', 'aspirant', $aspirantId, 'Created aspirant: ' . $fields['full_name']);
        }

        $this->successJson(['id' => $aspirantId], 'Aspirant saved.');
    }

    private function storeUpload(array $file, string $subdir): string
    {
        $allowed = config('upload.allowed_mime');
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mime, $allowed, true)) {
            $this->errorJson('Uploaded file type is not allowed.', 422);
        }
        if ($file['size'] > config('upload.max_size')) {
            $this->errorJson('Uploaded file is too large.', 422);
        }

        $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime];
        $dir = config('upload.dir') . '/' . $subdir;
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $name = $subdir . '_' . generate_token(8) . '.' . $ext;
        move_uploaded_file($file['tmp_name'], $dir . '/' . $name);
        return $subdir . '/' . $name;
    }

    private function findCampaign(int $id): array
    {
        $campaign = Database::fetch(
            'SELECT c.*, a.full_name AS aspirant_name, a.photo_path, a.slogan
               FROM campaigns c LEFT JOIN aspirants a ON a.id = c.aspirant_id
              WHERE c.id = :id AND c.deleted_at IS NULL LIMIT 1',
            ['id' => $id]);
        if (!$campaign) {
            $this->errorJson('Campaign not found.', 404);
        }
        return $campaign;
    }
}
