<?php

declare(strict_types=1);

namespace Vts\Controllers;

use Vts\Core\Auth;
use Vts\Core\Controller;
use Vts\Core\Database;
use Vts\Core\Request;

/**
 * Module 21 — Privacy & data governance.
 * Consent management, opt-out handling, subject-access requests and erasure.
 */
class PrivacyController extends Controller
{
    public function index(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager', 'auditor');
        $campaign = $this->primaryCampaign();
        $campaignId = $campaign ? (int)$campaign['id'] : 0;

        $q = trim((string) Request::input('q'));
        $consent = (string) Request::input('consent');
        $type = (string) Request::input('type');
        $status = (string) Request::input('status');

        $where = ['s.campaign_id = :c', 's.deleted_at IS NULL'];
        $params = ['c' => $campaignId];
        if ($q !== '') {
            $where[] = '(s.full_name LIKE :q OR s.phone LIKE :q2 OR s.email LIKE :q3)';
            $params['q'] = "%$q%";
            $params['q2'] = "%$q%";
            $params['q3'] = "%$q%";
        }
        if ($consent !== '') {
            if ($consent === 'yes') { $where[] = 's.consent_given = 1'; }
            if ($consent === 'no') { $where[] = 's.consent_given = 0'; }
            if ($consent === 'opted_out') { $where[] = "s.contact_status = 'opted_out'"; }
            if ($consent === 'retention') { $where[] = 's.data_retention_until IS NOT NULL AND s.data_retention_until <= CURDATE()'; }
        }
        $whereSql = implode(' AND ', $where);

        $sql = "SELECT s.id, s.supporter_no, s.full_name, s.phone, s.email, s.consent_given, s.consent_at,
                       s.consent_source, s.communication_pref, s.data_retention_until, s.contact_status
                  FROM supporters s
                 WHERE $whereSql ORDER BY s.consent_given ASC, s.full_name ASC";
        $count = "SELECT COUNT(*) FROM supporters s WHERE $whereSql";
        $pagination = $this->paginate($sql, $params, $count, $params, 30);

        $stats = [
            'consented' => (int) Database::fetchColumn('SELECT COUNT(*) FROM supporters WHERE campaign_id = :c AND deleted_at IS NULL AND consent_given = 1', ['c' => $campaignId]),
            'no_consent' => (int) Database::fetchColumn('SELECT COUNT(*) FROM supporters WHERE campaign_id = :c AND deleted_at IS NULL AND consent_given = 0', ['c' => $campaignId]),
            'opted_out' => (int) Database::fetchColumn("SELECT COUNT(*) FROM supporters WHERE campaign_id = :c AND deleted_at IS NULL AND contact_status = 'opted_out'", ['c' => $campaignId]),
            'due_retention' => (int) Database::fetchColumn('SELECT COUNT(*) FROM supporters WHERE campaign_id = :c AND deleted_at IS NULL AND data_retention_until IS NOT NULL AND data_retention_until <= CURDATE()', ['c' => $campaignId]),
        ];

        $reqWhere = ['pr.campaign_id = :c'];
        $reqParams = ['c' => $campaignId];
        if ($type !== '') { $reqWhere[] = 'pr.request_type = :t'; $reqParams['t'] = $type; }
        if ($status !== '') { $reqWhere[] = 'pr.status = :st'; $reqParams['st'] = $status; }
        $reqWhereSql = implode(' AND ', $reqWhere);

        $reqSql = "SELECT pr.*, s.full_name AS supporter_name, u.first_name AS requester
                     FROM privacy_requests pr
                     LEFT JOIN supporters s ON s.id = pr.supporter_id
                     LEFT JOIN users u ON u.id = pr.requested_by
                    WHERE $reqWhereSql ORDER BY pr.created_at DESC";
        $reqCount = "SELECT COUNT(*) FROM privacy_requests pr WHERE $reqWhereSql";
        $requests = $this->paginate($reqSql, $reqParams, $reqCount, $reqParams, 15);

        $types = Database::fetchAll('SELECT DISTINCT request_type FROM privacy_requests WHERE campaign_id = :c ORDER BY request_type', ['c' => $campaignId]);
        $reqStatuses = ['open', 'in_progress', 'completed', 'rejected'];

        $this->render('privacy/index', [
            'pageTitle' => 'Privacy &amp; Consent',
            'pageSubtitle' => $campaign ? $campaign['name'] : '',
            'campaign' => $campaign,
            'pagination' => $pagination,
            'stats' => $stats,
            'requests' => $requests,
            'types' => $types,
            'reqStatuses' => $reqStatuses,
            'filters' => ['q' => $q, 'consent' => $consent, 'type' => $type, 'status' => $status],
        ]);
    }

