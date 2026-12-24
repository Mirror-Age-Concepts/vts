<?php
/** @var array $years */
/** @var int $selectedYear */
/** @var array $summary */
/** @var array $versions */
/** @var array $sources */
/** @var array $mappings */
/** @var array $filters */
use Vts\Core\Auth;
use Vts\Core\Csrf;

$canEdit = Auth::hasRole('super_admin', 'campaign_director', 'data_manager');
$csrf = Csrf::token();
$version = $summary['version'] ?? null;
$rec = $summary['reconciliation'] ?? null;
$counts = $summary['counts'] ?? [];
$mappingCounts = $summary['mapping_counts'] ?? [];
$approval = $summary['approval_summary'] ?? [];
?>
<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
  <div class="small text-muted">
    Official election-year geographical register only. Preserves INEC codes/names and maps to current VTS geography. <strong>Not a registered-voter dataset.</strong>
  </div>
  <div class="d-flex gap-2 align-items-center">
    <form method="get" action="<?= e(url('geography/inec-geography')) ?>" class="d-flex gap-2 align-items-center">
      <label class="small text-muted mb-0">Year</label>
      <input class="form-control form-control-sm" style="width:110px" name="election_year" type="number" value="<?= e((string)$selectedYear) ?>">
      <button class="btn btn-sm btn-outline-secondary" type="submit">Load</button>
    </form>
    <a class="btn btn-sm btn-outline-primary" href="<?= e(url('geography/inec-stats')) ?>">INEC Voter Stats</a>
  </div>
</div>

<?php if (!$summary['available']): ?>
  <div class="alert alert-warning">No official historical geography register has been imported for this selection. <?= e($summary['message'] ?? '') ?></div>
