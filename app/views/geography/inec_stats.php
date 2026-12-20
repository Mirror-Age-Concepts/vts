<?php
/** @var array $sources @var array $recentImports @var array $years */
use Vts\Core\Auth;
use Vts\Core\Csrf;
$canManage = Auth::hasRole('super_admin', 'campaign_director', 'data_manager');
?>
<div class="row g-3">
  <div class="col-12"><div class="alert alert-warning mb-0"><strong>Data integrity rule:</strong> Only official INEC-published registered-voter aggregates may be imported. Do not enter fabricated figures. Records remain <span class="badge text-bg-secondary">pending verification</span> until an authorized admin verifies the source. Missing values are shown as pending/missing (not zero).</div></div>
  <div class="col-lg-5"><div class="vts-card h-100"><div class="card-header-custom"><span>Official data sources</span></div>
    <div class="p-3 border-bottom"><?php if ($canManage): ?>
      <form method="post" action="<?= e(url('geography/inec-sources/save')) ?>" class="row g-2"><?= Csrf::field() ?>
        <div class="col-12"><label class="form-label small mb-1">Source name (official document)</label><input name="source_name" class="form-control form-control-sm" required></div>
        <div class="col-6"><label class="form-label small mb-1">Election year</label><input name="election_year" type="number" min="1999" max="2100" class="form-control form-control-sm" required></div>
        <div class="col-6"><label class="form-label small mb-1">Election type</label><input name="election_type" class="form-control form-control-sm" placeholder="general / off-cycle"></div>
        <div class="col-12"><label class="form-label small mb-1">Source URL/reference</label><input name="source_url" class="form-control form-control-sm"></div>
        <div class="col-6"><label class="form-label small mb-1">Source ref no.</label><input name="source_ref" class="form-control form-control-sm"></div>
        <div class="col-6"><label class="form-label small mb-1">Publication date</label><input name="publication_date" type="date" class="form-control form-control-sm"></div>
        <div class="col-6"><label class="form-label small mb-1">Version label</label><input name="version_label" class="form-control form-control-sm"></div>
        <div class="col-6"><label class="form-label small mb-1">Type</label><select name="source_type" class="form-select form-select-sm"><option value="inec_publication">INEC publication</option><option value="inec_csv">INEC CSV</option><option value="inec_xlsx">INEC XLSX</option><option value="inec_json">INEC JSON</option><option value="other_official">Other official</option></select></div>
        <div class="col-12"><label class="form-label small mb-1">Notes</label><textarea name="notes" class="form-control form-control-sm" rows="2"></textarea></div>
        <div class="col-12"><button class="btn btn-primary btn-sm">Add source (pending verification)</button></div>
      </form><?php else: ?><div class="text-muted small">Read-only access.</div><?php endif; ?></div>
    <div class="table-responsive"><table class="table table-sm align-middle mb-0"><thead><tr><th>Source</th><th>Year</th><th>Status</th><th>Rows</th><th></th></tr></thead><tbody>
      <?php if (empty($sources)): ?><tr><td colspan="5" class="text-muted p-3">No INEC data sources registered yet.</td></tr><?php endif; ?>
      <?php foreach ($sources as $s): ?><tr>
        <td class="small"><div class="fw-semibold"><?= e($s['source_name']) ?></div><div class="text-muted"><?= e($s['source_ref'] ?: ($s['source_url'] ?: 'No reference')) ?></div></td>
        <td><?= e((string)$s['election_year']) ?></td>
        <td><span class="badge text-bg-<?= $s['verification_status']==='verified'?'success':($s['verification_status']==='rejected'?'danger':'secondary') ?>"><?= e($s['verification_status']) ?></span></td>
        <td><?= number_format((int)$s['stat_rows']) ?></td>
        <td class="text-nowrap"><?php if ($canManage): ?>
          <?php if ($s['verification_status'] !== 'verified'): ?><form method="post" action="<?= e(url('geography/inec-sources/' . (int)$s['id'] . '/verify')) ?>" class="d-inline"><?= Csrf::field() ?><input type="hidden" name="verification_status" value="verified"><button class="btn btn-outline-success btn-sm">Verify</button></form><?php endif; ?>
          <?php if ($s['verification_status'] !== 'rejected'): ?><form method="post" action="<?= e(url('geography/inec-sources/' . (int)$s['id'] . '/verify')) ?>" class="d-inline"><?= Csrf::field() ?><input type="hidden" name="verification_status" value="rejected"><button class="btn btn-outline-danger btn-sm">Reject</button></form><?php endif; ?>
        <?php endif; ?></td>
      </tr><?php endforeach; ?>
    </tbody></table></div>
  </div></div>
  <div class="col-lg-7">
    <div class="vts-card mb-3"><div class="card-header-custom"><span>Import registered-voter statistics (preview before commit)</span></div><div class="p-3">
      <?php if ($canManage): ?>
      <form id="inecImportForm" enctype="multipart/form-data"><?= Csrf::field() ?><div class="row g-2">
        <div class="col-md-4"><label class="form-label small mb-1">Official source</label><select name="source_id" class="form-select form-select-sm" id="sourceIdSelect"><option value="">Select source (recommended)</option><?php foreach ($sources as $s): ?><option value="<?= (int)$s['id'] ?>" data-year="<?= e((string)$s['election_year']) ?>"><?= e($s['source_name']) ?> (<?= e((string)$s['election_year']) ?>)</option><?php endforeach; ?></select></div>
        <div class="col-md-2"><label class="form-label small mb-1">Election year</label><input name="election_year" id="importYear" type="number" min="1999" max="2100" class="form-control form-control-sm" required></div>
        <div class="col-md-3"><label class="form-label small mb-1">Geography level</label><select name="geo_level" class="form-select form-select-sm"><option value="polling_unit">Polling unit (recommended)</option><option value="ward">Ward</option><option value="lga">LGA</option><option value="state">State</option></select></div>
        <div class="col-md-3"><label class="form-label small mb-1">File (CSV/XLSX/JSON)</label><input type="file" name="file" class="form-control form-control-sm" accept=".csv,.xlsx,.json,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/json"></div>
        <div class="col-12"><label class="form-label small mb-1">Or JSON payload (optional)</label><textarea name="json_payload" class="form-control form-control-sm" rows="2" placeholder='[{"polling_unit_code":"...","registered_voters":1234}]'></textarea></div>
        <div class="col-12 small text-muted">Required key: <code>polling_unit_code</code> for PU imports. Optional hierarchy: <code>state</code>, <code>lga</code>, <code>ward</code>. Value: <code>registered_voters</code> (blank = missing/pending; <code>0</code> = official zero). Official-code aliases: <code>source_identifier</code>, <code>official_id</code>, <code>official_code</code>. Rename/split/merge: <code>mapping_status</code>, <code>mapped_ids_json</code>, <code>confidence_note</code>. No figures are fabricated.</div>
        <div class="col-12 d-flex gap-2"><button type="button" class="btn btn-outline-primary btn-sm" id="btnPreview">Preview import</button><button type="button" class="btn btn-primary btn-sm" id="btnCommit" disabled>Commit reviewed import</button></div>
      </div></form><div id="importResult" class="mt-3"></div>
      <?php else: ?><div class="text-muted small">Only data managers can import INEC statistics.</div><?php endif; ?>
    </div></div>
    <div class="vts-card"><div class="card-header-custom"><span>Recent INEC stat imports</span></div>
      <div class="table-responsive"><table class="table table-sm align-middle mb-0"><thead><tr><th>When</th><th>Source</th><th>Status</th><th>Total</th><th>Imported</th><th>Dup</th><th>Failed</th><th>By</th><th>Report</th></tr></thead><tbody>
      <?php if (empty($recentImports)): ?><tr><td colspan="9" class="text-muted p-3">No INEC voter-stat imports yet.</td></tr><?php endif; ?>
      <?php foreach ($recentImports as $im): ?><tr><td class="small"><?= e($im['created_at']) ?></td><td class="small"><?= e($im['source_file'] ?: ($im['data_source'] ?: '-')) ?></td><td><span class="badge text-bg-<?= $im['status']==='completed'?'success':($im['status']==='failed'?'danger':'secondary') ?>"><?= e($im['status']) ?></span></td><td><?= (int)$im['total_records'] ?></td><td><?= (int)$im['successful'] ?></td><td><?= (int)$im['duplicates'] ?></td><td><?= (int)$im['failed'] ?></td><td class="small"><?= e(trim(($im['first_name'] ?? '').' '.($im['last_name'] ?? '')) ?: 'System') ?></td><td class="small"><a href="<?= e(url('api/geography/inec/imports/' . (int)$im['id'])) ?>">View</a></td></tr><?php endforeach; ?>
      </tbody></table></div>
    </div>
  </div>
