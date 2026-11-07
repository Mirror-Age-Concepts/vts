<?php

declare(strict_types=1);

namespace Vts\Controllers;

use Vts\Core\Auth;
use Vts\Core\Controller;
use Vts\Core\Database;

class DashboardController extends Controller
{
    public function index(): void
    {
        Auth::requireAuth();
        $campaign = $this->primaryCampaign();
        $campaignId = $campaign ? (int)$campaign['id'] : 0;

        if (!$campaign) {
            $this->render('dashboard/index', [
                'pageTitle' => 'Dashboard',
                'pageSubtitle' => 'No campaign configured yet',
                'campaign' => null,
                'stats' => [],
                'contactStatuses' => [],
                'canvassingOutcomes' => [],
                'followupStatuses' => [],
                'weeklyActivity' => [],
                'areaBreakdown' => [],
                'recentActivity' => [],
            ]);
            return;
        }

        $user = Auth::user();
        $hasOnlyAgentRole = $user
            && Auth::hasRole('field_agent')
            && !Auth::hasRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator', 'communications_officer', 'event_manager', 'election_officer', 'auditor');
        if ($hasOnlyAgentRole) {
            $this->agentBoard($user, $campaign);
            return;
        }

        $stats = [
            'total_contacts' => (int) Database::fetchColumn(
                'SELECT COUNT(*) FROM supporters WHERE campaign_id = :c AND deleted_at IS NULL', ['c' => $campaignId]),
            'new_contacts_30d' => (int) Database::fetchColumn(
                'SELECT COUNT(*) FROM supporters WHERE campaign_id = :c AND deleted_at IS NULL AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)',
                ['c' => $campaignId]),
            'active_agents' => (int) Database::fetchColumn(
                'SELECT COUNT(*) FROM agents WHERE campaign_id = :c AND status = "active"', ['c' => $campaignId]),
            'contacts_reached' => (int) Database::fetchColumn(
                "SELECT COUNT(DISTINCT supporter_id) FROM canvassing WHERE campaign_id = :c AND outcome IN ('contacted','requested_info','follow_up_required')",
                ['c' => $campaignId]),
            'pending_followups' => (int) Database::fetchColumn(
                "SELECT COUNT(*) FROM followups WHERE campaign_id = :c AND status NOT IN ('completed','cancelled')",
                ['c' => $campaignId]),
            'completed_followups' => (int) Database::fetchColumn(
                "SELECT COUNT(*) FROM followups WHERE campaign_id = :c AND status = 'completed'",
                ['c' => $campaignId]),
            'canvassing_total' => (int) Database::fetchColumn(
                'SELECT COUNT(*) FROM canvassing WHERE campaign_id = :c', ['c' => $campaignId]),
            'canvassing_today' => (int) Database::fetchColumn(
                'SELECT COUNT(*) FROM canvassing WHERE campaign_id = :c AND DATE(activity_date) = CURDATE()',
                ['c' => $campaignId]),
            'events_total' => (int) Database::fetchColumn(
                'SELECT COUNT(*) FROM events WHERE campaign_id = :c', ['c' => $campaignId]),
            'events_upcoming' => (int) Database::fetchColumn(
                'SELECT COUNT(*) FROM events WHERE campaign_id = :c AND starts_at >= NOW()', ['c' => $campaignId]),
            'open_incidents' => (int) Database::fetchColumn(
                "SELECT COUNT(*) FROM incidents WHERE campaign_id = :c AND status = 'open'", ['c' => $campaignId]),
            'coverage_lgas' => (int) Database::fetchColumn(
                'SELECT COUNT(DISTINCT s.lga_id) FROM supporters s WHERE s.campaign_id = :c AND s.lga_id IS NOT NULL AND s.deleted_at IS NULL',
                ['c' => $campaignId]),
            'total_lgas' => (int) Database::fetchColumn('SELECT COUNT(*) FROM lgas'),
        ];

        $contactStatuses = Database::fetchAll(
            'SELECT contact_status AS label, COUNT(*) AS value FROM supporters
              WHERE campaign_id = :c AND deleted_at IS NULL GROUP BY contact_status ORDER BY value DESC',
            ['c' => $campaignId]);

        $canvassingOutcomes = Database::fetchAll(
            'SELECT outcome AS label, COUNT(*) AS value FROM canvassing
              WHERE campaign_id = :c GROUP BY outcome ORDER BY value DESC',
            ['c' => $campaignId]);

        $followupStatuses = Database::fetchAll(
            'SELECT status AS label, COUNT(*) AS value FROM followups
              WHERE campaign_id = :c GROUP BY status ORDER BY value DESC',
            ['c' => $campaignId]);

        $weeklyActivity = Database::fetchAll(
            'SELECT DATE(activity_date) AS day, COUNT(*) AS value FROM canvassing
              WHERE campaign_id = :c AND activity_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)
              GROUP BY DATE(activity_date) ORDER BY day ASC',
            ['c' => $campaignId]);

