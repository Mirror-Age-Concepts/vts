<?php
/** @var array $campaign @var array $pagination @var array|null $activeSession @var array|null $myAgent
 *  @var array $agents @var int $agentFilter @var bool $isManager @var array $types */
use Vts\Core\Csrf;

$typeBadge = ['field_work' => 'secondary', 'canvassing' => 'primary', 'meeting' => 'info', 'rally' => 'warning', 'community' => 'success', 'supervision' => 'dark', 'other' => 'light'];
$initials = function (string $name): string {
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    return mb_strtoupper(mb_substr($parts[0] ?? '?', 0, 1) . (count($parts) > 1 ? mb_substr($parts[count($parts) - 1], 0, 1) : ''));
};
?>
<div class="vts-toolbar">
  <div class="d-flex align-items-center gap-2">
    <span class="page-head-icon" style="width:38px;height:38px;border-radius:.7rem" aria-hidden="true">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:18px;height:18px"><path d="M12 21s-7-5.1-7-11a7 7 0 0 1 14 0c0 5.9-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
    </span>
    <div>
      <div class="fw-semibold"><?= e($campaign['name'] ?? 'No campaign yet') ?></div>
      <div class="toolbar-count">Authorized field operations only · GPS captured during sessions</div>
    </div>
  </div>
  <?php if ($isManager): ?>
    <form class="d-flex align-items-center gap-2 ms-auto" method="get">
      <select name="agent" class="form-select w-auto mw-220" onchange="this.form.submit()" aria-label="Filter by agent">
        <option value="">All agents</option>
        <?php foreach ($agents as $ag): ?>
          <option value="<?= (int)$ag['id'] ?>" <?= $agentFilter === (int)$ag['id'] ? 'selected' : '' ?>><?= e($ag['full_name']) ?> (<?= e($ag['agent_code']) ?>)</option>
        <?php endforeach; ?>
      </select>
    </form>
  <?php endif; ?>
</div>

<?php if (!$campaign): ?>
  <div class="vts-card">
    <div class="vts-empty">
      <span class="vts-empty-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M12 21s-7-5.1-7-11a7 7 0 0 1 14 0c0 5.9-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
      </span>
      <h5>No campaign yet</h5>
      <p>Create a campaign before starting field activities.</p>
    </div>
  </div>
<?php else: ?>

<?php if ($activeSession): ?>
  <div class="alert alert-info d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div class="d-flex align-items-center gap-2">
      <span class="status-dot" aria-hidden="true"></span>
      <div>
        <strong>Active session:</strong> <?= e(str_replace('_', ' ', $activeSession['activity_type'])) ?>
        <span class="text-muted small">· started <?= e(date('d M Y H:i', strtotime($activeSession['started_at']))) ?></span>
      </div>
    </div>
    <div class="d-flex gap-2">
      <button class="btn btn-sm btn-outline-primary" type="button" id="checkinBtn">Capture location</button>
      <button class="btn btn-sm btn-danger" type="button" id="endBtn">End activity</button>
    </div>
  </div>
<?php else: ?>
  <div class="vts-card p-4 mb-3">
    <h5 class="form-section-title">Start a field activity</h5>
    <form id="startForm" class="row g-3 align-items-end">
      <?= Csrf::field() ?>
      <?php if ($isManager): ?>
        <div class="col-md-3">
          <label class="form-label">Agent *</label>
          <select class="form-select" name="agent_id" required>
            <option value="">— Select agent —</option>
            <?php foreach ($agents as $ag): ?><option value="<?= (int)$ag['id'] ?>"><?= e($ag['full_name']) ?> (<?= e($ag['agent_code']) ?>)</option><?php endforeach; ?>
          </select>
        </div>
      <?php endif; ?>
      <div class="col-md-3">
        <label class="form-label">Activity type *</label>
        <select class="form-select" name="activity_type" required>
          <?php foreach ($types as $t): ?><option value="<?= e($t) ?>"><?= e(str_replace('_', ' ', ucfirst($t))) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label">Notes</label>
        <input type="text" class="form-control" name="notes" placeholder="What are you doing?">
      </div>
      <div class="col-md-2">
        <button class="btn btn-primary w-100" type="submit" id="startBtn">Start (GPS)</button>
      </div>
      <input type="hidden" name="latitude" id="startLat">
      <input type="hidden" name="longitude" id="startLng">
      <input type="hidden" name="accuracy_m" id="startAcc">
    </form>
  </div>
<?php endif; ?>

