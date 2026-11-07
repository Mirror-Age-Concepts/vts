<?php

declare(strict_types=1);

namespace Vts\Controllers;

use Vts\Core\Auth;
use Vts\Core\Controller;
use Vts\Core\Database;
use Vts\Core\Request;
use Vts\Services\CsvService;

class ReportController extends Controller
{
    public function index(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator', 'communications_officer', 'election_officer', 'auditor');
        $campaign = $this->primaryCampaign();
        $campaignId = $campaign ? (int)$campaign['id'] : 0;

        $from = (string) Request::input('from');
        $to = (string) Request::input('to');
        $stateId = (int) Request::input('state', 0);
        $lgaId = (int) Request::input('lga', 0);
        $wardId = (int) Request::input('ward', 0);
        $puId = (int) Request::input('pu', 0);
        $agentId = (int) Request::input('agent', 0);

        $dateSql = '';
        $dateJoinSql = '';
        $params = ['c' => $campaignId];
        if ($from) {
            $dateSql .= ' AND canvassing.activity_date >= :from';
            $dateJoinSql .= ' AND c.activity_date >= :from';
            $params['from'] = $from;
        }
        if ($to) {
            $dateSql .= ' AND canvassing.activity_date <= :to';
            $dateJoinSql .= ' AND c.activity_date <= :to';
            $params['to'] = $to;
        }

        $summary = [
            'total_supporters' => (int) Database::fetchColumn('SELECT COUNT(*) FROM supporters WHERE campaign_id = :c AND deleted_at IS NULL', ['c' => $campaignId]),
            'supporters_contacted' => (int) Database::fetchColumn('SELECT COUNT(DISTINCT supporter_id) FROM canvassing WHERE campaign_id = :c' . $dateSql, $params),
            'strong_support' => (int) Database::fetchColumn("SELECT COUNT(*) FROM supporters WHERE campaign_id = :c AND deleted_at IS NULL AND support_level = 'strong'", ['c' => $campaignId]),
            'opted_out' => (int) Database::fetchColumn("SELECT COUNT(*) FROM supporters WHERE campaign_id = :c AND deleted_at IS NULL AND contact_status = 'opted_out'", ['c' => $campaignId]),
        ];
        $completedFu = (int) Database::fetchColumn("SELECT COUNT(*) FROM followups WHERE campaign_id = :c AND status = 'completed'", ['c' => $campaignId]);
        $totalFu = $completedFu + (int) Database::fetchColumn("SELECT COUNT(*) FROM followups WHERE campaign_id = :c AND status NOT IN ('completed','cancelled')", ['c' => $campaignId]);
        $summary['followup_rate'] = $totalFu > 0 ? round($completedFu / $totalFu * 100, 1) : 0;
        $summary['pending_followups'] = (int) Database::fetchColumn("SELECT COUNT(*) FROM followups WHERE campaign_id = :c AND status NOT IN ('completed','cancelled')", ['c' => $campaignId]);

        $geoFilter = '';
        $agentFilter = '';
        if ($puId) { $geoFilter = ' AND s.polling_unit_id = :pu'; $params['pu'] = $puId; }
        elseif ($wardId) { $geoFilter = ' AND s.ward_id = :ward'; $params['ward'] = $wardId; }
        elseif ($lgaId) { $geoFilter = ' AND s.lga_id = :lga'; $params['lga'] = $lgaId; }
        elseif ($stateId) { $geoFilter = ' AND s.state_id = :state'; $params['state'] = $stateId; }
        if ($agentId) { $agentFilter = ' AND s.assigned_agent_id = :agent'; $params['agent'] = $agentId; }

        $lgaBreakdown = Database::fetchAll(
            "SELECT COALESCE(l.name, 'Unassigned') AS lga, COUNT(s.id) AS total,
                    SUM(CASE WHEN s.support_level = 'strong' THEN 1 ELSE 0 END) AS strong,
                    SUM(CASE WHEN s.contact_status IN ('contacted','follow_up') THEN 1 ELSE 0 END) AS contacted
               FROM supporters s LEFT JOIN lgas l ON l.id = s.lga_id
              WHERE s.campaign_id = :c AND s.deleted_at IS NULL" . $geoFilter . $agentFilter . "
              GROUP BY s.lga_id ORDER BY total DESC",
            $params);

        $agentParams = ['c1' => $campaignId, 'c2' => $campaignId];
        if ($from) { $agentParams['from'] = $from; }
        if ($to) { $agentParams['to'] = $to; }
        $agentPerformance = Database::fetchAll(
            "SELECT a.full_name, a.agent_code, a.status AS agent_status,
                    (SELECT COUNT(*) FROM supporters s WHERE s.assigned_agent_id = a.id AND s.deleted_at IS NULL) AS assigned,
                    COUNT(DISTINCT c.id) AS activities,
                    COUNT(DISTINCT c.supporter_id) AS contacts_made,
                    COUNT(DISTINCT CASE WHEN c.follow_up_required = 1 THEN c.id END) AS followups_created,
                    (SELECT COUNT(*) FROM followups f WHERE f.assigned_to_agent_id = a.id AND f.status = 'completed') AS followups_completed
               FROM agents a
               LEFT JOIN canvassing c ON c.agent_id = a.id AND c.campaign_id = :c1" . $dateJoinSql . "
              WHERE a.campaign_id = :c2
              GROUP BY a.id ORDER BY activities DESC",
            $agentParams);

        $weeklyTrend = Database::fetchAll(
            "SELECT DATE_FORMAT(activity_date, '%Y-%u') AS week_key,
                    MIN(DATE(activity_date)) AS week_start, COUNT(*) AS activities
               FROM canvassing WHERE campaign_id = :c" . $dateSql . "
              GROUP BY week_key ORDER BY week_start DESC LIMIT 8",
            $params);

        $states = Database::fetchAll('SELECT id, name FROM states ORDER BY name');
        $lgas = $stateId ? Database::fetchAll('SELECT id, name FROM lgas WHERE state_id = :s ORDER BY name', ['s' => $stateId]) : [];
        $wards = $lgaId ? Database::fetchAll('SELECT id, name FROM wards WHERE lga_id = :l ORDER BY name', ['l' => $lgaId]) : [];
        $pus = $wardId ? Database::fetchAll('SELECT id, name FROM polling_units WHERE ward_id = :w ORDER BY name', ['w' => $wardId]) : [];
        $agents = Database::fetchAll(
            "SELECT id, full_name FROM agents WHERE campaign_id = :c AND status = 'active' ORDER BY full_name",
            ['c' => $campaignId]);

        $this->render('reports/index', [
            'pageTitle' => 'Reports &amp; Analytics',
            'pageSubtitle' => $campaign ? $campaign['name'] : '',
            'campaign' => $campaign,
            'summary' => $summary,
            'lgaBreakdown' => $lgaBreakdown,
            'agentPerformance' => $agentPerformance,
            'weeklyTrend' => array_reverse($weeklyTrend),
            'filters' => ['from' => $from, 'to' => $to, 'state' => $stateId, 'lga' => $lgaId, 'ward' => $wardId, 'pu' => $puId, 'agent' => $agentId],
            'states' => $states,
            'lgas' => $lgas,
            'wards' => $wards,
            'pus' => $pus,
            'agents' => $agents,
        ]);
    }

