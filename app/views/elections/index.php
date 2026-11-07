<?php
/** @var array|null $campaign @var array $pagination @var array $stats @var array $lgas @var array $states @var array $filters @var array $recentCheckins */
use Vts\Core\Csrf;

$rows = $pagination['rows'];
$secBadge = ['normal' => 'success', 'tense' => 'warning', 'insecure' => 'danger'];
$turnoutBadge = ['low' => 'secondary', 'medium' => 'info', 'high' => 'success'];
$csrf = Csrf::token();
?>
<?php if (!$campaign): ?>
  <div class="vts-card">
    <div class="vts-empty">
      <span class="vts-empty-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="12" cy="10" r="3"/><path d="M12 2a7 7 0 0 0-4 12.7V17h8v-2.3A7 7 0 0 0 12 2z"/><path d="M9 21h6"/></svg>
      </span>
      <h5>No campaign yet</h5>
      <p>Create a campaign to open Election Operations.</p>
    </div>
  </div>
<?php else: ?>
<div class="row g-3 mb-3">
  <div class="col-6 col-lg-3"><div class="stat-card h-100"><div class="stat-label">Situation reports</div><div class="stat-value"><?= number_format($stats['reports']) ?></div></div></div>
  <div class="col-6 col-lg-3"><div class="stat-card h-100"><div class="stat-label">Tense / insecure</div><div class="stat-value text-warning"><?= number_format($stats['tense'] + $stats['insecure']) ?></div></div></div>
  <div class="col-6 col-lg-3"><div class="stat-card h-100"><div class="stat-label">PU check-ins</div><div class="stat-value"><?= number_format($stats['checkins']) ?></div></div></div>
  <div class="col-6 col-lg-3"><div class="stat-card h-100"><div class="stat-label">PUs present</div><div class="stat-value text-success"><?= number_format($stats['pus_present']) ?></div></div></div>
</div>

