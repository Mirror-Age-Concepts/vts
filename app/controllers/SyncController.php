<?php

declare(strict_types=1);

namespace Vts\Controllers;

use Vts\Core\Auth;
use Vts\Core\Controller;
use Vts\Core\Database;
use Vts\Core\Request;

/**
 * Module 12 — Offline mode / sync ledger.
 * JSON API for field devices: pull recent records and push offline changes.
 * Auth: bearer API token (see Auth::user / Auth::requireRole).
 */
class SyncController extends Controller
{
    public function pull(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'field_agent', 'lga_coordinator', 'ward_coordinator', 'data_manager');
        $campaign = $this->primaryCampaign();
        $campaignId = $campaign ? (int)$campaign['id'] : 0;

        $since = (string) Request::input('since');
        $agentId = (int) Request::input('agent_id', 0);
        $device = trim((string) Request::input('device', 'unknown'));

        $sinceSql = '';
        $params = ['c' => $campaignId];
        if ($since !== '') {
            $sinceSql = ' AND updated_at > :since';
            $params['since'] = $since;
        }

        $agentWhere = '';
        if ($agentId) {
            $agentWhere = ' AND (agent_id IS NULL OR agent_id = :agent)';
            $params['agent'] = $agentId;
        }

        $batchId = Database::insert('sync_batches', [
            'campaign_id' => $campaignId,
            'agent_id' => $agentId ?: null,
            'user_id' => Auth::id(),
            'device_id' => $device ?: null,
            'direction' => 'pull',
            'status' => 'processing',
            'client_created_at' => $since ?: null,
        ]);

        $data = [
            'campaign' => ['id' => $campaignId, 'name' => $campaign['name']],
            'supporters' => Database::fetchAll(
                'SELECT id, supporter_no, full_name, phone, email, gender, state_id, lga_id, ward_id, polling_unit_id,
                        address, contact_status, support_level, follow_up_status, consent_given, assigned_agent_id, updated_at
                   FROM supporters
                  WHERE campaign_id = :c AND deleted_at IS NULL' . $sinceSql . $agentWhere . '
                  ORDER BY updated_at ASC',
                $params),
            'canvassing' => Database::fetchAll(
                'SELECT c.id, c.supporter_id, c.agent_id, c.activity_date, c.activity_type, c.outcome,
                        c.outcome_detail, c.notes, c.location_lat, c.location_lng, c.follow_up_required, c.created_at
                   FROM canvassing c
                  WHERE c.campaign_id = :c' . $sinceSql . $agentWhere . '
                  ORDER BY c.created_at ASC',
                $params),
            'field_activities' => Database::fetchAll(
                'SELECT fa.id, fa.agent_id, fa.activity_type, fa.status, fa.started_at, fa.ended_at, fa.notes
                   FROM field_activities fa
                  WHERE fa.campaign_id = :c' . $agentWhere . '
                  ORDER BY fa.started_at ASC',
                $params),
            'gps_logs' => Database::fetchAll(
                'SELECT g.id, g.field_activity_id, g.agent_id, g.latitude, g.longitude, g.accuracy_m, g.captured_at
                   FROM gps_logs g
                  WHERE g.agent_id IS NOT NULL' . ($agentId ? ' AND g.agent_id = :agent2' : '') . '
                  ORDER BY g.captured_at ASC LIMIT 500',
                $agentId ? ['agent2' => $agentId] : []),
        ];

        $total = count($data['supporters']) + count($data['canvassing']) + count($data['field_activities']) + count($data['gps_logs']);
        Database::update('sync_batches', [
            'status' => 'completed',
            'total' => $total,
            'successful' => $total,
            'completed_at' => now_sql(),
        ], 'id = :id', ['id' => $batchId]);