    /** Mark a supporter as opted out. */
    public function optOut(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager');
        $supporter = $this->supporterOrFail((int)$id);
        $reason = trim((string) Request::input('reason'));

        Database::transaction(function () use ($supporter, $reason) {
            Database::update('supporters', [
                'consent_given' => 0,
                'consent_at' => null,
                'consent_source' => 'opt_out_request',
                'contact_status' => 'opted_out',
            ], 'id = :id', ['id' => (int)$supporter['id']]);

            Database::insert('privacy_requests', [
                'campaign_id' => (int)$supporter['campaign_id'],
                'supporter_id' => (int)$supporter['id'],
                'request_type' => 'opt_out',
                'status' => 'completed',
                'notes' => $reason ?: 'Opt-out recorded from privacy console.',
                'requested_by' => Auth::id(),
                'processed_by' => Auth::id(),
                'processed_at' => now_sql(),
            ]);
        });

        $this->audit('supporter_opt_out', 'privacy', 'supporter', (int)$supporter['id'], $reason ?: 'Opt-out recorded');
        $this->flash('success', "{$supporter['full_name']} marked as opted out.");
        $this->redirect('privacy');
    }

    /** Restore consent for a supporter. */
    public function reinstate(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager');
        $supporter = $this->supporterOrFail((int)$id);

        Database::update('supporters', [
            'consent_given' => 1,
            'consent_at' => now_sql(),
            'consent_source' => 'reinstate',
            'contact_status' => $supporter['contact_status'] === 'opted_out' ? 'new' : $supporter['contact_status'],
        ], 'id = :id', ['id' => (int)$supporter['id']]);

        $this->audit('supporter_consent_reinstate', 'privacy', 'supporter', (int)$supporter['id'], 'Consent reinstated');
        $this->flash('success', "Consent reinstated for {$supporter['full_name']}.");
        $this->redirect('privacy');
    }

    /** Register a subject-access request (access / correction / erasure / objection). */
    public function createRequest(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager');
        $campaign = $this->primaryCampaign();
        $campaignId = $campaign ? (int)$campaign['id'] : 0;

        $supporterId = (int) Request::input('supporter_id', 0);
        $type = (string) Request::input('request_type');
        $notes = trim((string) Request::input('notes'));

        $allowed = ['access', 'correction', 'erasure', 'objection', 'consent_renewal'];
        if (!in_array($type, $allowed, true)) {
            $this->errorJson('Invalid request type.', 422);
        }
        if (!$supporterId) {
            $this->errorJson('A supporter is required.', 422);
        }

        $supporter = Database::fetch('SELECT id, campaign_id FROM supporters WHERE id = :id AND deleted_at IS NULL', ['id' => $supporterId]);
        if (!$supporter) {
            $this->errorJson('Supporter not found.', 404);
        }

        Database::insert('privacy_requests', [
            'campaign_id' => $campaignId,
            'supporter_id' => $supporterId,
            'request_type' => $type,
            'status' => 'open',
            'notes' => $notes ?: null,
            'requested_by' => Auth::id(),
        ]);

        $this->audit('privacy_request_create', 'privacy', 'supporter', $supporterId, "New request: $type");
        $this->flash('success', "Privacy request ($type) logged.");
        $this->redirect('privacy');
    }

    /** Process a privacy request — supports erasure (anonymise) for the erasure type. */
    public function processRequest(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'data_manager');
        $request = Database::fetch('SELECT * FROM privacy_requests WHERE id = :id', ['id' => (int)$id]);
        if (!$request) {
            $this->errorJson('Request not found.', 404);
        }

        $action = (string) Request::input('action');
        if ($request['request_type'] === 'erasure' && $action === 'erase') {
            $supporterId = (int)$request['supporter_id'];
            if ($supporterId) {
                Database::update('supporters', [
                    'full_name' => '[Erased]',
                    'phone' => null,
                    'email' => null,
                    'address' => null,
                    'gender' => null,
                    'date_of_birth' => null,
                    'consent_given' => 0,
                    'consent_at' => null,
                    'consent_source' => 'erasure',
                    'contact_status' => 'erased',
                ], 'id = :id', ['id' => $supporterId]);
            }
            $this->audit('privacy_erasure', 'privacy', 'supporter', $supporterId, 'PII erased / anonymised');
        } else {
            $this->audit('privacy_request_process', 'privacy', 'privacy_request', (int)$request['id'], 'Request ' . $request['request_type'] . ' processed');
        }

        Database::update('privacy_requests', [
            'status' => 'completed',
            'processed_by' => Auth::id(),
            'processed_at' => now_sql(),
        ], 'id = :id', ['id' => (int)$request['id']]);

        $this->flash('success', 'Privacy request processed.');
        $this->redirect('privacy');
    }

    private function supporterOrFail(int $id): array
    {
        $supporter = Database::fetch('SELECT * FROM supporters WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);
        if (!$supporter) {
            $this->errorJson('Supporter not found.', 404);
        }
        return $supporter;
    }
}
