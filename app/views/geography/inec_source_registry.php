<?php
/** @var array $sources @var array $runs @var array $allowedHosts */
use Vts\Core\Auth;
use Vts\Core\Csrf;
$canManage = Auth::hasRole('super_admin', 'campaign_director', 'data_manager');
?>
<div class="row g-3">
  <div class="col-12">
    <div class="alert alert-warning mb-0">
      <strong>Source monitoring safety:</strong> Only official HTTPS INEC allowlisted domains can be contacted. Redirects/DNS/IPs are validated. No statistics are auto-verified, auto-approved, or auto-published. PVC collection stats and marketing counters are not registered-voter totals. Downloads are staged privately and archived by checksum.
      <div class="small mt-1">Allowed hosts: <?= e(implode(', ', $allowedHosts ?? [])) ?></div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="vts-card h-100">
      <div class="card-header-custom"><span>Register official source</span></div>
      <div class="p-3">
        <?php if ($canManage): ?>
        <form method="post" action="<?= e(url('geography/inec-sources/registry/seed')) ?>" class="mb-3"><?= Csrf::field() ?>
          <button class="btn btn-outline-secondary btn-sm" type="submit">Seed inspected official INEC pages</button>
          <div class="small text-muted mt-1">Seeds only genuine pages already inspected; no guessed PDF/API endpoint.</div>
        </form>
        <form method="post" action="<?= e(url('geography/inec-sources/registry/save')) ?>" class="row g-2"><?= Csrf::field() ?>
          <input type="hidden" name="id" value="">
          <div class="col-12"><label class="form-label small mb-1">Source name</label><input name="name" class="form-control form-control-sm" required></div>
          <div class="col-12"><label class="form-label small mb-1">Official URL (HTTPS, allowlisted)</label><input name="url" class="form-control form-control-sm" placeholder="https://www.inecnigeria.org/..." required></div>
          <div class="col-6"><label class="form-label small mb-1">Source kind</label><select name="source_kind" class="form-select form-select-sm"><option value="official_page">Official page</option><option value="official_pdf">Official PDF</option><option value="official_csv">Official CSV</option><option value="official_xlsx">Official XLSX</option><option value="official_json">Official JSON</option></select></div>
          <div class="col-6"><label class="form-label small mb-1">Election year</label><input name="election_year" type="number" class="form-control form-control-sm" value="2027"></div>
          <div class="col-6"><label class="form-label small mb-1">Category</label><input name="source_category" class="form-control form-control-sm" value="publication_page"></div>
          <div class="col-6"><label class="form-label small mb-1">Dataset type</label><input name="dataset_type" class="form-control form-control-sm" value="registered_voter_statistics"></div>
          <div class="col-6"><label class="form-label small mb-1">Expected format</label><input name="expected_format" class="form-control form-control-sm" value="html/pdf/csv/xlsx/json"></div>
          <div class="col-6"><label class="form-label small mb-1">Monitoring frequency</label><select name="monitoring_frequency" class="form-select form-select-sm"><option value="daily">Daily</option><option value="weekly">Weekly</option><option value="manual">Manual only</option></select></div>
          <div class="col-12"><label class="form-label small mb-1">Description / notes</label><textarea name="notes" class="form-control form-control-sm" rows="2"></textarea></div>
          <div class="col-12"><button class="btn btn-primary btn-sm">Save registry source</button></div>
        </form>
        <?php else: ?><div class="text-muted small">Read-only access.</div><?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="vts-card h-100">
      <div class="card-header-custom"><span>Registered sources</span></div>
      <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
          <thead><tr><th>Source</th><th>Year</th><th>Status</th><th>Last check</th><th>HTTP</th><th>Actions</th></tr></thead>
          <tbody>
          <?php if (empty($sources)): ?><tr><td colspan="6" class="text-muted p-3">No registry sources yet. Seed the inspected official INEC pages.</td></tr><?php endif; ?>
          <?php foreach ($sources as $s): ?>
            <tr>
              <td class="small">
                <div class="fw-semibold"><?= e($s['name']) ?></div>
                <div class="text-muted text-break"><?= e($s['url']) ?></div>
                <div class="text-muted">Kind: <?= e($s['source_kind']) ?> | Enabled: <?= ((int)$s['is_enabled']===1?'Yes':'No') ?></div>
              </td>
              <td><?= e((string)($s['election_year'] ?? '')) ?></td>
              <td><span class="badge text-bg-<?= ((int)$s['is_enabled']===1?'success':'secondary') ?>"><?= ((int)$s['is_enabled']===1?'enabled':'disabled') ?></span></td>
              <td class="small"><?= e((string)($s['last_checked_at'] ?? 'Never')) ?><?php if (!empty($s['last_success_at'])): ?><div class="text-muted">Success: <?= e((string)$s['last_success_at']) ?></div><?php endif; ?></td>
              <td class="small"><?= e((string)($s['last_http_status'] ?? '-')) ?><?php if (!empty($s['last_checksum_sha256'])): ?><div class="text-muted" title="<?= e((string)$s['last_checksum_sha256']) ?>">SHA256: <?= e(substr((string)$s['last_checksum_sha256'],0,12)) ?>…</div><?php endif; ?></td>
              <td class="small text-nowrap">
                <?php if ($canManage): ?>
                  <button class="btn btn-outline-primary btn-sm js-test-source" data-id="<?= (int)$s['id'] ?>">Test</button>
                  <button class="btn btn-outline-secondary btn-sm js-check-source" data-id="<?= (int)$s['id'] ?>">Check now</button>
                  <form method="post" action="<?= e(url('geography/inec-sources/registry/' . (int)$s['id'] . '/toggle')) ?>" class="d-inline"><?= Csrf::field() ?><button class="btn btn-outline-warning btn-sm"><?= ((int)$s['is_enabled']===1?'Disable':'Enable') ?></button></form>
                <?php endif; ?>
                <button class="btn btn-outline-dark btn-sm js-runs" data-id="<?= (int)$s['id'] ?>">History</button>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-12">
    <div class="vts-card">
      <div class="card-header-custom"><span>Connection / check result</span></div>
      <div class="p-3"><pre id="sourceResult" class="small mb-0" style="white-space:pre-wrap">No test run yet.</pre></div>
    </div>
  </div>

  <div class="col-12">
    <div class="vts-card">
      <div class="card-header-custom"><span>Recent sync runs</span></div>
      <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
          <thead><tr><th>When</th><th>Source</th><th>Type</th><th>Status</th><th>HTTP</th><th>Size</th><th>Checksum</th><th>Error</th></tr></thead>
          <tbody>
            <?php if (empty($runs)): ?><tr><td colspan="8" class="text-muted p-3">No sync runs yet.</td></tr><?php endif; ?>
            <?php foreach ($runs as $r): ?>
              <tr>
                <td class="small"><?= e((string)($r['started_at'] ?? $r['created_at'] ?? '')) ?></td>
                <td class="small"><?= e((string)($r['registry_name'] ?? $r['registry_id'] ?? '')) ?></td>
                <td class="small"><?= e((string)$r['run_type']) ?></td>
                <td><span class="badge text-bg-<?= ($r['status']==='success' || $r['status']==='no_change' || $r['status']==='preview_ready') ? 'success' : ($r['status']==='failed' ? 'danger' : 'secondary') ?>"><?= e((string)$r['status']) ?></span></td>
                <td class="small"><?= e((string)($r['http_status'] ?? '-')) ?></td>
                <td class="small"><?= $r['file_size_bytes'] !== null ? e(number_format((int)$r['file_size_bytes'])) : '-' ?></td>
                <td class="small" title="<?= e((string)($r['checksum_sha256'] ?? '')) ?>"><?= !empty($r['checksum_sha256']) ? e(substr((string)$r['checksum_sha256'],0,12)).'…' : '-' ?></td>
                <td class="small text-danger"><?= e((string)($r['error_message'] ?? '')) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<script>
