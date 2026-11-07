<?php
/** @var array $activity @var array $followups */
$outcomeBadge = ['contacted' => 'success', 'no_response' => 'warning', 'follow_up_required' => 'info', 'opted_out' => 'danger', 'unavailable' => 'secondary', 'requested_info' => 'primary', 'other' => 'light'];
$outcome = (string)$activity['outcome'];
$recordedBy = $activity['agent_name'] ?? trim(($activity['user_first'] ?? '') . ' ' . ($activity['user_last'] ?? ''));
?>
<div class="detail-hero">
  <span class="page-head-icon" aria-hidden="true">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M9 15l2 2 4-4"/></svg>
  </span>
  <div class="detail-identity">
    <h2><?= e(ucwords(str_replace('_', ' ', $activity['activity_type']))) ?></h2>
    <div class="detail-meta">
      <span class="badge text-bg-<?= $outcomeBadge[$outcome] ?? 'secondary' ?>"><?= e(str_replace('_', ' ', $outcome)) ?></span>
      <span><?= e(date('d M Y H:i', strtotime($activity['activity_date']))) ?></span>
      <?= (int)$activity['follow_up_required'] === 1 ? '<span class="badge text-bg-info">Follow-up required</span>' : '' ?>
    </div>
  </div>
  <div class="detail-actions">
    <a href="<?= e(url('canvassing')) ?>" class="btn btn-outline-secondary btn-sm">Back to activity</a>
  </div>
</div>

<div class="vts-card p-4 mw-820">
  <h5 class="form-section-title">Activity details</h5>
  <dl class="detail-list">
    <dt>Supporter</dt>
    <dd><?= e($activity['supporter_name'] ?? '—') ?> <?= $activity['supporter_no'] ? '<code>' . e($activity['supporter_no']) . '</code>' : '' ?></dd>
    <dt>Phone</dt><dd><?= e($activity['supporter_phone'] ?? '—') ?></dd>
    <dt>Agent / user</dt><dd><?= e($recordedBy ?: '—') ?></dd>
    <?php if (!empty($activity['outcome_detail'])): ?><dt>Outcome detail</dt><dd><?= e($activity['outcome_detail']) ?></dd><?php endif; ?>
    <?php if (!empty($activity['location_lat'])): ?><dt>GPS</dt><dd><code><?= e($activity['location_lat']) ?>, <?= e($activity['location_lng']) ?></code></dd><?php endif; ?>
    <?php if (!empty($activity['notes'])): ?><dt>Notes</dt><dd><?= nl2br(e($activity['notes'])) ?></dd><?php endif; ?>
    <dt>Recorded</dt><dd><?= e(date('d M Y H:i', strtotime($activity['created_at']))) ?></dd>
  </dl>

  <h5 class="form-section-title mt-4">Follow-ups from this activity</h5>
  <?php if (empty($followups)): ?>
    <div class="vts-empty compact">
      <span class="vts-empty-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M4 17l6-6-6-6M12 19h8"/></svg>
      </span>
      <h5>No follow-ups linked</h5>
      <p>No follow-up task was created from this contact.</p>
    </div>
  <?php else: foreach ($followups as $f): ?>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 border rounded p-3 mb-2">
      <div>
        <div class="fw-semibold small"><?= e($f['title']) ?></div>
        <div class="text-muted small">Due <?= e($f['due_date'] ? date('d M Y', strtotime($f['due_date'])) : '—') ?> · <?= e($f['priority']) ?> · <?= e($f['agent_name'] ?? '—') ?></div>
      </div>
      <span class="badge text-bg-<?= $f['status'] === 'completed' ? 'success' : 'secondary' ?>"><?= e($f['status']) ?></span>
    </div>
  <?php endforeach; endif; ?>
</div>