    public function export(string $type): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'election_officer', 'auditor');
        $campaign = $this->primaryCampaign();
        $campaignId = $campaign ? (int)$campaign['id'] : 0;

        $params = ['c' => $campaignId];
        $dateSql = '';
        $from = (string) Request::input('from');
        $to = (string) Request::input('to');
        if ($from) { $dateSql .= ' AND c.activity_date >= :from'; $params['from'] = $from; }
        if ($to) { $dateSql .= ' AND c.activity_date <= :to'; $params['to'] = $to; }

        switch ($type) {
            case 'supporters':
                $rows = Database::fetchAll(
                    'SELECT s.supporter_no, s.full_name, s.phone, s.email, s.gender, s.support_level,
                            s.contact_status, s.follow_up_status, l.name AS lga, w.name AS ward,
                            a.full_name AS agent, s.registration_date
                       FROM supporters s
                       LEFT JOIN lgas l ON l.id = s.lga_id
                       LEFT JOIN wards w ON w.id = s.ward_id
                       LEFT JOIN agents a ON a.id = s.assigned_agent_id
                      WHERE s.campaign_id = :c AND s.deleted_at IS NULL ORDER BY s.supporter_no',
                    ['c' => $campaignId]);
                $headers = ['supporter_no', 'full_name', 'phone', 'email', 'gender', 'support_level', 'contact_status', 'follow_up_status', 'lga', 'ward', 'agent', 'registration_date'];
                $filename = 'vts_report_supporters';
                break;

            case 'canvassing':
                $rows = Database::fetchAll(
                    'SELECT c.activity_date, c.activity_type, c.outcome, c.outcome_detail, s.full_name AS supporter,
                            a.full_name AS agent, c.notes, c.follow_up_required
                       FROM canvassing c
                       LEFT JOIN supporters s ON s.id = c.supporter_id
                       LEFT JOIN agents a ON a.id = c.agent_id
                      WHERE c.campaign_id = :c' . $dateSql . ' ORDER BY c.activity_date DESC',
                    $params);
                $headers = ['activity_date', 'activity_type', 'outcome', 'outcome_detail', 'supporter', 'agent', 'notes', 'follow_up_required'];
                $filename = 'vts_report_canvassing';
                break;

            case 'followups':
                $rows = Database::fetchAll(
                    'SELECT f.title, f.priority, f.status, f.due_date, f.completed_at, f.result,
                            s.full_name AS supporter, a.full_name AS agent
                       FROM followups f
                       LEFT JOIN supporters s ON s.id = f.supporter_id
                       LEFT JOIN agents a ON a.id = f.assigned_to_agent_id
                      WHERE f.campaign_id = :c ORDER BY f.created_at DESC',
                    ['c' => $campaignId]);
                $headers = ['title', 'priority', 'status', 'due_date', 'completed_at', 'result', 'supporter', 'agent'];
                $filename = 'vts_report_followups';
                break;

            case 'incidents':
                $rows = Database::fetchAll(
                    'SELECT i.title, i.category, i.severity, i.status, i.location, i.description,
                            i.reported_by, i.escalated_to, i.created_at
                       FROM incidents i
                      WHERE i.campaign_id = :c ORDER BY i.created_at DESC',
                    ['c' => $campaignId]);
                $headers = ['title', 'category', 'severity', 'status', 'location', 'description', 'reported_by', 'escalated_to', 'created_at'];
                $filename = 'vts_report_incidents';
                break;

            case 'communications':
                $rows = Database::fetchAll(
                    'SELECT co.subject, co.channel, co.status, co.sent_at, co.recipient_count, co.delivered_count, co.failed_count, u.first_name
                       FROM communications co
                       LEFT JOIN users u ON u.id = co.created_by
                      WHERE co.campaign_id = :c ORDER BY co.created_at DESC',
                    ['c' => $campaignId]);
                $headers = ['subject', 'channel', 'status', 'sent_at', 'recipient_count', 'delivered_count', 'failed_count', 'created_by'];
                $filename = 'vts_report_communications';
                break;

            case 'events':
                $rows = Database::fetchAll(
                    'SELECT e.name, e.event_type, e.starts_at, e.venue, e.status, e.report,
                            (SELECT COUNT(*) FROM event_attendance a WHERE a.event_id = e.id AND a.attended = 1) AS attended,
                            (SELECT COUNT(*) FROM event_attendance a WHERE a.event_id = e.id AND a.attended = 0) AS absent
                       FROM events e
                      WHERE e.campaign_id = :c ORDER BY e.starts_at DESC',
                    ['c' => $campaignId]);
                $headers = ['name', 'event_type', 'starts_at', 'venue', 'status', 'report', 'attended', 'absent'];
                $filename = 'vts_report_events';
                break;

            default:
                $this->errorJson('Unknown report type.');
        }

        $csv = CsvService::toCsv($rows, $headers);
        $this->audit('report_export', 'report', 'report', null, "Exported report: $type");
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '_' . date('Ymd_His') . '.csv"');
        echo "\xEF\xBB\xBF" . $csv;
        exit;
    }
}