        $areaBreakdown = Database::fetchAll(
            "SELECT COALESCE(l.name, 'Unassigned') AS label, COUNT(*) AS value
               FROM supporters s LEFT JOIN lgas l ON l.id = s.lga_id
              WHERE s.campaign_id = :c AND s.deleted_at IS NULL
              GROUP BY s.lga_id ORDER BY value DESC LIMIT 10",
            ['c' => $campaignId]);

        $recentActivity = Database::fetchAll(
            'SELECT c.*, s.full_name AS supporter_name, a.full_name AS agent_name, u.first_name AS user_first
               FROM canvassing c
               LEFT JOIN supporters s ON s.id = c.supporter_id
               LEFT JOIN agents a ON a.id = c.agent_id
               LEFT JOIN users u ON u.id = c.user_id
              WHERE c.campaign_id = :c
              ORDER BY c.created_at DESC LIMIT 10',
            ['c' => $campaignId]);

        $upcomingEvents = Database::fetchAll(
            "SELECT e.id, e.name, e.event_type, e.starts_at, e.venue,
                    (SELECT COUNT(*) FROM event_attendance a WHERE a.event_id = e.id AND a.attended = 1) AS attended_count
               FROM events e
              WHERE e.campaign_id = :c AND e.status NOT IN ('cancelled','completed')
              ORDER BY e.starts_at ASC LIMIT 5",
            ['c' => $campaignId]);

        $openIncidents = Database::fetchAll(
            "SELECT i.id, i.title, i.category, i.severity, i.status, i.created_at
               FROM incidents i
              WHERE i.campaign_id = :c AND i.status IN ('open','investigating','escalated')
              ORDER BY FIELD(i.severity, 'critical','high','medium','low'), i.created_at DESC LIMIT 6",
            ['c' => $campaignId]);

        $geoCoverage = Database::fetchAll(
            'SELECT st.name AS state_name, COUNT(DISTINCT s.lga_id) AS lgas_covered,
                    COUNT(DISTINCT s.ward_id) AS wards_covered,
                    COUNT(DISTINCT s.polling_unit_id) AS pus_covered,
                    COUNT(s.id) AS supporters
               FROM supporters s
               LEFT JOIN states st ON st.id = s.state_id
              WHERE s.campaign_id = :c AND s.deleted_at IS NULL AND s.state_id IS NOT NULL
              GROUP BY s.state_id ORDER BY supporters DESC LIMIT 12',
            ['c' => $campaignId]);