<div class="row g-3 mb-3">
  <div class="col-lg-6">
    <div class="vts-card h-100">
      <div class="card-header-custom">Record situation report</div>
      <form method="post" action="<?= e(url('elections/situation-report')) ?>" data-confirm="Record this situation report?" class="p-3">
        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
        <div class="row g-2 mb-2">
          <div class="col-6"><label class="form-label small mb-1">Report time</label>
            <input type="datetime-local" name="report_time" class="form-control" required></div>
          <div class="col-6"><label class="form-label small mb-1">Security status</label>
            <select name="security_status" class="form-select">
              <option value="normal">Normal</option><option value="tense">Tense</option><option value="insecure">Insecure</option>
            </select></div>
        </div>
        <div class="row g-2 mb-2">
          <div class="col-6"><label class="form-label small mb-1">Turnout level</label>
            <select name="turnout_level" class="form-select">
              <option value="">Not recorded</option><option value="low">Low</option><option value="medium">Medium</option><option value="high">High</option>
            </select></div>
        </div>
        <div class="row g-2 mb-2">
          <div class="col-6"><select name="state_id" class="form-select form-select-sm geo-cascade" data-endpoint="geography/states/{id}/lgas" data-child="lga_id"><option value="">All states</option><?php foreach ($states as $st): ?><option value="<?= (int)$st['id'] ?>"><?= e($st['name']) ?></option><?php endforeach; ?></select></div>
          <div class="col-6"><select name="lga_id" class="form-select form-select-sm geo-cascade" data-endpoint="geography/lgas/{id}/wards" data-child="ward_id"><option value="">All LGAs</option></select></div>
        </div>
        <div class="row g-2 mb-2">
          <div class="col-6"><select name="ward_id" class="form-select form-select-sm geo-cascade" data-endpoint="geography/wards/{id}/polling-units" data-child="polling_unit_id"><option value="">All wards</option></select></div>
          <div class="col-6"><select name="polling_unit_id" class="form-select form-select-sm"><option value="">All polling units</option></select></div>
        </div>
        <textarea name="issues" class="form-control mb-2" rows="2" placeholder="Issues observed (optional)"></textarea>
        <button class="btn btn-primary btn-sm">Submit report</button>
      </form>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="vts-card h-100">
      <div class="card-header-custom">Polling unit check-in</div>
      <form method="post" action="<?= e(url('elections/checkin')) ?>" data-confirm="Record this check-in?" class="p-3">
        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
        <div class="row g-2 mb-2">
          <div class="col-6"><select name="state_id" class="form-select geo-cascade" data-endpoint="geography/states/{id}/lgas" data-child="lga_id"><option value="">All states</option><?php foreach ($states as $st): ?><option value="<?= (int)$st['id'] ?>"><?= e($st['name']) ?></option><?php endforeach; ?></select></div>
          <div class="col-6"><select name="lga_id" class="form-select geo-cascade" data-endpoint="geography/lgas/{id}/wards" data-child="ward_id"><option value="">All LGAs</option></select></div>
        </div>
        <div class="row g-2 mb-2">
          <div class="col-6"><select name="ward_id" class="form-select geo-cascade" data-endpoint="geography/wards/{id}/polling-units" data-child="polling_unit_id"><option value="">All wards</option></select></div>
          <div class="col-6"><select name="polling_unit_id" class="form-select" required><option value="">Select polling unit</option></select></div>
        </div>
        <div class="row g-2 mb-2">
          <div class="col-6"><label class="form-label small mb-1">Check-in time</label>
            <input type="datetime-local" name="checkin_at" class="form-control"></div>
          <div class="col-6"><label class="form-label small mb-1">Status</label>
            <select name="status" class="form-select">
              <option value="present">Present</option><option value="deployed">Deployed</option><option value="stood_down">Stood down</option>
            </select></div>
        </div>
        <input type="text" name="notes" class="form-control mb-2" placeholder="Notes (optional)">
        <button class="btn btn-primary btn-sm">Record check-in</button>
      </form>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-8">
    <div class="vts-card">
      <div class="card-header-custom d-flex justify-content-between align-items-center">
        <span>Situation reports</span>
        <form method="get" class="d-flex flex-wrap gap-2 no-print">
          <select name="lga" class="form-select form-select-sm" style="width:160px"><option value="">All LGAs</option>
            <?php foreach ($lgas as $l): ?><option value="<?= (int)$l['id'] ?>" <?= (int)$filters['lga'] === (int)$l['id'] ? 'selected' : '' ?>><?= e($l['name']) ?></option><?php endforeach; ?>
          </select>
          <select name="security" class="form-select form-select-sm" style="width:120px"><option value="">All security</option>
            <?php foreach (['normal','tense','insecure'] as $s): ?><option value="<?= e($s) ?>" <?= $filters['security'] === $s ? 'selected' : '' ?>><?= e(ucfirst($s)) ?></option><?php endforeach; ?>
          </select>
          <input type="date" name="from" class="form-control form-control-sm" style="width:140px" value="<?= e($filters['from']) ?>">
          <button class="btn btn-sm btn-outline-primary">Filter</button>
        </form>
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead><tr><th scope="col">Time</th><th scope="col">Location</th><th scope="col">Security</th><th scope="col">Turnout</th><th scope="col">Issues</th><th scope="col">Agent</th></tr></thead>
          <tbody>
          <?php if (empty($rows)): ?>
            <tr><td colspan="6">
              <div class="vts-empty compact">
                <span class="vts-empty-icon" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="12" cy="10" r="3"/><path d="M12 2a7 7 0 0 0-4 12.7V17h8v-2.3A7 7 0 0 0 12 2z"/><path d="M9 21h6"/></svg>
                </span>
                <h5>No situation reports yet</h5>
                <p>Reports submitted from the field will appear here.</p>
              </div>
            </td></tr>
          <?php else: foreach ($rows as $r): ?>
            <tr>
              <td class="text-nowrap small"><?= e(date('d M H:i', strtotime($r['report_time']))) ?></td>
              <td class="small"><?= e($r['state_name'] ?? '—') ?><?php if ($r['lga_name']): ?><div class="text-muted text-75" ><?= e($r['lga_name']) ?><?= $r['ward_name'] ? ' / ' . e($r['ward_name']) : '' ?><?= $r['pu_name'] ? ' / ' . e($r['pu_name']) : '' ?></div><?php endif; ?></td>
              <td><span class="badge text-bg-<?= $secBadge[$r['security_status']] ?? 'secondary' ?>"><?= e($r['security_status']) ?></span></td>
              <td><?= $r['turnout_level'] ? '<span class="badge text-bg-' . ($turnoutBadge[$r['turnout_level']] ?? 'secondary') . '">' . e($r['turnout_level']) . '</span>' : '—' ?></td>
              <td class="small text-muted mw-260" ><?= e($r['issues'] ?? '—') ?></td>
              <td class="small"><?= e($r['agent_name'] ?? '—') ?></td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
      <?php if ($pagination['pages'] > 1): ?>
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-3 border-top">
        <span class="toolbar-count">Page <?= (int)$pagination['page'] ?> of <?= (int)$pagination['pages'] ?></span>
        <nav aria-label="Situation report pages"><ul class="pagination pagination-sm mb-0">
          <?php for ($p = 1; $p <= $pagination['pages']; $p++): ?>
            <li class="page-item <?= $p === $pagination['page'] ? 'active' : '' ?>">
              <a class="page-link" href="?page=<?= $p ?>&lga=<?= (int)$filters['lga'] ?>&security=<?= e($filters['security']) ?>&from=<?= e($filters['from']) ?>"<?= $p === $pagination['page'] ? ' aria-current="page"' : '' ?>><?= $p ?></a>
            </li>
          <?php endfor; ?>
        </ul></nav>
      </div>
      <?php endif; ?>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="vts-card">
      <div class="card-header-custom">Recent check-ins</div>
      <div class="list-group list-group-flush">
        <?php if (empty($recentCheckins)): ?><div class="p-3 text-muted small">No check-ins recorded.</div><?php endif; ?>        <?php foreach ($recentCheckins as $ci): ?>
        <div class="list-group-item d-flex justify-content-between align-items-center">
          <div>
            <div class="fw-semibold small"><?= e($ci['pu_name'] ?? 'PU #' . $ci['polling_unit_id']) ?></div>
            <div class="text-muted text-75" ><?= e($ci['agent_name'] ?? '—') ?> &middot; <?= e(date('d M H:i', strtotime($ci['checkin_at']))) ?></div>
          </div>
          <span class="badge text-bg-<?= $ci['status'] === 'present' ? 'success' : ($ci['status'] === 'deployed' ? 'info' : 'secondary') ?>"><?= e($ci['status']) ?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<script>
