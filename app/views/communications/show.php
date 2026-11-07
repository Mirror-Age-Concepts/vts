<?php
/** @var array|null $campaign @var array $message @var array $recipients @var array $counts @var array $statuses */
use Vts\Core\Auth;
use Vts\Core\Csrf;

$isApprover = Auth::hasRole('super_admin', 'campaign_director');
$statusBadge = ['draft' => 'secondary', 'pending_approval' => 'warning', 'approved' => 'info', 'sent' => 'success', 'partially_sent' => 'warning', 'failed' => 'danger'];
$author = trim(($message['created_first'] ?? '') . ' ' . ($message['created_last'] ?? ''));
?>
<div class="detail-hero">
  <span class="page-head-icon" aria-hidden="true">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.38 8.38 0 0 1-8.5 8.5 8.5 8.5 0 0 1-3.8-.9L3 21l1.9-5.7a8.5 8.5 0 1 1 16.1-3.8z"/></svg>
  </span>
  <div class="detail-identity">
    <h2><?= e($message['subject'] ?? '(no subject)') ?></h2>
    <div class="detail-meta">
      <span class="badge text-bg-light"><?= e(strtoupper($message['channel'])) ?></span>
      <span class="badge text-bg-<?= $statusBadge[$message['status']] ?? 'secondary' ?>"><?= e(str_replace('_', ' ', $message['status'])) ?></span>
      <span><?= e(date('d M Y H:i', strtotime($message['created_at']))) ?></span>
      <?php if ($author !== ''): ?><span>· <?= e($author) ?></span><?php endif; ?>
    </div>
  </div>
  <div class="detail-actions">
    <a href="<?= e(url('communications')) ?>" class="btn btn-outline-secondary btn-sm">&larr; All messages</a>
    <?php if ($isApprover && in_array($message['status'], ['pending_approval', 'draft'], true)): ?>
    <form method="post" action="<?= e(url('communications/' . $message['id'] . '/approve')) ?>" data-json class="m-0">
      <?= Csrf::field() ?>
      <button class="btn btn-outline-primary btn-sm" type="submit">Approve</button>
    </form>
    <?php endif; ?>
    <?php if ($isApprover && in_array($message['status'], ['approved', 'pending_approval', 'draft'], true)): ?>
    <form method="post" action="<?= e(url('communications/' . $message['id'] . '/send')) ?>" data-json class="m-0">
      <?= Csrf::field() ?>
      <button class="btn btn-primary btn-sm" type="submit">Send now</button>
    </form>
    <?php endif; ?>
  </div>
</div>

<div class="row g-3 mb-3">
  <div class="col-lg-7">
    <div class="vts-card p-4 h-100">
      <h5 class="form-section-title">Message</h5>
      <?php if ($message['template_name'] || $message['scheduled_for']): ?>
        <p class="text-muted small mb-3">
          <?php if ($message['template_name']): ?>Template: <strong><?= e($message['template_name']) ?></strong><?php endif; ?>
          <?php if ($message['scheduled_for']): ?><?= $message['template_name'] ? ' · ' : '' ?>Scheduled: <strong><?= e(date('d M Y H:i', strtotime($message['scheduled_for']))) ?></strong><?php endif; ?>
        </p>
      <?php endif; ?>
      <div class="p-3 card-surface-2 rounded border small"><?= nl2br(e($message['body'])) ?></div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="vts-card h-100">
      <div class="card-header-custom"><span>Delivery</span></div>
      <div class="p-3">
        <div class="row g-3 text-center">
          <div class="col-4"><div class="stat-label">Queued</div><div class="stat-value"><?= number_format($counts['pending']) ?></div></div>
          <div class="col-4"><div class="stat-label">Sent</div><div class="stat-value text-info"><?= number_format($counts['sent']) ?></div></div>
          <div class="col-4"><div class="stat-label">Delivered</div><div class="stat-value text-success"><?= number_format($counts['delivered']) ?></div></div>
          <div class="col-4"><div class="stat-label">Failed</div><div class="stat-value text-danger"><?= number_format($counts['failed']) ?></div></div>
          <div class="col-4"><div class="stat-label">Opted out</div><div class="stat-value text-muted"><?= number_format($counts['opted_out']) ?></div></div>
          <div class="col-4"><div class="stat-label">Recipients</div><div class="stat-value"><?= number_format((int)$message['recipient_count']) ?></div></div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="vts-card">
  <div class="card-header-custom"><span>Recipient ledger (<?= number_format(count($recipients)) ?>)</span></div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th scope="col">Supporter</th><th scope="col">Contact</th><th scope="col">Status</th><th scope="col">Queued</th></tr></thead>
      <tbody>
      <?php if (empty($recipients)): ?>
        <tr><td colspan="4">
          <div class="vts-empty compact">
            <span class="vts-empty-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
            </span>
            <h5>No recipients recorded</h5>
            <p>Send or approve the message to build the recipient ledger.</p>
          </div>
        </td></tr>
      <?php else: foreach ($recipients as $r): ?>
        <tr>
          <td class="small fw-semibold"><?= e($r['supporter_name'] ?? '—') ?></td>
          <td class="small"><?= e($r['contact_value'] ?? '—') ?></td>
          <td><span class="badge text-bg-<?= match ($r['status']) { 'delivered' => 'success', 'sent' => 'info', 'failed' => 'danger', 'opted_out' => 'secondary', default => 'warning' } ?>"><?= e($r['status']) ?></span></td>
          <td class="small text-muted"><?= e(date('d M Y H:i', strtotime($r['created_at']))) ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
