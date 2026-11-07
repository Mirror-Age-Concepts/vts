<?php
/** @var array|null $campaign @var array $event @var array $attendance
 *  @var array $assignedSupporters @var array $agents @var array $statuses */
use Vts\Core\Auth;
use Vts\Core\Csrf;

$canManage = Auth::hasRole('super_admin', 'campaign_director', 'event_manager', 'ward_coordinator', 'lga_coordinator');
$statusBadge = ['scheduled' => 'secondary', 'in_progress' => 'success', 'completed' => 'info', 'cancelled' => 'danger'];
$typeLabels = ['rally' => 'Rally', 'meeting' => 'Meeting', 'door_knock' => 'Door knock', 'community_meeting' => 'Community meeting', 'canvass' => 'Canvass', 'town_hall' => 'Town hall', 'other' => 'Other'];
$attendedCount = count(array_filter($attendance, fn($a) => (int)$a['attended'] === 1));
$coordinator = trim(($event['coordinator_first'] ?? '') . ' ' . ($event['coordinator_last'] ?? ''));
?>
<div class="detail-hero">
  <span class="page-head-icon" aria-hidden="true">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
  </span>
  <div class="detail-identity">
    <h2><?= e($event['name']) ?></h2>
    <div class="detail-meta">
      <span class="badge text-bg-<?= $statusBadge[$event['status']] ?? 'secondary' ?>"><?= e(str_replace('_', ' ', $event['status'])) ?></span>
      <span class="badge text-bg-light"><?= e($typeLabels[$event['event_type']] ?? $event['event_type']) ?></span>
      <span><?= e(date('D, d M Y g:i A', strtotime($event['starts_at']))) ?></span>
      <?php if ($event['venue']): ?><span>· <?= e($event['venue']) ?></span><?php endif; ?>
    </div>
  </div>
  <div class="detail-actions">
    <a href="<?= e(url('events')) ?>" class="btn btn-outline-secondary btn-sm">&larr; All events</a>
  </div>
</div>

<div class="row g-3 mb-3">
  <div class="col-lg-8">
    <div class="row g-3 mb-3">
      <div class="col-4">
        <div class="stat-card h-100">
          <div class="stat-icon bg-primary-subtle text-primary"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg></div>
          <div class="stat-label mt-2">Expected</div>
          <div class="stat-value"><?= number_format((int)$event['expected_attendance']) ?></div>
        </div>
      </div>
      <div class="col-4">
        <div class="stat-card h-100">
          <div class="stat-icon bg-success-subtle text-success"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg></div>
          <div class="stat-label mt-2">Attended</div>
          <div class="stat-value"><?= number_format($attendedCount) ?></div>
        </div>
      </div>
      <div class="col-4">
        <div class="stat-card h-100">
          <div class="stat-icon bg-info-subtle text-info"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/></svg></div>
          <div class="stat-label mt-2">Recorded</div>
          <div class="stat-value"><?= number_format(count($attendance)) ?></div>
        </div>
      </div>
    </div>

    <div class="vts-card p-4">
      <h5 class="form-section-title">Event report</h5>
      <?php if ($coordinator !== '' || $event['ends_at']): ?>
        <p class="small text-muted mb-3">
          <?php if ($event['ends_at']): ?>Ends <strong><?= e(date('D, d M Y g:i A', strtotime($event['ends_at']))) ?></strong><?php endif; ?>
          <?php if ($coordinator !== ''): ?><?= $event['ends_at'] ? ' · ' : '' ?>Coordinator <strong><?= e($coordinator) ?></strong><?php endif; ?>
        </p>
      <?php endif; ?>
      <?php if ($canManage): ?>
      <form id="reportForm" method="post" action="<?= e(url('events/' . $event['id'] . '/report')) ?>" data-json>
        <?= Csrf::field() ?>
        <textarea class="form-control mb-2" name="report" rows="5" placeholder="Attendance summary, outcomes, follow-ups raised…"><?= e($event['report'] ?? '') ?></textarea>
        <button class="btn btn-primary btn-sm" type="submit">Save report</button>
      </form>
      <?php else: ?>
        <p class="text-muted mb-0"><?= e($event['report'] ?? 'No report submitted yet.') ?></p>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="vts-card h-100">
      <div class="card-header-custom"><span>Record attendance</span></div>
      <div class="p-3">
        <?php if ($canManage): ?>
        <form id="attendanceForm">
          <label class="form-label small">Supporter</label>
          <select class="form-select form-select-sm mb-2" name="supporter_id" id="attSup">
            <option value="">— Select supporter —</option>
            <?php foreach ($assignedSupporters as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['full_name']) ?> (<?= e($s['supporter_no']) ?>)</option><?php endforeach; ?>
          </select>
          <label class="form-label small">or agent</label>
          <select class="form-select form-select-sm mb-2" name="agent_id" id="attAgent">
            <option value="">— Select agent —</option>
            <?php foreach ($agents as $a): ?><option value="<?= (int)$a['id'] ?>"><?= e($a['full_name']) ?> (<?= e($a['agent_code']) ?>)</option><?php endforeach; ?>
          </select>
          <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="attended" value="1" id="attYes" checked>
            <label class="form-check-label" for="attYes">Attended</label>
          </div>
          <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="attended" value="0" id="attNo">
            <label class="form-check-label" for="attNo">Invited / no-show</label>
          </div>
          <button class="btn btn-primary w-100 mt-3" type="submit">Save attendance</button>
        </form>
        <?php else: ?>
          <div class="vts-empty compact">
            <h5>Read-only</h5>
            <p>You do not have permission to record attendance.</p>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<div class="vts-card">
  <div class="card-header-custom"><span>Attendance roster (<?= number_format(count($attendance)) ?>)</span></div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th scope="col">Name</th><th scope="col">Type</th><th scope="col">Identifier</th><th scope="col">Status</th><th scope="col">Recorded</th></tr></thead>
      <tbody>
      <?php if (empty($attendance)): ?>
        <tr><td colspan="5">
          <div class="vts-empty compact">
            <span class="vts-empty-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
            </span>
            <h5>No attendance recorded</h5>
            <p>Record supporters or agents as they arrive.</p>
          </div>
        </td></tr>
      <?php else: foreach ($attendance as $a): ?>
        <tr>
          <td class="fw-semibold"><?= e($a['supporter_name'] ?? $a['agent_name'] ?? '—') ?></td>
          <td><span class="badge text-bg-light"><?= $a['supporter_id'] ? 'Supporter' : 'Agent' ?></span></td>
          <td class="small"><?= e($a['supporter_no'] ?? $a['agent_code'] ?? $a['phone'] ?? '—') ?></td>
          <td><span class="badge text-bg-<?= (int)$a['attended'] ? 'success' : 'secondary' ?>"><?= (int)$a['attended'] ? 'Attended' : 'No-show' ?></span></td>
          <td class="small text-muted"><?= e(date('d M Y H:i', strtotime($a['created_at']))) ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
  var attForm = document.getElementById('attendanceForm');
  if (attForm) {
    attForm.addEventListener('submit', function (ev) {
      ev.preventDefault();
      var sup = document.getElementById('attSup').value;
      var agt = document.getElementById('attAgent').value;
      if (!sup && !agt) { window.vtsToast('danger', 'Select a supporter or agent.'); return; }
      window.vts.post('<?= e(url('events/' . $event['id'] . '/attendance')) ?>', new FormData(attForm))
        .then(function (res) {
          if (res.success) { window.vtsToast('success', res.message); setTimeout(function () { window.location.reload(); }, 700); }
          else { window.vtsToast('danger', res.message); }
        });
    });
  }
</script>