        $this->render('dashboard/index', [
            'pageTitle' => 'Command Centre',
            'pageSubtitle' => $campaign['name'],
            'campaign' => $campaign,
            'stats' => $stats,
            'contactStatuses' => $contactStatuses,
            'canvassingOutcomes' => $canvassingOutcomes,
            'followupStatuses' => $followupStatuses,
            'weeklyActivity' => $weeklyActivity,
            'areaBreakdown' => $areaBreakdown,
            'recentActivity' => $recentActivity,
            'upcomingEvents' => $upcomingEvents,
            'openIncidents' => $openIncidents,
            'geoCoverage' => $geoCoverage,
        ]);
    }

    /**
     * Lightweight board for users whose only role is field_agent.
     * Shows assigned follow-ups, today's canvassing, field session status
     * and the agent's assigned areas.
     */
    private function agentBoard(array $user, array $campaign): void
    {
        $agent = Database::fetch(
            'SELECT a.* FROM agents a WHERE a.user_id = :uid AND a.deleted_at IS NULL LIMIT 1',
            ['uid' => (int)$user['id']]
        );
        $agentId = $agent ? (int)$agent['id'] : 0;

        $openTasks = $agent
            ? Database::fetchAll(
                "SELECT f.*, s.full_name AS supporter_name, s.phone AS supporter_phone
                   FROM followups f
                   LEFT JOIN supporters s ON s.id = f.supporter_id
                  WHERE f.assigned_to_agent_id = :aid
                    AND f.status NOT IN ('completed','cancelled')
                  ORDER BY CASE f.priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'normal' THEN 2 ELSE 3 END, f.due_date ASC LIMIT 20",
                ['aid' => $agentId]
            )
            : [];

        $overdueCount = $agent
            ? (int) Database::fetchColumn(
                "SELECT COUNT(*) FROM followups
                  WHERE assigned_to_agent_id = :aid
                    AND status NOT IN ('completed','cancelled')
                    AND due_date IS NOT NULL AND due_date < CURDATE()",
                ['aid' => $agentId]
            )
            : 0;

        $todayCanvassing = $agent
            ? (int) Database::fetchColumn(
                'SELECT COUNT(*) FROM canvassing WHERE agent_id = :aid AND DATE(activity_date) = CURDATE()',
                ['aid' => $agentId]
            )
            : 0;

        $activeFieldActivity = $agent
            ? Database::fetch(
                'SELECT * FROM field_activities WHERE agent_id = :aid AND status = "started" ORDER BY started_at DESC LIMIT 1',
                ['aid' => $agentId]
            )
            : null;

        $assignedAreas = $agent
            ? Database::fetchAll(
                "SELECT aa.id, l.name AS lga_name, w.name AS ward_name, pu.name AS pu_name, ca.name AS area_name
                   FROM agent_assignments aa
                   LEFT JOIN lgas l ON l.id = aa.lga_id
                   LEFT JOIN wards w ON w.id = aa.ward_id
                   LEFT JOIN polling_units pu ON pu.id = aa.polling_unit_id
                   LEFT JOIN campaign_areas ca ON ca.id = aa.campaign_area_id
                  WHERE aa.agent_id = :aid AND aa.status = 'active'
                  ORDER BY aa.assigned_at DESC",
                ['aid' => $agentId]
            )
            : [];

        $recentCanvassing = $agent
            ? Database::fetchAll(
                'SELECT c.*, s.full_name AS supporter_name
                   FROM canvassing c
                   LEFT JOIN supporters s ON s.id = c.supporter_id
                  WHERE c.agent_id = :aid
                  ORDER BY c.activity_date DESC LIMIT 10',
                ['aid' => $agentId]
            )
            : [];

        $this->render('dashboard/agent', [
            'pageTitle' => 'My Field Board',
            'pageSubtitle' => $campaign['name'],
            'campaign' => $campaign,
            'agent' => $agent,
            'agentId' => $agentId,
            'myTasks' => $openTasks,
            'openCount' => count($openTasks),
            'overdueCount' => $overdueCount,
            'todayCanvassing' => $todayCanvassing,
            'activeFieldActivity' => $activeFieldActivity,
            'assignedAreas' => $assignedAreas,
            'recentCanvassing' => $recentCanvassing,
        ]);
    }
}
