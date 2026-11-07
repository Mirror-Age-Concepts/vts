<?php
/** @var array|null $campaign @var array $rows @var array $escalationUsers @var string $status @var string $severity @var array $categories @var array $severities @var array $statuses */
use Vts\Core\Auth;
use Vts\Core\Csrf;

$canReport = Auth::hasRole('super_admin', 'campaign_director', 'election_officer', 'lga_coordinator', 'ward_coordinator');
$canManage = Auth::hasRole('super_admin', 'campaign_director', 'election_officer', 'lga_coordinator');
$severityBadge = ['critical' => 'danger', 'high' => 'warning', 'medium' => 'primary', 'low' => 'secondary'];
$statusBadge = ['open' => 'danger', 'investigating' => 'warning', 'escalated' => 'primary', 'resolved' => 'success', 'closed' => 'secondary'];
?>
<?php if (!$campaign): ?>
  <div class="vts-card">
    <div class="vts-empty">
      <span class="vts-empty-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M12 9v4M12 17h.01M10.3 3.9L1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/></svg>
      </span>
      <h5>No campaign yet</h5>
      <p>Create a campaign to report and track incidents.</p>
    </div>
  </div>
<?php else: ?>
<div class="vts-toolbar">
  <form class="d-flex flex-wrap align-items-center gap-2" method="get" role="search" aria-label="Filter incidents">
    <select name="status" class="form-select w-auto mw-160" aria-label="Filter by status">
      <option value="">All statuses</option>
      <?php foreach ($statuses as $st): ?><option value="<?= e($st) ?>" <?= $status === $st ? 'selected' : '' ?>><?= e(ucfirst($st)) ?></option><?php endforeach; ?>
    </select>
    <select name="severity" class="form-select w-auto mw-130" aria-label="Filter by severity">
      <option value="">All severities</option>
      <?php foreach ($severities as $sv): ?><option value="<?= e($sv) ?>" <?= $severity === $sv ? 'selected' : '' ?>><?= e(ucfirst($sv)) ?></option><?php endforeach; ?>
    </select>
    <button class="btn btn-outline-primary">Apply</button>
    <?php if ($status !== '' || $severity !== ''): ?><a href="<?= e(url('incidents')) ?>" class="btn btn-link btn-sm text-decoration-none">Reset</a><?php endif; ?>
  </form>
  <div class="d-flex flex-wrap align-items-center gap-2 ms-auto">
    <span class="toolbar-count"><?= count($rows) ?> incident<?= count($rows) === 1 ? '' : 's' ?></span>
    <?php if ($canReport): ?>
      <span class="toolbar-sep d-none d-md-inline-block" aria-hidden="true"></span>
      <button class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#incidentModal">+ Report incident</button>
    <?php endif; ?>
  </div>
</div>

