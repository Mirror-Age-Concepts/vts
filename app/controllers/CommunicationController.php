<?php

declare(strict_types=1);

namespace Vts\Controllers;

use Vts\Core\Auth;
use Vts\Core\Controller;
use Vts\Core\Database;
use Vts\Core\Request;
use Vts\Core\Validator;

class CommunicationController extends Controller
{
    private const CHANNELS = ['sms', 'whatsapp', 'email', 'push'];
    private const STATUSES = ['draft', 'pending_approval', 'approved', 'sent', 'partially_sent', 'failed'];

    public function index(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'communications_officer');
        $campaign = $this->primaryCampaign();
        $campaignId = $campaign ? (int)$campaign['id'] : 0;

        $messages = Database::fetchAll(
            'SELECT c.*, u.first_name AS created_first, u.last_name AS created_last, t.name AS template_name,
                    ap.first_name AS approved_first, ap.last_name AS approved_last
               FROM communications c
               LEFT JOIN users u ON u.id = c.created_by
               LEFT JOIN message_templates t ON t.id = c.template_id
               LEFT JOIN users ap ON ap.id = c.approved_by
              WHERE c.campaign_id = :c ORDER BY c.created_at DESC LIMIT 100',
            ['c' => $campaignId]);

        $templates = Database::fetchAll(
            'SELECT * FROM message_templates WHERE campaign_id = :c AND is_archived = 0 ORDER BY name',
            ['c' => $campaignId]);

        $segment = [
            'total' => (int) Database::fetchColumn('SELECT COUNT(*) FROM supporters WHERE campaign_id = :c AND deleted_at IS NULL', ['c' => $campaignId]),
            'with_phone' => (int) Database::fetchColumn('SELECT COUNT(*) FROM supporters WHERE campaign_id = :c AND deleted_at IS NULL AND phone IS NOT NULL', ['c' => $campaignId]),
            'with_email' => (int) Database::fetchColumn('SELECT COUNT(*) FROM supporters WHERE campaign_id = :c AND deleted_at IS NULL AND email IS NOT NULL', ['c' => $campaignId]),
            'opted_out' => (int) Database::fetchColumn("SELECT COUNT(*) FROM supporters WHERE campaign_id = :c AND deleted_at IS NULL AND (contact_status = 'opted_out' OR consent_given = 0)", ['c' => $campaignId]),
            'reachable_sms' => (int) Database::fetchColumn("SELECT COUNT(*) FROM supporters WHERE campaign_id = :c AND deleted_at IS NULL AND phone IS NOT NULL AND contact_status <> 'opted_out' AND consent_given = 1", ['c' => $campaignId]),
        ];

        $pendingApproval = (int) Database::fetchColumn(
            "SELECT COUNT(*) FROM communications WHERE campaign_id = :c AND status = 'pending_approval'", ['c' => $campaignId]);

