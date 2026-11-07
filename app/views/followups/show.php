<?php
/** @var array $followup @var array $history */
use Vts\Core\Auth;
use Vts\Core\Csrf;

$canAct = Auth::hasRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator', 'field_agent');
$canEdit = Auth::hasRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator');
$priorityBadge = ['urgent' => 'danger', 'high' => 'warning', 'normal' => 'primary', 'low' => 'secondary'];
$statusBadge = ['completed' => 'success', 'cancelled' => 'secondary', 'in_progress' => 'info', 'assigned' => 'primary', 'pending' => 'light'];
$followupId = (int)$followup['id'];
$isClosed = in_array($followup['status'], ['completed', 'cancelled'], true);
$isOverdue = !empty($followup['due_date']) && !$isClosed && strtotime($followup['due_date']) < strtotime('today');
$assignee = $followup['agent_name'] ?? trim(($followup['user_first'] ?? '') . ' ' . ($followup['user_last'] ?? ''));
?>
<div class="detail-hero">
  <span class="page-head-icon" aria-hidden="true">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 17l6-6-6-6M12 19h8"/></svg>
  </span>
  <div class="detail-identity">
    <h2><?= e($followup['title']) ?></h2>
    <div class="detail-meta">
      <span class="badge text-bg-<?= $priorityBadge[$followup['priority']] ?? 'secondary' ?>"><?= e($followup['priority']) ?></span>
      <span class="badge text-bg-<?= $statusBadge[$followup['status']] ?? 'secondary' ?>"><?= e(str_replace('_', ' ', $followup['status'])) ?></span>
      <?php if ($isOverdue): ?><span class="badge text-bg-danger">Overdue</span><?php endif; ?>
      <span><?= e($followup['supporter_name'] ?? '—') ?><?= !empty($followup['supporter_no']) ? ' · ' . e($followup['supporter_no']) : '' ?></span>
    </div>
  </div>
  <div class="detail-actions">
    <a href="<?= e(url('followups')) ?>" class="btn btn-outline-secondary btn-sm">Back</a>
    <?php if ($canEdit): ?><a href="<?= e(url('followups/' . $followupId . '/edit')) ?>" class="btn btn-outline-primary btn-sm">Edit</a><?php endif; ?>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="vts-card p-4 mb-3">
      <h5 class="form-section-title">Follow-up details</h5>
      <dl class="detail-list">
        <dt>Supporter</dt>
        <dd><?= e($followup['supporter_name'] ?? '—') ?> · <a href="<?= e(url('supporters/' . $followup['supporter_id'])) ?>">View profile →</a></dd>
        <dt>Phone</dt><dd><?= e($followup['supporter_phone'] ?? '—') ?></dd>
        <dt>Assignee</dt><dd><?= e($assignee ?: 'Unassigned') ?></dd>
        <dt>Due date</dt><dd><?= e($followup['due_date'] ? date('d M Y', strtotime($followup['due_date'])) : '—') ?></dd>
        <?php if (!empty($followup['reminder_at'])): ?>
          <dt>Reminder</dt>
          <dd><?= e(date('d M Y H:i', strtotime($followup['reminder_at']))) ?><?= $followup['reminder_at'] <= date('Y-m-d H:i:s') && !$isClosed ? ' <span class="badge text-bg-warning">due</span>' : '' ?></dd>
        <?php endif; ?>
        <dt>Created</dt><dd><?= e(date('d M Y H:i', strtotime($followup['created_at']))) ?></dd>
        <?php if (!empty($followup['started_at'])): ?><dt>Started</dt><dd><?= e(date('d M Y H:i', strtotime($followup['started_at']))) ?></dd><?php endif; ?>
        <?php if (!empty($followup['completed_at'])): ?><dt>Completed</dt><dd><?= e(date('d M Y H:i', strtotime($followup['completed_at']))) ?></dd><?php endif; ?>
        <?php if (!empty($followup['cancelled_reason'])): ?><dt>Cancel reason</dt><dd><?= nl2br(e($followup['cancelled_reason'])) ?></dd><?php endif; ?>
        <?php if (!empty($followup['description'])): ?><dt>Description</dt><dd><?= nl2br(e($followup['description'])) ?></dd><?php endif; ?>
        <?php if (!empty($followup['result'])): ?><dt>Result</dt><dd><?= nl2br(e($followup['result'])) ?></dd><?php endif; ?>
      </dl>
    </div>

    <?php if ($canAct && !$isClosed): ?>
    <div class="vts-card p-4">
      <h5 class="form-section-title">Update task</h5>
      <?php if ($followup['status'] !== 'in_progress'): ?>
      <form id="startForm" class="d-grid mb-3">
        <?= Csrf::field() ?>
        <button class="btn btn-outline-primary" type="submit">Start working on this</button>
      </form>
      <?php endif; ?>
      <form id="completeForm" class="input-group mb-3">
        <?= Csrf::field() ?>
        <input type="text" class="form-control" name="result" placeholder="Outcome / result of the follow-up…" aria-label="Follow-up result">
        <button class="btn btn-success" type="submit">Mark complete</button>
      </form>
      <form id="cancelForm" class="input-group">
        <?= Csrf::field() ?>
        <input type="text" class="form-control" name="reason" placeholder="Reason for cancelling…" aria-label="Cancellation reason">
        <button class="btn btn-outline-danger" type="submit">Cancel follow-up</button>
      </form>
    </div>
    <?php endif; ?>
  </div>

  <div class="col-lg-5">
    <div class="vts-card h-100">
      <div class="card-header-custom"><span>Recent contact history</span></div>
      <?php if (empty($history)): ?>
        <div class="vts-empty compact">
          <span class="vts-empty-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
          </span>
          <h5>No history yet</h5>
          <p>Status changes will be listed here.</p>
        </div>
      <?php else: ?>
        <ul class="list-unstyled small mb-0 p-3 scroll-list">
          <?php foreach ($history as $h): ?>
            <li class="mb-2 pb-2 border-bottom">
              <span class="badge text-bg-light"><?= e($h['action']) ?></span>
              <div class="text-muted mt-1"><?= e($h['details'] ?? '') ?> <span class="text-nowrap">· <?= e(date('d M H:i', strtotime($h['created_at']))) ?></span></div>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </div>
</div>
<script>
  function vtsPostForm(formId, url) {
    var form = document.getElementById(formId);
    if (!form) { return; }
    form.addEventListener('submit', function (ev) {
      ev.preventDefault();
      var btn = ev.target.querySelector('button');
      btn.disabled = true;
      var fd = new FormData(this);
      fetch(url, { method:'POST', body:new URLSearchParams(fd), credentials:'same-origin', headers:{'X-Requested-With':'XMLHttpRequest'} })
        .then(function (r) { return r.json(); }).then(function (res) {
          if (res.success) { window.vtsToast('success', res.message); setTimeout(function () { window.location.reload(); }, 600); }
          else { window.vtsToast('danger', res.message); btn.disabled = false; }
        });
    });
  }
  vtsPostForm('startForm', <?= json_encode(url('followups/' . $followupId . '/start')) ?>);
  vtsPostForm('completeForm', <?= json_encode(url('followups/' . $followupId . '/complete')) ?>);
  vtsPostForm('cancelForm', <?= json_encode(url('followups/' . $followupId . '/cancelled')) ?>);
</script>