        $this->audit('sync_pull', 'sync', 'sync_batch', $batchId, "Pull batch ($total records)");
        $this->renderJson([
            'success' => true,
            'batch_id' => $batchId,
            'data' => $data,
        ]);
    }

    public function push(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'field_agent', 'lga_coordinator', 'ward_coordinator', 'data_manager');
        $campaign = $this->primaryCampaign();
        $campaignId = $campaign ? (int)$campaign['id'] : 0;

        $payload = Request::input();
        $batch = $payload['batch'] ?? [];
        $device = trim((string) ($payload['device'] ?? 'unknown'));
        $agentId = (int) ($payload['agent_id'] ?? 0);

        if (!is_array($batch) || $batch === []) {
            $this->errorJson('Empty batch.', 422);
        }

        $resolvedAgentId = $this->resolveAgentId($campaignId, $agentId);

        $batchId = Database::insert('sync_batches', [
            'campaign_id' => $campaignId,
            'agent_id' => $resolvedAgentId,
            'user_id' => Auth::id(),
            'device_id' => $device ?: null,
            'direction' => 'push',
            'status' => 'processing',
            'total' => count($batch),
        ]);

        $success = 0;
        $failed = 0;
        $conflicts = 0;

        foreach ($batch as $entry) {
            if (!is_array($entry) || !isset($entry['entity_type'], $entry['operation'])) {
                $failed++;
                continue;
            }
            $entityType = (string) $entry['entity_type'];
            $operation = (string) $entry['operation'];
            $clientId = isset($entry['client_record_id']) ? (string) $entry['client_record_id'] : null;
            $data = is_array($entry['payload'] ?? null) ? $entry['payload'] : [];

            $entryId = Database::insert('sync_entries', [
                'sync_batch_id' => $batchId,
                'campaign_id' => $campaignId,
                'entity_type' => $entityType,
                'client_record_id' => $clientId,
                'operation' => $operation,
                'payload' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'status' => 'pending',
            ]);

            try {
                $result = $this->applyEntry($campaignId, $resolvedAgentId, $entityType, $operation, $data);
                if ($result === 'duplicate') {
                    $conflicts++;
                    Database::update('sync_entries', ['status' => 'duplicate'], 'id = :id', ['id' => $entryId]);
                } else {
                    $success++;
                    Database::update('sync_entries', [
                        'status' => 'success',
                        'entity_id' => $result,
                    ], 'id = :id', ['id' => $entryId]);
                }
            } catch (\Throwable $e) {
                $failed++;
                Database::update('sync_entries', [
                    'status' => 'failed',
                    'error' => substr($e->getMessage(), 0, 255),
                ], 'id = :id', ['id' => $entryId]);
            }
        }

        Database::update('sync_batches', [
            'status' => $failed ? ($conflicts ? 'partial' : 'completed') : 'completed',
            'successful' => $success,
            'failed' => $failed,
            'conflict' => $conflicts,
            'completed_at' => now_sql(),
        ], 'id = :id', ['id' => $batchId]);

        $this->audit('sync_push', 'sync', 'sync_batch', $batchId, "Push batch: $success ok, $failed failed, $conflicts conflicts");
        $this->renderJson([
            'success' => true,
            'batch_id' => $batchId,
            'summary' => ['success' => $success, 'failed' => $failed, 'conflicts' => $conflicts],
        ]);
    }

    /** Resolve the agent id for the authenticated user, or the supplied id. */
    private function resolveAgentId(int $campaignId, int $agentId): ?int
    {
        $agent = Database::fetch(
            'SELECT id FROM agents WHERE campaign_id = :c AND user_id = :u LIMIT 1',
            ['c' => $campaignId, 'u' => Auth::id()]);
        if ($agent) {
            return (int)$agent['id'];
        }
        if ($agentId) {
            $exists = Database::fetch('SELECT id FROM agents WHERE id = :id AND campaign_id = :c', ['id' => $agentId, 'c' => $campaignId]);
            return $exists ? $agentId : null;
        }
        return null;
    }

    /** Apply an offline entry. Returns new entity id or 'duplicate'. */
    private function applyEntry(int $campaignId, ?int $agentId, string $entityType, string $operation, array $data)
    {
        $clientId = (string) ($data['client_record_id'] ?? '');
        if ($clientId !== '') {
            $existing = Database::fetch(
                'SELECT id FROM sync_entries WHERE campaign_id = :c AND entity_type = :t AND client_record_id = :cr AND status IN (\'success\',\'duplicate\') LIMIT 1',
                ['c' => $campaignId, 't' => $entityType, 'cr' => $clientId]);
            if ($existing) {
                return 'duplicate';
            }
        }

        switch ($entityType) {
            case 'canvassing':
                if ($operation === 'create' || $operation === 'update') {
                    $outcome = (string) ($data['outcome'] ?? 'contacted');
                    if (!in_array($outcome, ['interested', 'undecided', 'committed', 'declined', 'not_interested', 'not_reached', 'contacted', 'other'], true)) {
                        $outcome = 'contacted';
                    }
                    return Database::insert('canvassing', [
                        'campaign_id' => $campaignId,
                        'supporter_id' => $data['supporter_id'] ?? null,
                        'agent_id' => $agentId ?: ($data['agent_id'] ?? null),
                        'user_id' => Auth::id(),
                        'activity_date' => $data['activity_date'] ?? now_sql(),
                        'activity_type' => (string) ($data['activity_type'] ?? 'door_knock'),
                        'outcome' => $outcome,
                        'outcome_detail' => isset($data['outcome_detail']) ? substr((string) $data['outcome_detail'], 0, 500) : null,
                        'notes' => $data['notes'] ?? null,
                        'location_lat' => isset($data['location_lat']) ? (float) $data['location_lat'] : null,
                        'location_lng' => isset($data['location_lng']) ? (float) $data['location_lng'] : null,
                        'follow_up_required' => (int) ($data['follow_up_required'] ?? 0),
                        'created_by' => Auth::id(),
                    ]);
                }
                break;

            case 'gps_log':
                if ($operation === 'create') {
                    if (!isset($data['latitude'], $data['longitude'])) {
                        throw new \RuntimeException('Latitude and longitude are required.');
                    }
                    return Database::insert('gps_logs', [
                        'field_activity_id' => $data['field_activity_id'] ?? null,
                        'agent_id' => $agentId ?: ($data['agent_id'] ?? null),
                        'user_id' => Auth::id(),
                        'latitude' => (float) $data['latitude'],
                        'longitude' => (float) $data['longitude'],
                        'accuracy_m' => isset($data['accuracy_m']) ? (float) $data['accuracy_m'] : null,
                        'captured_at' => $data['captured_at'] ?? now_sql(),
                        'source' => (string) ($data['source'] ?? 'device'),
                    ]);
                }
                break;

            case 'field_activity':
                if ($operation === 'create') {
                    return Database::insert('field_activities', [
                        'campaign_id' => $campaignId,
                        'agent_id' => $agentId ?: ($data['agent_id'] ?? null),
                        'activity_type' => (string) ($data['activity_type'] ?? 'field_work'),
                        'status' => (string) ($data['status'] ?? 'started'),
                        'started_at' => $data['started_at'] ?? now_sql(),
                        'ended_at' => $data['ended_at'] ?? null,
                        'notes' => $data['notes'] ?? null,
                    ]);
                }
                break;

            case 'incident':
                if ($operation === 'create') {
                    return Database::insert('incidents', [
                        'campaign_id' => $campaignId,
                        'title' => (string) ($data['title'] ?? 'Field incident'),
                        'category' => (string) ($data['category'] ?? 'other'),
                        'severity' => (string) ($data['severity'] ?? 'medium'),
                        'status' => 'open',
                        'location' => $data['location'] ?? null,
                        'description' => $data['description'] ?? null,
                        'reported_by' => Auth::id(),
                    ]);
                }
                break;

            case 'event_attendance':
                if ($operation === 'create') {
                    $eventId = (int) ($data['event_id'] ?? 0);
                    if (!$eventId) {
                        throw new \RuntimeException('event_id is required.');
                    }
                    return Database::insert('event_attendance', [
                        'event_id' => $eventId,
                        'supporter_id' => $data['supporter_id'] ?? null,
                        'agent_id' => $agentId ?: ($data['agent_id'] ?? null),
                        'attended' => (int) ($data['attended'] ?? 1),
                    ]);
                }
                break;
        }

        throw new \RuntimeException("Unsupported sync entity: $entityType/$operation");
    }
}