<div class="vts-card">
  <div class="card-header-custom"><span>Activity history</span></div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th scope="col">Agent</th><th scope="col">Type</th><th scope="col">Started</th><th scope="col">Ended</th><th scope="col">Duration</th><th scope="col">GPS points</th><th scope="col">Status</th><th scope="col" class="text-end">Actions</th></tr></thead>
      <tbody>
      <?php if (empty($pagination['rows'])): ?>
        <tr><td colspan="8">
          <div class="vts-empty compact">
            <span class="vts-empty-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
            </span>
            <h5>No field activities recorded</h5>
            <p>Start a session above to begin tracking field time and GPS.</p>
          </div>
        </td></tr>
      <?php else: foreach ($pagination['rows'] as $fa): ?>
        <tr data-href="<?= e(url('field-activities/' . $fa['id'])) ?>">
          <td>
            <div class="person-cell">
              <span class="avatar avatar-sm" aria-hidden="true"><?= e($initials((string)($fa['agent_name'] ?? '?'))) ?></span>
              <span>
                <span class="person-name"><?= e($fa['agent_name'] ?? '—') ?></span>
                <span class="person-sub"><code><?= e($fa['agent_code'] ?? '') ?></code></span>
              </span>
            </div>
          </td>
          <td><span class="badge text-bg-<?= $typeBadge[$fa['activity_type']] ?? 'secondary' ?>"><?= e(str_replace('_', ' ', $fa['activity_type'])) ?></span></td>
          <td class="small text-nowrap"><?= e(date('d M Y H:i', strtotime($fa['started_at']))) ?></td>
          <td class="small text-nowrap"><?= $fa['ended_at'] ? e(date('d M Y H:i', strtotime($fa['ended_at']))) : '—' ?></td>
          <td class="small">
            <?php if ($fa['ended_at']): ?>
              <?php $mins = (int) round((strtotime($fa['ended_at']) - strtotime($fa['started_at'])) / 60); ?>
              <?= $mins >= 60 ? floor($mins / 60) . 'h ' . ($mins % 60) . 'm' : $mins . 'm' ?>
            <?php else: ?>—<?php endif; ?>
          </td>
          <td><?= number_format((int)$fa['gps_points']) ?></td>
          <td><span class="badge text-bg-<?= $fa['status'] === 'started' ? 'success' : 'secondary' ?>"><?= e($fa['status']) ?></span></td>
          <td class="text-end"><a href="<?= e(url('field-activities/' . $fa['id'])) ?>" class="btn btn-sm btn-outline-secondary">View</a></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ($pagination['pages'] > 1): ?>
  <div class="p-3 d-flex flex-wrap justify-content-between align-items-center gap-2 border-top">
    <span class="toolbar-count">Page <?= (int)$pagination['page'] ?> of <?= (int)$pagination['pages'] ?></span>
    <nav aria-label="Field activity pages"><ul class="pagination pagination-sm mb-0">
      <?php for ($i = 1; $i <= $pagination['pages']; $i++): ?>
        <li class="page-item <?= $i === $pagination['page'] ? 'active' : '' ?>"><a class="page-link" href="?page=<?= $i ?>&agent=<?= $agentFilter ?>"<?= $i === $pagination['page'] ? ' aria-current="page"' : '' ?>><?= $i ?></a></li>
      <?php endfor; ?>
    </ul></nav>
  </div>
  <?php endif; ?>
</div>

<script>
  function vtsGetPosition() {
    return new Promise(function (resolve, reject) {
      if (!navigator.geolocation) { reject(new Error('Geolocation is not supported by this browser.')); return; }
      navigator.geolocation.getCurrentPosition(
        function (pos) { resolve({ lat: pos.coords.latitude, lng: pos.coords.longitude, acc: pos.coords.accuracy }); },
        function (err) { reject(new Error('Location permission denied (' + err.message + ').')); },
        { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
      );
    });
  }

  function vtsGeoPost(url, fields, btn) {
    return vtsGetPosition().then(function (gps) {
      var fd = new URLSearchParams();
      Object.keys(fields).forEach(function (k) { fd.append(k, fields[k]); });
      fd.append('latitude', gps.lat);
      fd.append('longitude', gps.lng);
      fd.append('accuracy_m', gps.acc);
      fd.append('_token', <?= json_encode(Csrf::token()) ?>);
      return fetch(url, { method: 'POST', body: fd, credentials:'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (r) { return r.json(); });
    }).then(function (res) {
      if (res.success) { window.vtsToast('success', res.message); setTimeout(function () { window.location.reload(); }, 800); }
      else { window.vtsToast('danger', res.message); if (btn) { btn.disabled = false; } }
    }).catch(function (err) {
      window.vtsToast('danger', err.message || 'Could not get your location.');
      if (btn) { btn.disabled = false; }
    });
  }

  var startForm = document.getElementById('startForm');
  if (startForm) {
    startForm.addEventListener('submit', function (ev) {
      ev.preventDefault();
      var btn = document.getElementById('startBtn');
      btn.disabled = true; btn.textContent = 'Locating…';
      vtsGeoPost(<?= json_encode(url('field-activities/start')) ?>, new URLSearchParams(new FormData(this)), btn);
    });
  }

  var checkinBtn = document.getElementById('checkinBtn');
  if (checkinBtn) {
    checkinBtn.addEventListener('click', function () {
      this.disabled = true;
      vtsGeoPost(<?= json_encode(url('field-activities/' . ($activeSession['id'] ?? 0) . '/checkin')) ?>, {}, this);
    });
  }

  var endBtn = document.getElementById('endBtn');
  if (endBtn) {
    endBtn.addEventListener('click', function () {
      if (!confirm('End this field activity?')) { return; }
      this.disabled = true;
      var fd = new URLSearchParams();
      fd.append('_token', <?= json_encode(Csrf::token()) ?>);
      fetch(<?= json_encode(url('field-activities/' . ($activeSession['id'] ?? 0) . '/end')) ?>, { method:'POST', body: fd, credentials:'same-origin', headers:{'X-Requested-With':'XMLHttpRequest'} })
        .then(function (r) { return r.json(); }).then(function (res) {
          if (res.success) { window.vtsToast('success', res.message); setTimeout(function () { window.location.reload(); }, 800); }
          else { window.vtsToast('danger', res.message); this.disabled = false; }
        });
    });
  }
</script>
<?php endif; ?>