window.__csrf = <?= json_encode($csrf) ?>;
var baseUrl = <?= json_encode(rtrim(config('app.url'), '/')) ?>;

// Order of the geographic chain within each form.
var GEO_CHAIN = ['state_id', 'lga_id', 'ward_id', 'polling_unit_id'];

document.querySelectorAll('.geo-cascade').forEach(function (sel) {
  var form = sel.form;
  var endpoint = sel.dataset.endpoint;

  function resetDescendants(parentName) {
    var idx = GEO_CHAIN.indexOf(parentName);
    if (idx < 0) return;
    for (var i = idx + 1; i < GEO_CHAIN.length; i++) {
      var s = form.querySelector('[name="' + GEO_CHAIN[i] + '"]');
      if (!s) continue;
      s.innerHTML = '<option value="">All ' + GEO_CHAIN[i].replace(/_id$/, '') + '</option>';
    }
  }

  function loadChild() {
    var parentId = sel.value;
    var childSel = form.querySelector('[name="' + sel.dataset.child + '"]');
    resetDescendants(sel.name);
    if (!childSel) return;
    if (!parentId) {
      childSel.innerHTML = '<option value="">All ' + sel.dataset.child.replace(/_id$/, '') + '</option>';
      return;
    }
    childSel.innerHTML = '<option value="">Loading…</option>';
    vts.get(baseUrl + '/' + endpoint.replace('{id}', parentId)).then(function (res) {
      if (!res || !res.data || !res.data.length) {
        childSel.innerHTML = '<option value="">None available</option>';
        return;
      }
      var html = '<option value="">All ' + sel.dataset.child.replace(/_id$/, '') + '</option>';
      res.data.forEach(function (item) { html += '<option value="' + item.id + '">' + item.name + '</option>'; });
      childSel.innerHTML = html;
    });
  }

  sel.addEventListener('change', loadChild);
});
</script>
<?php endif; ?>
