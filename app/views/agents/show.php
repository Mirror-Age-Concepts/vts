<?php
/** @var array $agent @var array $assignments @var array $activities @var array $stats @var array $states */
use Vts\Core\Auth;
use Vts\Core\Csrf;

$canManage = Auth::hasRole('super_admin', 'campaign_director', 'data_manager');
$canAssign = Auth::hasRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'election_officer');
$statusBadge = ['active' => 'success', 'pending' => 'warning', 'suspended' => 'danger', 'inactive' => 'secondary'];
$agentId = (int)$agent['id'];
$parts = preg_split('/\s+/', trim((string)$agent['full_name'])) ?: [];
$initials = mb_strtoupper(mb_substr($parts[0] ?? '?', 0, 1) . (count($parts) > 1 ? mb_substr($parts[count($parts) - 1], 0, 1) : ''));
?>
<div class="detail-hero">
  <span class="avatar avatar-md" aria-hidden="true"><?= e($initials) ?></span>
  <div class="detail-identity">
    <h2><?= e($agent['full_name']) ?></h2>
    <div class="detail-meta">
      <code><?= e($agent['agent_code']) ?></code>
      <span class="badge text-bg-<?= $statusBadge[$agent['status']] ?? 'secondary' ?>"><?= e($agent['status']) ?></span>
      <?= (int)$agent['verified'] === 1 ? '<span class="badge text-bg-primary">Verified</span>' : '<span class="badge text-bg-secondary">Unverified</span>' ?>
      <span>Joined <?= e(date('d M Y', strtotime($agent['created_at']))) ?></span>
    </div>
  </div>
  <div class="detail-actions">
    <?php if ($canManage && (int)$agent['verified'] === 0): ?>
    <form method="post" action="<?= e(url('agents/' . $agentId . '/verify')) ?>"><?= Csrf::field() ?>
      <button class="btn btn-success btn-sm">Verify</button></form>
    <?php endif; ?>
    <?php if ($canManage): ?>
    <form method="post" action="<?= e(url('agents/' . $agentId . '/status')) ?>"><?= Csrf::field() ?>
      <input type="hidden" name="status" value="<?= $agent['status'] === 'active' ? 'suspended' : 'active' ?>">
      <button class="btn btn-outline-<?= $agent['status'] === 'active' ? 'danger' : 'success' ?> btn-sm">
        <?= $agent['status'] === 'active' ? 'Suspend' : 'Activate' ?></button></form>
    <a href="<?= e(url('agents/' . $agentId . '/edit')) ?>" class="btn btn-outline-primary btn-sm">Edit</a>
    <?php endif; ?>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-4">
    <div class="vts-card p-4 mb-3">
      <h5 class="form-section-title">Contact</h5>
      <dl class="detail-list">
        <dt>Phone</dt><dd><?= e($agent['phone']) ?></dd>
        <dt>Email</dt><dd><?= e($agent['email'] ?? '—') ?></dd>
        <dt>Login email</dt><dd><?= e($agent['user_email'] ?? '—') ?></dd>
        <dt>Registered</dt><dd><?= e(date('d M Y', strtotime($agent['created_at']))) ?></dd>
      </dl>
    </div>

    <div class="row g-2 mb-3">
      <div class="col-6"><div class="stat-card h-100"><div class="stat-label">Activities</div><div class="stat-value"><?= number_format($stats['activities']) ?></div></div></div>
      <div class="col-6"><div class="stat-card h-100"><div class="stat-label">Contacts handled</div><div class="stat-value"><?= number_format($stats['contacts_handled']) ?></div></div></div>
      <div class="col-6"><div class="stat-card h-100"><div class="stat-label">Open follow-ups</div><div class="stat-value"><?= number_format($stats['open_followups']) ?></div></div></div>
      <div class="col-6"><div class="stat-card h-100"><div class="stat-label">Follow-ups done</div><div class="stat-value"><?= number_format($stats['completed_followups']) ?></div></div></div>
    </div>

    <?php if ($canAssign): ?>
    <div class="vts-card p-4">
      <h5 class="form-section-title">Assign area</h5>
      <form id="assignForm" class="d-grid gap-2">
        <?= Csrf::field() ?>
        <select name="state_id" class="form-select form-select-sm" id="asState" aria-label="State">
          <option value="">State…</option>
          <?php foreach ($states as $st): ?><option value="<?= (int)$st['id'] ?>"><?= e($st['name']) ?></option><?php endforeach; ?>
        </select>
        <select name="lga_id" class="form-select form-select-sm" id="asLga" aria-label="LGA"><option value="">LGA…</option></select>
        <select name="ward_id" class="form-select form-select-sm" id="asWard" aria-label="Ward"><option value="">Ward…</option></select>
        <select name="polling_unit_id" class="form-select form-select-sm" id="asPu" aria-label="Polling unit"><option value="">Polling unit…</option></select>
        <button class="btn btn-primary btn-sm" type="submit">Assign</button>
      </form>
    </div>
    <?php endif; ?>
  </div>

  <div class="col-lg-8">
    <div class="vts-card mb-3">
      <div class="card-header-custom"><span>Assigned areas</span></div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead><tr><th scope="col">State</th><th scope="col">LGA</th><th scope="col">Ward</th><th scope="col">Polling unit</th><th scope="col">Campaign area</th><th scope="col">Assigned</th></tr></thead>
          <tbody>
          <?php if (empty($assignments)): ?>
            <tr><td colspan="6">
              <div class="vts-empty compact">
                <span class="vts-empty-icon" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M21 10c0 6-9 12-9 12s-9-6-9-12a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                </span>
                <h5>No active assignments</h5>
                <p>Assign a state, LGA, ward or polling unit to scope this agent's field work.</p>
              </div>
            </td></tr>
          <?php else: foreach ($assignments as $aa): ?>
            <tr>
              <td><?= e($aa['state_name'] ?? '—') ?></td>
              <td><?= e($aa['lga_name'] ?? '—') ?></td>
              <td><?= e($aa['ward_name'] ?? '—') ?></td>
              <td class="small"><?= e($aa['pu_name'] ?? '—') ?></td>
              <td><?= e($aa['area_name'] ?? '—') ?></td>
              <td class="small text-nowrap"><?= e(date('d M Y', strtotime($aa['assigned_at']))) ?></td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="vts-card">
      <div class="card-header-custom"><span>Recent field activity</span></div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead><tr><th scope="col">Date</th><th scope="col">Supporter</th><th scope="col">Type</th><th scope="col">Outcome</th><th scope="col">Follow-up</th></tr></thead>
          <tbody>
          <?php if (empty($activities)): ?>
            <tr><td colspan="5">
              <div class="vts-empty compact">
                <span class="vts-empty-icon" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M9 15l2 2 4-4"/></svg>
                </span>
                <h5>No activity yet</h5>
                <p>Canvassing records logged by this agent will appear here.</p>
              </div>
            </td></tr>
          <?php else: foreach ($activities as $c): ?>
            <tr>
              <td class="small text-nowrap"><?= e(date('d M Y H:i', strtotime($c['activity_date']))) ?></td>
              <td class="small"><?= e($c['supporter_name'] ?? '—') ?></td>
              <td><span class="badge text-bg-light"><?= e($c['activity_type']) ?></span></td>
              <td><span class="badge text-bg-<?= $c['outcome'] === 'contacted' ? 'success' : 'secondary' ?>"><?= e(str_replace('_', ' ', $c['outcome'])) ?></span></td>
              <td><?= (int)$c['follow_up_required'] === 1 ? '✅' : '—' ?></td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script>
  var asState = document.getElementById('asState');
  if (asState) {
    var asLga = document.getElementById('asLga'), asWard = document.getElementById('asWard'), asPu = document.getElementById('asPu');
    function loadLgas() {
      asLga.innerHTML = '<option value="">LGA…</option>'; asWard.innerHTML = '<option value="">Ward…</option>'; asPu.innerHTML = '<option value="">Polling unit…</option>';
      if (!asState.value) return;
      fetch(<?= json_encode(url('geography/states')) ?> + '/' + asState.value + '/lgas', { credentials:'same-origin', headers:{'X-Requested-With':'XMLHttpRequest'} })
        .then(function (r) { return r.json(); }).then(function (res) {
          res.data.forEach(function (l) { var o = document.createElement('option'); o.value = l.id; o.textContent = l.name; asLga.appendChild(o); });
        });
    }
    function loadWards() {
      asWard.innerHTML = '<option value="">Ward…</option>'; asPu.innerHTML = '<option value="">Polling unit…</option>';
      if (!asLga.value) return;
      fetch(<?= json_encode(url('geography/lgas')) ?> + '/' + asLga.value + '/wards', { credentials:'same-origin', headers:{'X-Requested-With':'XMLHttpRequest'} })
        .then(function (r) { return r.json(); }).then(function (res) {
          res.data.forEach(function (w) { var o = document.createElement('option'); o.value = w.id; o.textContent = w.name; asWard.appendChild(o); });
        });
    }
    function loadPus() {
      asPu.innerHTML = '<option value="">Polling unit…</option>';
      if (!asWard.value) return;
      fetch(<?= json_encode(url('geography/wards')) ?> + '/' + asWard.value + '/polling-units', { credentials:'same-origin', headers:{'X-Requested-With':'XMLHttpRequest'} })
        .then(function (r) { return r.json(); }).then(function (res) {
          res.data.forEach(function (p) { var o = document.createElement('option'); o.value = p.id; o.textContent = p.name; asPu.appendChild(o); });
        });
    }
    asState.addEventListener('change', loadLgas);
    asLga.addEventListener('change', loadWards);
    asWard.addEventListener('change', loadPus);
    document.getElementById('assignForm').addEventListener('submit', function (ev) {
      ev.preventDefault();
      var fd = new FormData(this);
      fetch(<?= json_encode(url('agents/' . $agentId . '/assign')) ?>, { method:'POST', body:new URLSearchParams(fd), credentials:'same-origin', headers:{'X-Requested-With':'XMLHttpRequest'} })
        .then(function (r) { return r.json(); }).then(function (res) {
          if (res.success) { window.vtsToast('success', res.message); setTimeout(function () { window.location.reload(); }, 700); }
          else { window.vtsToast('danger', res.message); }
        });
    });
  }
</script>