        $this->render('communications/index', [
            'pageTitle' => 'Communications',
            'pageSubtitle' => $campaign ? $campaign['name'] : '',
            'campaign' => $campaign,
            'messages' => $messages,
            'templates' => $templates,
            'segment' => $segment,
            'channels' => self::CHANNELS,
            'statuses' => self::STATUSES,
            'pendingApproval' => $pendingApproval,
        ]);
    }

    public function save(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'communications_officer');
        $campaign = $this->primaryCampaign();
        if (!$campaign) {
            $this->errorJson('Create a campaign first.', 422);
        }
        $data = Request::all();
        $errors = Validator::validate($data, [
            'channel' => 'required|in:' . implode(',', self::CHANNELS),
            'body' => 'required',
        ]);
        if ($errors) {
            $this->errorJson('Please fix the highlighted fields.', 422, $errors);
        }

        $channel = $data['channel'];
        [$recipients, $recipientCount] = $this->resolveRecipients((int)$campaign['id'], $channel);

        $status = (string)($data['status'] ?? 'draft');
        if (!in_array($status, self::STATUSES, true)) {
            $status = 'draft';
        }
        // Enforce the approval gate: campaign_director may send directly, others
        // only draft / request approval.
        $isApprover = Auth::hasRole('super_admin', 'campaign_director');
        if (!$isApprover && in_array($status, ['sent', 'approved'], true)) {
            $status = 'pending_approval';
        }

        $id = Database::insert('communications', [
            'campaign_id' => (int)$campaign['id'],
            'channel' => $channel,
            'subject' => ($data['subject'] ?? '') !== '' ? trim($data['subject']) : null,
            'body' => trim($data['body']),
            'template_id' => (int)($data['template_id'] ?? 0) ?: null,
            'recipient_count' => $recipientCount,
            'status' => $status,
            'scheduled_for' => ($data['scheduled_for'] ?? '') !== '' && strtotime($data['scheduled_for']) ? date('Y-m-d H:i:s', strtotime($data['scheduled_for'])) : null,
            'sent_at' => $status === 'sent' ? now_sql() : null,
            'approved_by' => $status === 'sent' ? Auth::id() : null,
            'created_by' => Auth::id(),
        ]);

        // Materialize the recipient ledger when sending or when scheduling.
        if (in_array($status, ['sent', 'approved', 'pending_approval'], true)) {
            $this->materializeRecipients($id, $recipients, (int)$campaign['id']);
        }

        $message = match ($status) {
            'sent' => 'Message sent to ' . number_format($recipientCount) . ' recipients (opt-outs excluded).',
            'approved' => 'Message approved. Ready to send.',
            'pending_approval' => 'Submitted for approval.',
            default => 'Message saved as draft.',
        };
        $this->audit('communication_create', 'communication', 'communication', $id,
            "Created $channel message for $recipientCount recipients (status: $status)");
        $this->successJson(['id' => $id], $message);
    }

    public function show(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'communications_officer');
        $message = $this->findMessage((int)$id);
        $recipients = Database::fetchAll(
            "SELECT cr.*, s.full_name AS supporter_name, s.supporter_no
               FROM communication_recipients cr
               LEFT JOIN supporters s ON s.id = cr.supporter_id
              WHERE cr.communication_id = :id
              ORDER BY cr.status, cr.id LIMIT 500",
            ['id' => (int)$id]);

        $counts = [
            'pending' => count(array_filter($recipients, fn($r) => $r['status'] === 'pending')),
            'sent' => count(array_filter($recipients, fn($r) => $r['status'] === 'sent')),
            'delivered' => count(array_filter($recipients, fn($r) => $r['status'] === 'delivered')),
            'failed' => count(array_filter($recipients, fn($r) => $r['status'] === 'failed')),
            'opted_out' => count(array_filter($recipients, fn($r) => $r['status'] === 'opted_out')),
        ];

        $campaign = Database::fetch('SELECT id, name FROM campaigns WHERE id = :c', ['c' => (int)$message['campaign_id']]);

        $this->render('communications/show', [
            'pageTitle' => 'Message #' . $id,
            'pageSubtitle' => $campaign ? $campaign['name'] : '',
            'campaign' => $campaign,
            'message' => $message,
            'recipients' => $recipients,
            'counts' => $counts,
            'statuses' => self::STATUSES,
        ]);
    }

    public function approve(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director');
        $message = $this->findMessage((int)$id);
        if (!in_array($message['status'], ['pending_approval', 'draft', 'approved'], true)) {
            $this->errorJson('This message cannot be approved in its current state.');
        }
        Database::update('communications', [
            'status' => 'approved',
            'approved_by' => Auth::id(),
        ], 'id = :id', ['id' => (int)$id]);
        $this->audit('communication_approve', 'communication', 'communication', (int)$id, 'Approved message for sending');
        $this->successJson([], 'Message approved.');
    }

    public function send(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director');
        $message = $this->findMessage((int)$id);
        if ($message['status'] === 'sent') {
            $this->errorJson('Message already sent.');
        }
        if (!in_array($message['status'], ['approved', 'pending_approval', 'draft'], true)) {
            $this->errorJson('This message cannot be sent in its current state.');
        }

        // Simulated provider dispatch: mark each ledger row sent/delivered.
        Database::transaction(function () use ($message, $id) {
            $rows = Database::fetchAll(
                "SELECT id FROM communication_recipients WHERE communication_id = :id AND status = 'pending'",
                ['id' => (int)$id]);
            foreach ($rows as $row) {
                Database::update('communication_recipients', ['status' => 'sent'], 'id = :id', ['id' => (int)$row['id']]);
            }
        });

        Database::update('communications', [
            'status' => 'sent',
            'sent_at' => now_sql(),
            'approved_by' => $message['approved_by'] ?: Auth::id(),
        ], 'id = :id', ['id' => (int)$id]);

        $this->audit('communication_send', 'communication', 'communication', (int)$id, 'Dispatched message to recipients');
        $this->successJson([], 'Message sent.');
    }

    // -----------------------------------------------------------------------
    // Templates
    // -----------------------------------------------------------------------

    public function saveTemplate(): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'communications_officer');
        $campaign = $this->primaryCampaign();
        if (!$campaign) {
            $this->errorJson('Create a campaign first.', 422);
        }
        $data = Request::all();
        $errors = Validator::validate($data, [
            'name' => 'required|max:190',
            'channel' => 'required|in:' . implode(',', self::CHANNELS),
            'body' => 'required',
        ]);
        if ($errors) {
            $this->errorJson('Please fix the highlighted fields.', 422, $errors);
        }

        $id = (int)($data['id'] ?? 0);
        $fields = [
            'campaign_id' => (int)$campaign['id'],
            'name' => trim($data['name']),
            'channel' => $data['channel'],
            'subject' => ($data['subject'] ?? '') !== '' ? trim($data['subject']) : null,
            'body' => trim($data['body']),
            'is_default' => (int)(bool)($data['is_default'] ?? 0),
        ];

        if ($id) {
            unset($fields['campaign_id']);
            Database::update('message_templates', $fields, 'id = :id AND campaign_id = :c', ['id' => $id, 'c' => (int)$campaign['id']]);
            $message = 'Template updated.';
        } else {
            $id = (int) Database::insert('message_templates', $fields);
            $message = 'Template created.';
        }
        $this->audit('template_save', 'communication', 'message_templates', $id, 'Saved template: ' . trim($data['name']));
        $this->successJson(['id' => $id], $message);
    }

    public function deleteTemplate(string $id): void
    {
        Auth::requireRole('super_admin', 'campaign_director', 'communications_officer');
        $campaign = $this->primaryCampaign();
        if (!$campaign) {
            $this->errorJson('No active campaign.', 422);
        }
        Database::update('message_templates', ['is_archived' => 1], 'id = :id AND campaign_id = :c', ['id' => (int)$id, 'c' => (int)$campaign['id']]);
        $this->audit('template_delete', 'communication', 'message_templates', (int)$id, 'Archived template');
        $this->successJson([], 'Template archived.');
    }

    // -----------------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------------

    /** Resolve the reachable recipient list for a channel, excluding opt-outs. */
    private function resolveRecipients(int $campaignId, string $channel): array
    {
        if ($channel === 'email' || $channel === 'push') {
            $sql = "SELECT id, email AS contact FROM supporters
                     WHERE campaign_id = :c AND deleted_at IS NULL AND email IS NOT NULL
                       AND contact_status <> 'opted_out' AND consent_given = 1";
        } else {
            $sql = "SELECT id, phone AS contact FROM supporters
                     WHERE campaign_id = :c AND deleted_at IS NULL AND phone IS NOT NULL
                       AND contact_status <> 'opted_out' AND consent_given = 1";
        }
        $rows = Database::fetchAll($sql, ['c' => $campaignId]);
        return [$rows, count($rows)];
    }

    /** Insert one ledger row per recipient so delivery/opt-out is traceable. */
    private function materializeRecipients(int $communicationId, array $recipients, int $campaignId): void
    {
        foreach ($recipients as $r) {
            Database::insert('communication_recipients', [
                'communication_id' => $communicationId,
                'supporter_id' => (int)$r['id'],
                'contact_value' => (string)($r['contact'] ?? ''),
                'status' => 'pending',
            ]);
        }
        // Record opted-out supporters excluded from this dispatch.
        $optedOut = Database::fetchAll(
            "SELECT id, phone AS contact FROM supporters
              WHERE campaign_id = :c AND deleted_at IS NULL AND contact_status = 'opted_out'",
            ['c' => $campaignId]);
        foreach ($optedOut as $r) {
            Database::insert('communication_recipients', [
                'communication_id' => $communicationId,
                'supporter_id' => (int)$r['id'],
                'contact_value' => (string)($r['contact'] ?? ''),
                'status' => 'opted_out',
            ]);
        }
    }

    private function findMessage(int $id): array
    {
        $message = Database::fetch(
            'SELECT c.*, u.first_name AS created_first, u.last_name AS created_last, t.name AS template_name
               FROM communications c
               LEFT JOIN users u ON u.id = c.created_by
               LEFT JOIN message_templates t ON t.id = c.template_id
              WHERE c.id = :id LIMIT 1',
            ['id' => $id]);
        if (!$message) {
            $this->errorJson('Message not found.', 404);
        }
        return $message;
    }
}