<?php else: ?>
  <div class="row g-3 mb-3">
    <div class="col-md-3"><div class="vts-card p-3 h-100"><div class="small text-muted">Version</div><div class="fw-semibold">#<?= (int)$version['id'] ?> / <?= e((string)$version['election_year']) ?></div><div class="small"><?= e((string)$version['version_label']) ?></div><div class="mt-1"><span class="badge text-bg-<?= ($version['status'] ?? '') === 'verified' ? 'success' : (($version['status'] ?? '') === 'rolled_back' ? 'secondary' : 'warning') ?>"><?= e((string)($version['status'] ?? 'pending')) ?></span></div></div></div>
    <div class="col-md-3"><div class="vts-card p-3 h-100"><div class="small text-muted">Official register units</div><div class="fw-semibold"><?= number_format((int)($counts['polling_unit'] ?? 0)) ?> PUs</div><div class="small text-muted"><?= number_format((int)($counts['ward'] ?? 0)) ?> wards / <?= number_format((int)($counts['lga'] ?? 0)) ?> LGAs / <?= number_format((int)($counts['state'] ?? 0)) ?> states</div></div></div>
    <div class="col-md-3"><div class="vts-card p-3 h-100"><div class="small text-muted">Mappings needing approval</div><div class="fw-semibold"><?= number_format((int)($summary['requires_approval_total'] ?? 0)) ?></div><div class="small text-muted">Pending: <?= number_format((int)($approval['pending'] ?? 0)) ?>, Approved: <?= number_format((int)($approval['approved'] ?? 0)) ?></div></div></div>
    <div class="col-md-3"><div class="vts-card p-3 h-100"><div class="small text-muted">Reconciliation</div><div class="fw-semibold"><?= e((string)($rec['status'] ?? 'not_available')) ?></div><div class="small text-muted">Published-state comparison uses Table 3.2 PU coverage indicators only (not voter counts).</div></div></div>
  </div>

  <div class="vts-card mb-3">
    <div class="card-header-custom"><span>Reconciliation / evidence</span></div>
    <div class="p-3 small">
      <div class="row g-2">
        <div class="col-lg-6">
          <div><strong>Source:</strong> <?= e((string)($version['source_name'] ?? '')) ?></div>
          <div><strong>Source URL:</strong> <?= e((string)($version['source_url'] ?? '')) ?></div>
          <div><strong>Source ref:</strong> <?= e((string)($version['source_ref'] ?? '')) ?></div>
          <div><strong>Archive SHA-256:</strong> <code><?= e((string)($version['source_sha256'] ?? '')) ?></code></div>
        </div>
        <div class="col-lg-6">
          <div><strong>Live VTS:</strong> <?= number_format((int)($summary['vts_live_counts']['states'] ?? 0)) ?> states / <?= number_format((int)($summary['vts_live_counts']['lgas'] ?? 0)) ?> LGAs / <?= number_format((int)($summary['vts_live_counts']['wards'] ?? 0)) ?> wards / <?= number_format((int)($summary['vts_live_counts']['polling_units'] ?? 0)) ?> PUs</div>
          <div><strong>Register PUs mapped exact:</strong> <?= number_format((int)($rec['live_vts']['register_polling_units_mapped_exact'] ?? 0)) ?></div>
          <div><strong>Register PUs unresolved:</strong> <?= number_format((int)($rec['live_vts']['register_polling_units_unresolved'] ?? 0)) ?></div>
          <div><strong>VTS-only PU codes (not in official register):</strong> <?= number_format((int)($rec['live_vts']['vts_only_polling_unit_codes'] ?? 0)) ?></div>
          <div><strong>VTS-only LGAs:</strong> <?= number_format(count($rec['live_vts']['vts_only_lgas'] ?? [])) ?></div>
        </div>
      </div>
      <?php if (!empty($rec['published_state_counts']['mismatches'])): ?>
        <div class="alert alert-danger mt-2 mb-0">Published state PU-count mismatches detected (<?= count($rec['published_state_counts']['mismatches']) ?>). Do not apply live PU changes.</div>
      <?php elseif (($rec['published_state_counts']['status'] ?? '') === 'reconciled'): ?>
        <div class="alert alert-success mt-2 mb-0">All compared state published polling-unit counts match the official register totals.</div>
      <?php endif; ?>
      <?php if (!empty($rec['live_vts']['vts_only_lgas'])): ?>
        <div class="mt-2"><strong>VTS-only LGAs (not mapped by official register):</strong>
          <?php foreach ($rec['live_vts']['vts_only_lgas'] as $l): ?>
            <span class="badge text-bg-light border"><?= e((string)$l['state_name']) ?> / <?= e((string)$l['name']) ?> (id <?= (int)$l['id'] ?>, wards <?= (int)$l['ward_count'] ?>)</span>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="vts-card mb-3">
    <div class="card-header-custom"><span>Mapping counts</span></div>
    <div class="table-responsive">
      <table class="table table-sm mb-0">
        <thead><tr><th>Level</th><th>Exact</th><th>Renamed</th><th>Merged</th><th>Split</th><th>Relocated</th><th>Reassigned</th><th>Unresolved</th></tr></thead>
        <tbody>
          <?php foreach (['state','lga','ward','polling_unit'] as $lvl): $row = $mappingCounts[$lvl] ?? []; ?>
            <tr>
              <td class="fw-semibold"><?= e($lvl) ?></td>
              <?php foreach (['exact','renamed','merged','split','relocated','reassigned','unresolved'] as $t): ?>
                <td><?= number_format((int)($row[$t] ?? 0)) ?></td>
              <?php endforeach; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<div class="row g-3 mb-3">
  <div class="col-lg-6">
    <div class="vts-card h-100">
      <div class="card-header-custom"><span>Import official geography register (CSV)</span></div>
      <div class="p-3">
        <?php if (!$canEdit): ?>
          <div class="text-muted small">Read-only role.</div>
        <?php else: ?>
          <form id="geoPreviewForm" enctype="multipart/form-data">
            <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
            <div class="row g-2">
              <div class="col-md-4"><label class="form-label small">Election year</label><input class="form-control form-control-sm" name="election_year" type="number" value="2023" required></div>
              <div class="col-md-8"><label class="form-label small">Source (registered INEC source)</label>
                <select class="form-select form-select-sm" name="source_id">
                  <option value="">-- select source --</option>
                  <?php foreach ($sources as $s): ?>
                    <option value="<?= (int)$s['id'] ?>"><?= e((string)$s['source_name']) ?> (<?= e((string)$s['election_year']) ?>, <?= e((string)$s['verification_status']) ?>)</option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-6"><label class="form-label small">Version label</label><input class="form-control form-control-sm" name="version_label" value="2023-official-register"></div>
              <div class="col-md-6"><label class="form-label small">Election reference</label><input class="form-control form-control-sm" name="election_reference" value="2023 Nigerian General Election"></div>
              <div class="col-12"><label class="form-label small">Official register CSV</label><input class="form-control form-control-sm" type="file" name="file" accept=".csv,text/csv" required></div>
              <div class="col-12"><label class="form-label small">Notes</label><textarea class="form-control form-control-sm" name="notes" rows="2" placeholder="Evidence / provenance note"></textarea></div>
            </div>
            <div class="d-flex gap-2 mt-3">
              <button class="btn btn-sm btn-primary" type="submit">Preview</button>
              <button class="btn btn-sm btn-success" type="button" id="geoCommitBtn" disabled>Commit reviewed preview</button>
            </div>
          </form>
          <pre id="geoPreviewOut" class="small bg-light border rounded p-2 mt-3" style="max-height:260px;overflow:auto">No preview yet.</pre>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="vts-card h-100">
      <div class="card-header-custom"><span>Imported versions</span></div>
      <div class="table-responsive">
        <table class="table table-sm mb-0 align-middle">
          <thead><tr><th>ID</th><th>Year</th><th>Label</th><th>Status</th><th>Units</th><th>Actions</th></tr></thead>
          <tbody>
          <?php foreach ($versions as $v): $vc = $v['unit_counts'] ?? []; ?>
            <tr>
              <td><?= (int)$v['id'] ?></td>
              <td><?= (int)$v['election_year'] ?></td>
              <td><?= e((string)$v['version_label']) ?><div class="small text-muted"><?= e((string)($v['source_name'] ?? '')) ?></div></td>
              <td><span class="badge text-bg-<?= ($v['status'] ?? '') === 'verified' ? 'success' : (($v['status'] ?? '') === 'rolled_back' ? 'secondary' : 'warning') ?>"><?= e((string)$v['status']) ?></span></td>
              <td class="small"><?= number_format((int)($vc['polling_unit'] ?? 0)) ?> PUs<br><?= number_format((int)($vc['ward'] ?? 0)) ?> wards</td>
              <td class="small">
                <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('geography/inec-geography?version_id='.(int)$v['id'].'&election_year='.(int)$v['election_year'])) ?>">Open</a>
                <?php if ($canEdit && ($v['status'] ?? '') !== 'rolled_back'): ?>
                  <form method="post" action="<?= e(url('geography/inec-geography/versions/'.(int)$v['id'].'/verify')) ?>" class="d-inline">
                    <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                    <button class="btn btn-sm btn-outline-success" type="submit">Verify</button>
                  </form>
                  <form method="post" action="<?= e(url('geography/inec-geography/versions/'.(int)$v['id'].'/rollback')) ?>" class="d-inline" onsubmit="return confirm('Rollback this geography version? This removes imported historical units/mappings for the version.');">
                    <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                    <button class="btn btn-sm btn-outline-danger" type="submit">Rollback</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$versions): ?><tr><td colspan="6" class="text-muted small">No versions imported.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php if ($summary['available'] && $canEdit && ($summary['version_id'] ?? null)): ?>