<div class="vts-card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th scope="col">Incident</th><th scope="col">Category</th><th scope="col">Severity</th><th scope="col">Location</th><th scope="col">Reported by</th><th scope="col">When</th><th scope="col">Status</th><th scope="col" class="text-end">Actions</th></tr></thead>
      <tbody>
      <?php if (empty($rows)): ?>
        <tr><td colspan="8">
          <div class="vts-empty">
            <span class="vts-empty-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M12 9v4M12 17h.01M10.3 3.9L1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/></svg>
            </span>
            <h5>No incidents recorded</h5>
            <p>Report an election incident to trigger escalation and evidence capture.</p>
            <?php if ($canReport): ?><button class="btn btn-danger btn-sm mt-2" data-bs-toggle="modal" data-bs-target="#incidentModal">+ Report incident</button><?php endif; ?>
          </div>
        </td></tr>
      <?php else: foreach ($rows as $i): ?>
        <tr>
          <td class="fw-semibold"><a href="<?= e(url('incidents/' . $i['id'])) ?>" class="text-decoration-none"><?= e($i['title']) ?></a><?php if ($i['description']): ?><div class="small text-muted"><?= e(mb_substr($i['description'], 0, 70)) ?></div><?php endif; ?></td>
          <td><span class="badge text-bg-light"><?= e(str_replace('_', ' ', $i['category'])) ?></span></td>
          <td><span class="badge text-bg-<?= $severityBadge[$i['severity']] ?? 'secondary' ?>"><?= e($i['severity']) ?></span></td>
          <td class="small"><?= e($i['location'] ?? '—') ?></td>
          <td class="small"><?= e($i['agent_name'] ?? trim(($i['reporter_first'] ?? '') . ' ' . ($i['reporter_last'] ?? '')) ?: '—') ?></td>
          <td class="small text-nowrap"><?= e(date('d M Y H:i', strtotime($i['created_at']))) ?></td>
          <td><span class="badge text-bg-<?= $statusBadge[$i['status']] ?? 'secondary' ?>"><?= e($i['status']) ?></span></td>
          <td class="text-end">
            <?php if ($canManage): ?>
            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#incResolve<?= (int)$i['id'] ?>">Update</button>
            <?php endif; ?>
          </td>
        </tr>
        <?php if ($canManage): ?>
        <tr class="collapse" id="incResolve<?= (int)$i['id'] ?>"><td colspan="8" class="card-surface-2">
          <form method="post" action="<?= e(url('incidents/' . $i['id'] . '/status')) ?>" class="d-flex flex-wrap gap-2">
            <?= Csrf::field() ?>
            <select name="status" class="form-select form-select-sm w-auto" aria-label="Incident status">
              <?php foreach ($statuses as $st): ?><option value="<?= e($st) ?>" <?= $i['status'] === $st ? 'selected' : '' ?>><?= e(ucfirst($st)) ?></option><?php endforeach; ?>
            </select>
            <input type="text" class="form-control form-control-sm" name="resolution" placeholder="Resolution note…" value="<?= e($i['resolution'] ?? '') ?>" style="flex:1;min-width:200px">
            <button class="btn btn-sm btn-primary">Save</button>
          </form>
        </td></tr>
        <?php endif; ?>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal fade" id="incidentModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form id="incidentForm" method="post" action="<?= e(url('incidents/save')) ?>">
        <?= Csrf::field() ?>
        <div class="modal-header"><h5 class="modal-title">Report Incident</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <div class="mb-3"><label class="form-label">Title *</label><input type="text" class="form-control" name="title" required></div>
          <div class="row g-3">
            <div class="col-md-6"><label class="form-label">Category *</label>
              <select class="form-select" name="category" required><?php foreach ($categories as $c): ?><option value="<?= e($c) ?>"><?= e(ucfirst(str_replace('_', ' ', $c))) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-6"><label class="form-label">Severity *</label>
              <select class="form-select" name="severity" required><?php foreach ($severities as $sv): ?><option value="<?= e($sv) ?>"><?= e(ucfirst($sv)) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-6"><label class="form-label">Location</label><input type="text" class="form-control" name="location"></div>
            <div class="col-md-6"><label class="form-label">Reporting agent ID (optional)</label><input type="number" class="form-control" name="reported_by_agent_id" min="0"></div>
            <div class="col-md-6"><label class="form-label">Latitude <span class="small text-muted fw-normal">(auto-detected)</span></label><input type="text" class="form-control" name="latitude" readonly></div>
            <div class="col-md-6"><label class="form-label">Longitude <span class="small text-muted fw-normal">(auto-detected)</span></label><input type="text" class="form-control" name="longitude" readonly></div>
            <div class="col-12"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="3"></textarea></div>
          </div>
        </div>
        <div class="modal-footer"><button class="btn btn-outline-secondary" data-bs-dismiss="modal" type="button">Cancel</button><button class="btn btn-danger" type="submit">Report</button></div>
      </form>
    </div>
  </div>
</div>

<script>
  function vtsDetectGeo() {
    var lat = document.querySelector('input[name=latitude]');
    var lng = document.querySelector('input[name=longitude]');
    if (!lat || !lng || !navigator.geolocation) { return; }
    if (lat.value && lng.value) { return; }
    navigator.geolocation.getCurrentPosition(function (pos) {
      lat.value = pos.coords.latitude.toFixed(7);
      lng.value = pos.coords.longitude.toFixed(7);
    }, function () { /* leave blank; user can report without coords */ });
  }

  var incidentModal = document.getElementById('incidentModal');
  if (incidentModal) {
    incidentModal.addEventListener('shown.bs.modal', vtsDetectGeo);
  }

  document.getElementById('incidentForm').addEventListener('submit', function (ev) {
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