(function(){
  const out = document.getElementById('sourceResult');
  const csrf = <?= json_encode(Csrf::token()) ?>;
  async function postJson(url, body) {
    const res = await fetch(url, {method:'POST', credentials:'same-origin', headers:{'Content-Type':'application/x-www-form-urlencoded','X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':csrf}, body: body || ''});
    return await res.json();
  }
  function show(obj){ out.textContent = JSON.stringify(obj, null, 2); }
  document.querySelectorAll('.js-test-source').forEach(btn => btn.addEventListener('click', async () => {
    btn.disabled = true; show({status:'testing...'}); try { show(await postJson('<?= e(url('geography/inec-sources/registry/')) ?>' + btn.dataset.id + '/test', '_csrf=' + encodeURIComponent(csrf))); } catch(e){ show({error:String(e)}); } btn.disabled=false;
  }));
  document.querySelectorAll('.js-check-source').forEach(btn => btn.addEventListener('click', async () => {
    if (!confirm('Run a monitored source check now? No data will be auto-published.')) return;
    btn.disabled = true; show({status:'checking...'}); try { show(await postJson('<?= e(url('geography/inec-sources/registry/')) ?>' + btn.dataset.id + '/check', '_csrf=' + encodeURIComponent(csrf))); } catch(e){ show({error:String(e)}); } btn.disabled=false;
  }));
  document.querySelectorAll('.js-runs').forEach(btn => btn.addEventListener('click', async () => {
    btn.disabled = true; show({status:'loading history...'}); try { const res = await fetch('<?= e(url('api/geography/inec/registry/')) ?>' + btn.dataset.id + '/runs', {credentials:'same-origin', headers:{'X-Requested-With':'XMLHttpRequest'}}); show(await res.json()); } catch(e){ show({error:String(e)}); } btn.disabled=false;
  }));
})();
</script>