<div class="vts-card mb-3">
  <div class="card-header-custom"><span>Mapping review / approval</span></div>
  <div class="p-3">
    <form method="post" action="<?= e(url('geography/inec-geography/mappings/bulk-approve')) ?>" class="row g-2 align-items-end">
      <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="version_id" value="<?= (int)$summary['version_id'] ?>">
      <div class="col-md-5">
        <label class="form-label small">Approve pending mapping types (reviewed)</label>
        <select class="form-select form-select-sm" name="mapping_types[]" multiple size="4">
          <?php foreach (['renamed','merged','relocated','reassigned','split','unresolved'] as $t): ?>
            <option value="<?= e($t) ?>"><?= e($t) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label small"><input type="checkbox" name="confirm_unresolved" value="1"> Confirm unresolved approvals</label>
        <div class="small text-muted">Unresolved means no safe VTS target; kept for historical record only.</div>
      </div>
      <div class="col-md-2"><button class="btn btn-sm btn-outline-success" type="submit">Bulk approve selected</button></div>
    </form>
  </div>
</div>
<?php endif; ?>

<?php if ($summary['available']): ?>
<div class="vts-card mb-3">
  <div class="card-header-custom"><span>Mappings (sample / review)</span></div>
  <div class="p-3 border-bottom">
    <form method="get" action="<?= e(url('geography/inec-geography')) ?>" class="row g-2 align-items-end">
      <input type="hidden" name="version_id" value="<?= (int)($summary['version_id'] ?? 0) ?>">
      <input type="hidden" name="election_year" value="<?= e((string)$selectedYear) ?>">
      <div class="col-md-2"><label class="form-label small">Level</label><select class="form-select form-select-sm" name="map_level"><option value="">All</option><?php foreach (['state','lga','ward','polling_unit'] as $l): ?><option value="<?= $l ?>" <?= ($filters['map_level'] ?? '')===$l?'selected':'' ?>><?= $l ?></option><?php endforeach; ?></select></div>
      <div class="col-md-2"><label class="form-label small">Type</label><select class="form-select form-select-sm" name="map_type"><option value="">All</option><?php foreach (['exact','renamed','merged','split','relocated','reassigned','unresolved'] as $t): ?><option value="<?= $t ?>" <?= ($filters['map_type'] ?? '')===$t?'selected':'' ?>><?= $t ?></option><?php endforeach; ?></select></div>
      <div class="col-md-2"><label class="form-label small">Approval</label><select class="form-select form-select-sm" name="map_status"><option value="">All</option><?php foreach (['pending','approved','not_required','rejected'] as $s): ?><option value="<?= $s ?>" <?= ($filters['map_status'] ?? '')===$s?'selected':'' ?>><?= $s ?></option><?php endforeach; ?></select></div>
      <div class="col-md-3"><label class="form-label small">Search</label><input class="form-control form-control-sm" name="map_q" value="<?= e((string)($filters['map_q'] ?? '')) ?>" placeholder="code or name"></div>
      <div class="col-md-2"><button class="btn btn-sm btn-outline-secondary" type="submit">Filter</button></div>
    </form>
  </div>
  <div class="table-responsive">
    <table class="table table-sm mb-0 align-middle">
      <thead><tr><th>Level</th><th>Official code</th><th>Official name</th><th>Type</th><th>Approval</th><th>VTS target</th><th>Evidence</th><?php if ($canEdit): ?><th>Action</th><?php endif; ?></tr></thead>
      <tbody>
      <?php foreach (($mappings['rows'] ?? []) as $m): ?>
        <tr>
          <td class="small"><?= e((string)$m['geo_level']) ?></td>
          <td class="small"><code><?= e((string)$m['official_code']) ?></code></td>
          <td><?= e((string)$m['unit_name']) ?></td>
          <td><span class="badge text-bg-<?= $m['mapping_type']==='exact'?'success':($m['mapping_type']==='unresolved'?'danger':'warning') ?>"><?= e((string)$m['mapping_type']) ?></span></td>
          <td class="small"><?= e((string)$m['approval_status']) ?></td>
          <td class="small"><?= e((string)($m['vts_state_name'] ?? '')) ?><?= $m['vts_lga_name'] ? ' / '.e((string)$m['vts_lga_name']) : '' ?><?= $m['vts_ward_name'] ? ' / '.e((string)$m['vts_ward_name']) : '' ?><?= $m['vts_polling_unit_code'] ? ' / '.e((string)$m['vts_polling_unit_code']) : '' ?></td>
          <td class="small text-muted" style="max-width:320px;white-space:normal;"><?= e((string)($m['evidence'] ?? '')) ?></td>
          <?php if ($canEdit): ?>
          <td class="small">
            <?php if (($m['approval_status'] ?? '') === 'pending'): ?>
              <form method="post" action="<?= e(url('geography/inec-geography/mappings/'.(int)$m['id'].'/approve')) ?>" class="d-inline">
                <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
                <?php if (($m['mapping_type'] ?? '') === 'unresolved'): ?><input type="hidden" name="confirm_unresolved" value="1"><?php endif; ?>
                <button class="btn btn-sm btn-outline-success" type="submit">Approve</button>
              </form>
            <?php endif; ?>
          </td>
          <?php endif; ?>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($mappings['rows'])): ?><tr><td colspan="<?= $canEdit ? 8 : 7 ?>" class="text-muted small">No mappings found for this filter.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <div class="p-2 small text-muted">Showing <?= count($mappings['rows'] ?? []) ?> of <?= number_format((int)($mappings['total'] ?? 0)) ?> mapping(s).</div>
