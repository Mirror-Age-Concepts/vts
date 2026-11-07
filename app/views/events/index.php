<?php
/** @var array|null $campaign @var array $events @var array $coordinators @var array $types @var array $statuses */
use Vts\Core\Auth;
use Vts\Core\Csrf;

$canCreate = Auth::hasRole('super_admin', 'campaign_director', 'event_manager');
$canManage = Auth::hasRole('super_admin', 'campaign_director', 'event_manager', 'ward_coordinator', 'lga_coordinator');
$statusBadge = ['scheduled' => 'secondary', 'in_progress' => 'success', 'completed' => 'info', 'cancelled' => 'danger'];
?>
<?php if (!$campaign): ?>
  <div class="vts-card">
    <div class="vts-empty">
      <span class="vts-empty-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
      </span>
      <h5>No campaign yet</h5>
      <p>Create a campaign to schedule and manage events.</p>
    </div>
  </div>
<?php else: ?>
<div class="vts-toolbar">
  <div class="d-flex align-items-center gap-2">
    <span class="page-head-icon" style="width:38px;height:38px;border-radius:.7rem" aria-hidden="true">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:18px;height:18px"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
    </span>
    <div>
      <div class="fw-semibold"><?= count($events) ?> event<?= count($events) === 1 ? '' : 's' ?></div>
      <div class="toolbar-count">Rallies, meetings and community engagements</div>
    </div>
  </div>
  <?php if ($canCreate): ?>
  <div class="ms-auto">
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#eventModal">+ New event</button>
  </div>
  <?php endif; ?>
</div>

<div class="vts-card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th scope="col">Event</th><th scope="col">Type</th><th scope="col">Starts</th><th scope="col">Venue</th><th scope="col">Coordinator</th><th scope="col">Attendance</th><th scope="col">Status</th><th scope="col" class="text-end">Actions</th></tr></thead>
      <tbody>
      <?php if (empty($events)): ?>
        <tr><td colspan="8">
          <div class="vts-empty">
            <span class="vts-empty-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
            </span>
            <h5>No events scheduled</h5>
            <p>Plan a rally, meeting or community engagement to start tracking attendance.</p>
            <?php if ($canCreate): ?><button class="btn btn-primary btn-sm mt-2" data-bs-toggle="modal" data-bs-target="#eventModal">+ New event</button><?php endif; ?>
          </div>
        </td></tr>
      <?php else: foreach ($events as $ev): ?>
        <tr data-href="<?= e(url('events/' . $ev['id'])) ?>">
          <td class="fw-semibold"><a href="<?= e(url('events/' . $ev['id'])) ?>" class="text-decoration-none"><?= e($ev['name']) ?></a></td>
          <td><span class="badge text-bg-light"><?= e(str_replace('_', ' ', $ev['event_type'])) ?></span></td>
          <td class="small text-nowrap"><?= e(date('d M Y H:i', strtotime($ev['starts_at']))) ?></td>
          <td class="small"><?= e($ev['venue'] ?? '—') ?></td>
          <td class="small"><?= e(trim(($ev['coordinator_first'] ?? '') . ' ' . ($ev['coordinator_last'] ?? ''))) ?: '—' ?></td>
          <td class="small"><?= number_format((int)$ev['attended_count']) ?> / <?= number_format((int)$ev['invited_count']) ?><?= $ev['expected_attendance'] ? ' <span class="text-muted">(expected ' . number_format((int)$ev['expected_attendance']) . ')</span>' : '' ?></td>
          <td><span class="badge text-bg-<?= $statusBadge[$ev['status']] ?? 'secondary' ?>"><?= e(str_replace('_', ' ', $ev['status'])) ?></span></td>
          <td class="text-end">
            <?php if ($canManage): ?>
            <form method="post" action="<?= e(url('events/' . $ev['id'] . '/status')) ?>" class="d-inline">
              <?= Csrf::field() ?>
              <select name="status" class="form-select form-select-sm d-inline-block w-auto" onchange="this.form.submit()" aria-label="Update event status">
                <?php foreach ($statuses as $st): ?><option value="<?= e($st) ?>" <?= $ev['status'] === $st ? 'selected' : '' ?>><?= e(ucfirst(str_replace('_', ' ', $st))) ?></option><?php endforeach; ?>
              </select>
            </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal fade" id="eventModal" tabindex="-1" aria-labelledby="eventModalTitle" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form id="eventForm" method="post" action="<?= e(url('events/save')) ?>">
        <?= Csrf::field() ?>
        <div class="modal-header"><h5 class="modal-title" id="eventModalTitle">New event</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body">
          <div class="mb-3"><label class="form-label">Event name *</label><input type="text" class="form-control" name="name" required></div>
          <div class="row g-3">
            <div class="col-md-6"><label class="form-label">Type *</label>
              <select class="form-select" name="event_type" required><?php foreach ($types as $t): ?><option value="<?= e($t) ?>"><?= e(str_replace('_', ' ', ucfirst($t))) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-6"><label class="form-label">Venue</label><input type="text" class="form-control" name="venue"></div>
            <div class="col-md-6"><label class="form-label">Starts *</label><input type="datetime-local" class="form-control" name="starts_at" required></div>
            <div class="col-md-6"><label class="form-label">Ends</label><input type="datetime-local" class="form-control" name="ends_at"></div>
            <div class="col-md-6"><label class="form-label">Coordinator</label>
              <select class="form-select" name="coordinator_id"><option value="">—</option><?php foreach ($coordinators as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['first_name'] . ' ' . $c['last_name']) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-6"><label class="form-label">Expected attendance</label><input type="number" class="form-control" name="expected_attendance" min="0"></div>
          </div>
        </div>
        <div class="modal-footer"><button class="btn btn-outline-secondary" data-bs-dismiss="modal" type="button">Cancel</button><button class="btn btn-primary" type="submit">Save event</button></div>
      </form>
    </div>
  </div>
</div>

<script>
  document.getElementById('eventForm').addEventListener('submit', function (ev) {
    ev.preventDefault();
    var btn = ev.target.querySelector('button[type=submit]');
    btn.disabled = true;
    fetch(this.action, { method:'POST', body:new URLSearchParams(new FormData(this)), credentials:'same-origin', headers:{'X-Requested-With':'XMLHttpRequest'} })
      .then(function (r) { return r.json(); }).then(function (res) {
        if (res.success) { window.vtsToast('success', res.message); setTimeout(function () { window.location.reload(); }, 700); }
        else { window.vtsToast('danger', res.message); btn.disabled = false; }
      });
  });
</script>
<?php endif; ?>
