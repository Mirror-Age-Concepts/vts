<?php

declare(strict_types=1);

namespace Vts\Controllers;

use Vts\Core\Auth;
use Vts\Core\Controller;
use Vts\Core\Database;
use Vts\Core\Request;

/**
 * Module 18 — Election-day operations.
 * Situation reports, polling-unit check-ins and the PU directory.
 */
class ElectionController extends Controller
{
    public function index(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'election_officer', 'lga_coordinator', 'ward_coordinator', 'field_agent');
        $campaign = $this->primaryCampaign();
        $campaignId = $campaign ? (int)$campaign['id'] : 0;

        $lgaFilter = (int) Request::input('lga', 0);
        $security = (string) Request::input('security');
        $from = (string) Request::input('from');
        $to = (string) Request::input('to');

        $where = ['sr.campaign_id = :c'];
        $params = ['c' => $campaignId];
        if ($lgaFilter) { $where[] = 'sr.lga_id = :lga'; $params['lga'] = $lgaFilter; }
        if ($security !== '') { $where[] = 'sr.security_status = :sec'; $params['sec'] = $security; }
        if ($from) { $where[] = 'sr.report_time >= :from'; $params['from'] = $from . ' 00:00:00'; }
        if ($to) { $where[] = 'sr.report_time <= :to'; $params['to'] = $to . ' 23:59:59'; }
        $whereSql = implode(' AND ', $where);

        $sql = "SELECT sr.*, st.name AS state_name, l.name AS lga_name, w.name AS ward_name, pu.name AS pu_name, a.full_name AS agent_name
                  FROM situation_reports sr
                  LEFT JOIN states st ON st.id = sr.state_id
                  LEFT JOIN lgas l ON l.id = sr.lga_id
                  LEFT JOIN wards w ON w.id = sr.ward_id
                  LEFT JOIN polling_units pu ON pu.id = sr.polling_unit_id
                  LEFT JOIN agents a ON a.id = sr.agent_id
                 WHERE $whereSql ORDER BY sr.report_time DESC";
        $count = "SELECT COUNT(*) FROM situation_reports sr WHERE $whereSql";
        $pagination = $this->paginate($sql, $params, $count, $params, 30);

        $stats = [
            'reports' => (int) Database::fetchColumn('SELECT COUNT(*) FROM situation_reports WHERE campaign_id = :c', ['c' => $campaignId]),
            'tense' => (int) Database::fetchColumn("SELECT COUNT(*) FROM situation_reports WHERE campaign_id = :c AND security_status = 'tense'", ['c' => $campaignId]),
            'insecure' => (int) Database::fetchColumn("SELECT COUNT(*) FROM situation_reports WHERE campaign_id = :c AND security_status = 'insecure'", ['c' => $campaignId]),
            'checkins' => (int) Database::fetchColumn('SELECT COUNT(*) FROM polling_unit_checkins WHERE campaign_id = :c', ['c' => $campaignId]),
            'pus_present' => (int) Database::fetchColumn("SELECT COUNT(DISTINCT polling_unit_id) FROM polling_unit_checkins WHERE campaign_id = :c AND status = 'present'", ['c' => $campaignId]),
        ];

        $lgas = Database::fetchAll('SELECT id, name FROM lgas ORDER BY name');
        $states = Database::fetchAll('SELECT id, name FROM states ORDER BY name');
        $recentCheckins = Database::fetchAll(
            'SELECT puc.*, pu.name AS pu_name, a.full_name AS agent_name
               FROM polling_unit_checkins puc
               LEFT JOIN polling_units pu ON pu.id = puc.polling_unit_id
               LEFT JOIN agents a ON a.id = puc.agent_id
              WHERE puc.campaign_id = :c ORDER BY puc.checkin_at DESC LIMIT 8',
            ['c' => $campaignId]);