</div>
<?php endif; ?>

<?php if ($canEdit): ?>
<script>
(() => {
  const form = document.getElementById('geoPreviewForm');
  const out = document.getElementById('geoPreviewOut');
  const commitBtn = document.getElementById('geoCommitBtn');
  if (!form) return;
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    out.textContent = 'Previewing...';
    commitBtn.disabled = true;
    const fd = new FormData(form);
    const res = await fetch('<?= e(url('geography/inec-geography/import/preview')) ?>', {method:'POST', body: fd, headers:{'X-Requested-With':'XMLHttpRequest'}});
    const data = await res.json().catch(() => ({message:'Invalid JSON response'}));
    out.textContent = JSON.stringify(data, null, 2);
    if (res.ok && data.ok) commitBtn.disabled = false;
  });
  commitBtn.addEventListener('click', async () => {
    commitBtn.disabled = true;
    out.textContent = 'Committing reviewed preview...';
    const fd = new FormData();
    fd.append('_csrf', '<?= e($csrf) ?>');
    fd.append('source_id', form.querySelector('[name=source_id]').value || '');
    fd.append('election_year', form.querySelector('[name=election_year]').value || '');
    fd.append('version_label', form.querySelector('[name=version_label]').value || '');
    fd.append('notes', form.querySelector('[name=notes]').value || '');
    const res = await fetch('<?= e(url('geography/inec-geography/import/commit')) ?>', {method:'POST', body: fd, headers:{'X-Requested-With':'XMLHttpRequest'}});
    const data = await res.json().catch(() => ({message:'Invalid JSON response'}));
    out.textContent = JSON.stringify(data, null, 2);
    if (res.ok && data.ok) window.location.reload();
    else commitBtn.disabled = false;
  });
})();
</script>
<?php endif; ?>