</div>
<script>
(function(){
  var sourceSel=document.getElementById('sourceIdSelect'); var yearInput=document.getElementById('importYear');
  if(sourceSel&&yearInput){sourceSel.addEventListener('change',function(){var o=sourceSel.options[sourceSel.selectedIndex]; if(o&&o.dataset.year) yearInput.value=o.dataset.year;});}
  var form=document.getElementById('inecImportForm'); var previewBtn=document.getElementById('btnPreview'); var commitBtn=document.getElementById('btnCommit'); var result=document.getElementById('importResult');
  function show(html,cls){ if(!result) return; result.className='mt-3 alert '+(cls||'alert-info'); result.innerHTML=html; }
  function esc(s){ return String(s==null?'':s).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];}); }
  async function post(url){ var fd=new FormData(form); var res=await fetch(url,{method:'POST',body:fd,credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN': <?= json_encode(Csrf::token()) ?>}}); return await res.json(); }
  if(previewBtn) previewBtn.addEventListener('click', async function(){ previewBtn.disabled=true; commitBtn.disabled=true; show('Building preview...','alert-info'); try{ var data=await post(<?= json_encode(url('geography/inec/import/preview')) ?>); if(!data.success){ show(esc(data.message||'Preview failed.'),'alert-danger'); previewBtn.disabled=false; return; } var s=data.data.summary||{}; var rows=data.data.rows||[]; var html='<div class="fw-semibold mb-2">Preview (no data committed)</div><div class="small mb-2">Received: '+(s.received||0)+' | Matched: '+(s.matched||0)+' | Missing: '+(s.missing||0)+' | Duplicates: '+(s.duplicates||0)+' | Invalid: '+(s.invalid||0)+' | Unmatched: '+(s.unmatched||0)+'</div>'; html+='<div class="table-responsive"><table class="table table-sm small mb-0"><thead><tr><th>Status</th><th>Level</th><th>Year</th><th>Geo</th><th>Registered voters</th><th>Reason</th></tr></thead><tbody>'; rows.slice(0,100).forEach(function(r){ var geo=r.polling_unit_id?('PU#'+r.polling_unit_id):(r.ward_id?('Ward#'+r.ward_id):(r.lga_id?('LGA#'+r.lga_id):(r.state_id?('State#'+r.state_id):'-'))); var cls=(r._status==='matched'||r._status==='missing')?'text-success':(r._status==='duplicate'?'text-warning':'text-danger'); html+='<tr><td class="'+cls+'">'+esc(r._status)+'</td><td>'+esc(r.geo_level)+'</td><td>'+esc(r.election_year)+'</td><td>'+esc(geo)+'</td><td>'+esc(r.registered_voters===null?'(missing)':r.registered_voters)+'</td><td>'+esc(r._reason||'')+'</td></tr>'; }); html+='</tbody></table></div>'; if(data.data.truncated) html+='<div class="small text-muted mt-2">Preview table truncated; all rows will be processed on commit.</div>'; show(html,'alert-warning'); commitBtn.disabled=false; } catch(e){ show('Preview request failed.','alert-danger'); } previewBtn.disabled=false; });
  if(commitBtn) commitBtn.addEventListener('click', async function(){ if(!confirm('Commit this reviewed import? History is preserved (no silent overwrite).')) return; commitBtn.disabled=true; previewBtn.disabled=true; show('Committing import...','alert-info'); try{ var data=await post(<?= json_encode(url('geography/inec/import/commit')) ?>); if(!data.success){ show(esc(data.message||'Commit failed.'),'alert-danger'); previewBtn.disabled=false; return; } var s=data.data.summary||{}; show('<div class="fw-semibold">Import committed.</div><div class="small">Received: '+(s.received||0)+' | Imported: '+(s.imported||0)+' | Missing: '+(s.missing||0)+' | Duplicates: '+(s.duplicates||0)+' | Invalid: '+(s.invalid||0)+' | Unmatched: '+(s.unmatched||0)+'</div>','alert-success'); setTimeout(function(){ window.location.reload(); }, 1200);} catch(e){ show('Commit request failed.','alert-danger'); commitBtn.disabled=false; previewBtn.disabled=false; } });
})();
</script>