        $this->render('elections/index', [
            'pageTitle' => 'Election Operations',
            'pageSubtitle' => $campaign ? $campaign['name'] : '',
            'campaign' => $campaign,
            'pagination' => $pagination,
            'stats' => $stats,
            'lgas' => $lgas,
            'states' => $states,
            'filters' => ['lga' => $lgaFilter, 'security' => $security, 'from' => $from, 'to' => $to],
            'recentCheckins' => $recentCheckins,
        ]);
    }

    public function createSituationReport(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'election_officer', 'lga_coordinator', 'ward_coordinator', 'field_agent');
        $campaign = $this->primaryCampaign();
        $campaignId = $campaign ? (int)$campaign['id'] : 0;

        $reportTime = trim((string) Request::input('report_time'));
        $securityStatus = in_array(Request::input('security_status'), ['normal', 'tense', 'insecure'], true) ? (string) Request::input('security_status') : 'normal';
        $turnoutLevel = in_array(Request::input('turnout_level'), ['low', 'medium', 'high'], true) ? (string) Request::input('turnout_level') : null;
        $issues = trim((string) Request::input('issues'));
        $stateId = (int) Request::input('state_id', 0) ?: null;
        $lgaId = (int) Request::input('lga_id', 0) ?: null;
        $wardId = (int) Request::input('ward_id', 0) ?: null;
        $puId = (int) Request::input('polling_unit_id', 0) ?: null;

        if (!$reportTime) {
            $this->errorJson('Report time is required.', 422);
        }
        $agentId = null;
        $agent = Database::fetch('SELECT id FROM agents WHERE campaign_id = :c AND user_id = :u LIMIT 1', ['c' => $campaignId, 'u' => Auth::id()]);
        if ($agent) {
            $agentId = (int)$agent['id'];
        }

        Database::insert('situation_reports', [
            'campaign_id' => $campaignId,
            'agent_id' => $agentId,
            'reported_by' => Auth::id(),
            'state_id' => $stateId,
            'lga_id' => $lgaId,
            'ward_id' => $wardId,
            'polling_unit_id' => $puId,
            'report_time' => $reportTime,
            'turnout_level' => $turnoutLevel,
            'security_status' => $securityStatus,
            'issues' => $issues ?: null,
        ]);

        $this->audit('situation_report_create', 'election', 'situation_report', null, "Situation report $reportTime / $securityStatus" . ($issues ? ' — ' . substr($issues, 0, 120) : ''));
        $this->flash('success', 'Situation report recorded.');
        $this->redirect('elections');
    }

    public function checkin(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'election_officer', 'lga_coordinator', 'ward_coordinator', 'field_agent');
        $campaign = $this->primaryCampaign();
        $campaignId = $campaign ? (int)$campaign['id'] : 0;

        $puId = (int) Request::input('polling_unit_id', 0);
        $status = in_array(Request::input('status'), ['present', 'deployed', 'stood_down'], true) ? (string) Request::input('status') : 'present';
        $notes = trim((string) Request::input('notes'));
        $checkinAt = trim((string) Request::input('checkin_at'));

        if (!$puId) {
            $this->errorJson('Polling unit is required.', 422);
        }
        $pu = Database::fetch('SELECT id FROM polling_units WHERE id = :id LIMIT 1', ['id' => $puId]);
        if (!$pu) {
            $this->errorJson('Polling unit not found.', 404);
        }

        $agentId = null;
        $agent = Database::fetch('SELECT id FROM agents WHERE campaign_id = :c AND user_id = :u LIMIT 1', ['c' => $campaignId, 'u' => Auth::id()]);
        if ($agent) {
            $agentId = (int)$agent['id'];
        }

        Database::insert('polling_unit_checkins', [
            'campaign_id' => $campaignId,
            'agent_id' => $agentId,
            'polling_unit_id' => $puId,
            'checkin_at' => $checkinAt ?: now_sql(),
            'status' => $status,
            'notes' => $notes ?: null,
        ]);

        $this->audit('pu_checkin', 'election', 'polling_unit', $puId, "Check-in status: $status");
        $this->flash('success', 'Polling unit check-in recorded.');
        $this->redirect('elections');
    }

    public function directory(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'election_officer', 'lga_coordinator', 'ward_coordinator', 'field_agent');
        $campaign = $this->primaryCampaign();
        $campaignId = $campaign ? (int)$campaign['id'] : 0;

        $stateFilter = (int) Request::input('state', 0);
        $lgaFilter = (int) Request::input('lga', 0);
        $wardFilter = (int) Request::input('ward', 0);

        $where = ['1=1'];
        $params = [];
        if ($stateFilter) { $where[] = 'st.id = :state'; $params['state'] = $stateFilter; }
        if ($lgaFilter) { $where[] = 'w.lga_id = :lga'; $params['lga'] = $lgaFilter; }
        if ($wardFilter) { $where[] = 'pu.ward_id = :ward'; $params['ward'] = $wardFilter; }
        $whereSql = implode(' AND ', $where);

        $sql = "SELECT pu.id, pu.name, pu.code, pu.latitude, pu.longitude, w.name AS ward_name, l.name AS lga_name, st.name AS state_name,
                       (SELECT COUNT(*) FROM supporters s WHERE s.polling_unit_id = pu.id AND s.deleted_at IS NULL) AS supporters,
                       (SELECT MAX(puc.checkin_at) FROM polling_unit_checkins puc WHERE puc.polling_unit_id = pu.id) AS last_checkin
                  FROM polling_units pu
                  JOIN wards w ON w.id = pu.ward_id
                  JOIN lgas l ON l.id = w.lga_id
                  JOIN states st ON st.id = l.state_id
                 WHERE $whereSql
                 ORDER BY st.name, l.name, w.name, pu.name";
        $count = "SELECT COUNT(*) FROM polling_units pu
                  JOIN wards w ON w.id = pu.ward_id
                  JOIN lgas l ON l.id = w.lga_id
                  JOIN states st ON st.id = l.state_id
                 WHERE $whereSql";
        $pagination = $this->paginate($sql, $params, $count, $params, 50);

        $states = Database::fetchAll('SELECT id, name FROM states ORDER BY name');
        $lgas = $stateFilter ? Database::fetchAll('SELECT id, name FROM lgas WHERE state_id = :s ORDER BY name', ['s' => $stateFilter]) : [];
        $wards = $lgaFilter ? Database::fetchAll('SELECT id, name FROM wards WHERE lga_id = :l ORDER BY name', ['l' => $lgaFilter]) : [];

        $this->render('elections/directory', [
            'pageTitle' => 'Polling Unit Directory',
            'pageSubtitle' => $campaign ? $campaign['name'] : '',
            'campaign' => $campaign,
            'pagination' => $pagination,
            'states' => $states,
            'lgas' => $lgas,
            'wards' => $wards,
            'filters' => ['state' => $stateFilter, 'lga' => $lgaFilter, 'ward' => $wardFilter],
        ]);
    }
}
