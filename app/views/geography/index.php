<?php
/** @var array $states */
use Vts\Core\Auth;
use Vts\Core\Csrf;

$canEdit = Auth::hasRole('super_admin', 'campaign_director', 'data_manager');
?>
<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
  <div class="small text-muted">INEC registered-voter figures are shown only when an official source has been imported and verified. Coverage means <strong>VTS record coverage vs official INEC registered voters</strong> — record coverage only, not turnout, support or participation. Missing data stays pending.</div>
  <div class="d-flex gap-2 align-items-center">
    <label class="small text-muted mb-0" for="inecYearSelect">Election year</label>
    <select id="inecYearSelect" class="form-select form-select-sm" style="width:auto;min-width:110px"><option value="">No verified data</option></select>
    <a class="btn btn-sm btn-outline-primary" href="<?= e(url('geography/inec-stats')) ?>">INEC Data Management</a>
    <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('geography/inec-geography')) ?>">2023 Historical Geography</a>
  </div>
</div>
<div class="vts-card mb-3">
  <div class="card-header-custom">
    <span>INEC registered voters <span id="inecSummaryYear" class="text-muted fw-normal"></span></span>
    <span class="d-flex gap-2">
      <a id="exportCsv" class="btn btn-sm btn-outline-secondary disabled" href="#" aria-disabled="true">Export CSV</a>
      <a id="exportXlsx" class="btn btn-sm btn-outline-secondary disabled" href="#" aria-disabled="true">Export XLSX</a>
    </span>
  </div>
  <div class="p-3" id="inecSummaryBody"><div class="small text-muted">Loading summary…</div></div>
</div>
<div class="row g-3">
  <div class="col-lg-5">
    <div class="vts-card h-100">
      <div class="card-header-custom">
        <span>States</span>
        <?php if ($canEdit): ?>
          <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#stateModal">+ State</button>
        <?php endif; ?>
      </div>
      <div class="table-responsive" style="max-height:70vh">
        <table class="table table-hover align-middle mb-0">
          <thead><tr><th scope="col">State</th><th scope="col" class="text-center">LGAs</th><th scope="col" class="text-center" title="Active VTS supporter records (coverage only)">VTS Records</th><th scope="col" class="text-end" title="Official INEC registered voters — verified records only">INEC Reg. Voters</th></tr></thead>
          <tbody>
          <?php foreach ($states as $st): ?>
            <tr class="cursor-pointer geo-state" data-id="<?= (int)$st['id'] ?>" data-name="<?= e($st['name']) ?>">
              <td class="fw-semibold"><?= e($st['name']) ?> <small class="text-muted">(<?= e($st['code']) ?>)</small></td>
              <td class="text-center"><?= number_format($st['lga_count']) ?></td>
              <td class="text-center"><?= number_format($st['supporter_count']) ?></td>
              <td class="text-end small inec-stat" data-scope="state" data-id="<?= (int)$st['id'] ?>"><span class="text-muted">Pending</span></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="vts-card h-100">
      <div class="card-header-custom" id="levelHeader">
        <span id="levelTitle">Select a state to drill down</span>
        <div>
          <span id="levelButtons" class="d-none"></span>
          <button class="btn btn-sm btn-outline-secondary d-none" id="btnBack" type="button">Back</button>
        </div>
      </div>
      <div id="levelContent" class="p-4 text-center text-muted">Choose a state on the left to explore LGAs, wards and polling units.</div>
    </div>
  </div>
</div>

<?php if ($canEdit): ?>
<div class="modal fade" id="stateModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
  <form id="stateForm"><div class="modal-header"><h5 class="modal-title">Add state</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <input type="text" class="form-control mb-2" name="name" placeholder="State name" required>
      <input type="text" class="form-control" name="code" placeholder="Code (optional)" maxlength="5">
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit">Save</button></div>
  </form>
</div></div></div>

<div class="modal fade" id="entryModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
  <form id="entryForm"><div class="modal-header"><h5 class="modal-title" id="entryTitle">Add</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <input type="hidden" name="parent_id" id="entryParent">
      <input type="hidden" name="entry_type" id="entryType">
      <input type="text" class="form-control mb-2" name="name" id="entryName" placeholder="Name" required>
      <input type="text" class="form-control" name="code" id="entryCode" placeholder="Code (optional)" maxlength="50">
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit">Save</button></div>
  </form>
</div></div></div>
<?php endif; ?>

<script>
var csrf = <?= json_encode(Csrf::token()) ?>;
var canEdit = <?= $canEdit ? 'true' : 'false' ?>;
// Breadcrumb stack: [{type:'state'|'lga'|'ward', id, name, html}]. Top = current level.
var stack = [];

function panel(title, bodyHtml) {
  document.getElementById('levelTitle').textContent = title;
  document.getElementById('levelContent').innerHTML = bodyHtml;
}

function backToStates() {
  stack = [];
  updateExportLinks();
  document.getElementById('btnBack').classList.add('d-none');
  document.getElementById('levelButtons').classList.add('d-none');
  panel('Select a state to drill down', '<div class="text-center text-muted p-4">Choose a state on the left.</div>');
}

function table(headers, rows) {
  var h = '<thead><tr>' + headers.map(function (x) { return '<th>' + x + '</th>'; }).join('') + '</tr></thead>';
  var b = '<tbody>' + rows.join('') + '</tbody>';
  return '<div class="table-responsive"><table class="table table-hover align-middle mb-0">' + h + b + '</table></div>';
}

function esc(value) {
  return String(value == null ? '' : value).replace(/[&<>"']/g, function (ch) {
    return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch];
  });
}

function addButton(label, type, parentField, parentValue) {
  if (!canEdit) return '';
  return '<button class="btn btn-sm btn-outline-primary" onclick="openEntry(\'' + type + '\',' + parentValue + ',\'' + parentField + '\')">+ ' + label + '</button> ';
}

var TITLES = { state: 'LGAs', lga: 'Wards', ward: 'Polling Units' };
var ADD_BTN = { state: ['LGA', 'lga', 'state_id'], lga: ['Ward', 'ward', 'lga_id'], ward: ['Polling Unit', 'polling_unit', 'ward_id'] };

function selectedYear() { var el=document.getElementById('inecYearSelect'); return el && el.value ? parseInt(el.value,10) : 0; }
function fmtVoters(v){ return (v===null||v===undefined||v==='') ? '<span class="text-muted">Pending verification</span>' : Number(v).toLocaleString(); }
function statBadge(status){ if(status==='verified') return '<span class="badge text-bg-success">Verified</span>'; if(status==='pending_verification') return '<span class="badge text-bg-warning">Pending</span>'; if(status==='no_data') return '<span class="badge text-bg-secondary">No data</span>'; return '<span class="badge text-bg-secondary">'+esc(status||'Pending')+'</span>'; }
async function loadScopeStat(scope, id){
  var y = selectedYear(); if(!y) return {status:'no_data', registered_voters:null};
  var res = await vts.get(<?= json_encode(url('api/geography/stats')) ?> + '/' + (scope==='polling_unit'?'polling-unit':scope) + '/' + id + '?election_year=' + encodeURIComponent(y));
  return res && res.data ? res.data : {status:'no_data', registered_voters:null};
}
async function loadStatsForCells(scope){
  var cells = Array.prototype.slice.call(document.querySelectorAll('.inec-stat[data-scope="' + scope + '"]'));
  if(!cells.length) return;
  if(!selectedYear()){ cells.forEach(function(c){ c.innerHTML='<span class="text-muted">Pending</span>'; }); return; }
  await Promise.all(cells.map(async function(cell){
    try {
      var d = await loadScopeStat(scope, cell.dataset.id);
      var cov = d.coverage_percent;
      var covHtml = (cov === null || cov === undefined)
        ? '<div class="small text-muted">Coverage: pending</div>'
        : '<div class="small text-muted" title="' + esc(d.coverage_label || '') + '">Coverage: ' + Number(cov).toFixed(1) + '% (VTS records)</div>';
      cell.innerHTML = fmtVoters(d.registered_voters) + '<div>'+statBadge(d.status)+'</div>' + covHtml;
    }
    catch(e){ cell.innerHTML='<span class="text-muted">Pending</span>'; }
  }));
}
function loadStateStats(){ return loadStatsForCells('state'); }

function updateExportLinks(){
  var year=selectedYear();
  var csv=document.getElementById('exportCsv');
  var xlsx=document.getElementById('exportXlsx');
  if(!year){
    if(csv){ csv.classList.add('disabled'); csv.href='#'; }
    if(xlsx){ xlsx.classList.add('disabled'); xlsx.href='#'; }
    return;
  }
  var params=['election_year='+encodeURIComponent(year)];
  stack.forEach(function(entry){
    if(entry.type==='state') params.push('state_id='+encodeURIComponent(entry.id));
    if(entry.type==='lga') params.push('lga_id='+encodeURIComponent(entry.id));
    if(entry.type==='ward') params.push('ward_id='+encodeURIComponent(entry.id));
  });
  var base=<?= json_encode(url('api/geography/inec/export')) ?>;
  if(csv){ csv.classList.remove('disabled'); csv.href=base+'?format=csv&'+params.join('&'); }
  if(xlsx){ xlsx.classList.remove('disabled'); xlsx.href=base+'?format=xlsx&'+params.join('&'); }
}

function fmtInt(v){ return (v===null||v===undefined) ? 'Pending' : Number(v).toLocaleString(); }
function summaryTile(label, value, sub){
  return '<div class="col-6 col-md-3"><div class="border rounded p-2 h-100"><div class="text-muted">'+esc(label)+'</div><div class="fw-semibold">'+value+'</div>'+(sub?'<div class="text-muted">'+sub+'</div>':'')+'</div></div>';
}
async function loadSummary(){
  var body=document.getElementById('inecSummaryBody');
  var csv=document.getElementById('exportCsv');
  var xlsx=document.getElementById('exportXlsx');
  var year=selectedYear();
  if(!year){
    document.getElementById('inecSummaryYear').textContent='';
    body.innerHTML='<div class="small text-muted">No verified election-year data yet.</div>';
    if(csv){ csv.classList.add('disabled'); csv.href='#'; }
    if(xlsx){ xlsx.classList.add('disabled'); xlsx.href='#'; }
    return;
  }
  document.getElementById('inecSummaryYear').textContent='('+year+')';
  updateExportLinks();
  try {
    var res=await vts.get(<?= json_encode(url('api/geography/inec/summary')) ?>+'?election_year='+encodeURIComponent(year));
    var d=(res&&res.data&&res.data.dashboard)||{};
    var rec=d.reconciliation||{};
    var fct=d.fct||{};
    var badge={reconciled:'success',mismatch:'danger',partial:'warning'}[rec.status]||'secondary';
    body.innerHTML='<div class="row g-2 small">'
      + summaryTile('National registered voters', fmtInt(d.national_registered_voters), esc(d.national_basis||'') + (d.national_registered_voters_male != null ? ' · M/F: ' + fmtInt(d.national_registered_voters_male) + ' / ' + fmtInt(d.national_registered_voters_female) : ''))
      + summaryTile('States covered', (d.states_covered||0)+' / '+(d.states_expected||0), '')
      + summaryTile('FCT coverage', fct.covered?fmtInt(fct.registered_voters):'Unavailable', esc(fct.state||'FCT Abuja'))
      + summaryTile('LGAs / wards / PUs covered', (d.lgas_covered||0)+' / '+(d.wards_covered||0)+' / '+(d.polling_units_covered||0), '')
      + summaryTile('Verified / pending / rejected', (d.verified_records||0)+' / '+(d.pending_records||0)+' / '+(d.rejected_records||0), '')
      + summaryTile('PU data coverage', (d.data_coverage_percent===null||d.data_coverage_percent===undefined)?'Unavailable':Number(d.data_coverage_percent).toFixed(2)+'%', (d.polling_units_covered||0)+' of '+(d.polling_units_total||0)+' polling units')
      + summaryTile('Reconciliation', '<span class="badge text-bg-'+badge+'">'+esc(String(rec.status||'not available').replace(/_/g,' '))+'</span>', 'PU rollup: '+fmtInt(rec.national_polling_unit_rollup)+' · conflicts: '+((rec.conflicts||[]).length) + ' · gender: ' + (rec.state_gender_totals_match_national === null || rec.state_gender_totals_match_national === undefined ? 'pending' : (rec.state_gender_totals_match_national ? 'matches' : 'mismatch')))
      + summaryTile('State records', (rec.national_state_records||0)+' / '+(rec.states_expected||0), 'sum: '+fmtInt(rec.sum_of_states_and_fct)+' · diff: '+(rec.difference_from_national===null||rec.difference_from_national===undefined?'pending':Number(rec.difference_from_national).toLocaleString())+' · duplicates: '+(rec.duplicate_current_records||0))
      + '</div>';
  } catch(e) {
    body.innerHTML='<div class="small text-danger">Could not load the INEC summary.</div>';
  }
}

function showLevel(entry) {
  document.getElementById('btnBack').classList.remove('d-none');
  var btn = ADD_BTN[entry.type];
  document.getElementById('levelButtons').innerHTML = addButton(btn[0], btn[1], btn[2], entry.id);
  document.getElementById('levelButtons').classList.remove('d-none');
  panel(TITLES[entry.type] + ' — ' + entry.name, entry.html || 'Loading…');
}

function drillInto(type, id, name) {
  var entry = { type: type, id: parseInt(id), name: name, html: null };
  stack.push(entry);
  updateExportLinks();
  showLevel(entry);
  loadChildren(entry);
}

function loadChildren(entry) {
  var url;
  if (entry.type === 'state') url = <?= json_encode(url('geography/states')) ?> + '/' + entry.id + '/lgas';
  else if (entry.type === 'lga') url = <?= json_encode(url('geography/lgas')) ?> + '/' + entry.id + '/wards';
  else url = <?= json_encode(url('geography/wards')) ?> + '/' + entry.id + '/polling-units';

  vts.get(url).then(function (res) {
    if (entry.type === 'ward') {
      entry.html = table(['Name', 'Code', 'INEC Reg. Voters / VTS record coverage'], res.data.map(function (p) {
        return '<tr><td class="fw-semibold">' + esc(p.name) + '</td><td><code>' + esc(p.code) + '</code></td>'
          + '<td class="text-end small inec-stat" data-scope="polling_unit" data-id="' + p.id + '"><span class="text-muted">Pending</span></td></tr>';
      }));
    } else {
      var childType = entry.type === 'state' ? 'lga' : 'ward';
      var header = entry.type === 'state'
        ? ['LGA', 'INEC Reg. Voters / VTS record coverage']
        : ['Ward', 'INEC Reg. Voters / VTS record coverage'];
      entry.html = table(header, res.data.map(function (x) {
        return '<tr class="cursor-pointer geo-drill" data-type="' + childType + '" data-id="' + x.id + '" data-name="' + esc(x.name) + '">'
          + '<td class="fw-semibold">' + esc(x.name) + '</td>'
          + '<td class="text-end small inec-stat" data-scope="' + childType + '" data-id="' + x.id + '"><span class="text-muted">Pending</span></td></tr>';
      }));
    }
    if (stack.length && stack[stack.length - 1] === entry) {
      panel(TITLES[entry.type] + ' — ' + entry.name, entry.html);
      var statScope = entry.type === 'state' ? 'lga' : (entry.type === 'lga' ? 'ward' : 'polling_unit');
      loadStatsForCells(statScope);
    }
  });
}

document.querySelectorAll('.geo-state').forEach(function (tr) {
  tr.addEventListener('click', function () {
    stack = [];
    drillInto('state', tr.dataset.id, tr.dataset.name);
  });
});

// Event delegation keeps dynamically rendered rows free of inline handlers.
document.getElementById('levelContent').addEventListener('click', function (ev) {
  var tr = ev.target.closest ? ev.target.closest('tr.geo-drill') : null;
  if (!tr) { return; }
  drillInto(tr.dataset.type, tr.dataset.id, tr.dataset.name);
});

// Back: step up one level instead of resetting to the state list.
document.getElementById('btnBack').addEventListener('click', function () {
  stack.pop();
  updateExportLinks();
  if (!stack.length) { backToStates(); return; }
  showLevel(stack[stack.length - 1]);
  if (!stack[stack.length - 1].html) loadChildren(stack[stack.length - 1]);
});

function openEntry(type, parentValue, parentField) {
  document.getElementById('entryType').value = type;
  document.getElementById('entryParent').value = parentValue;
  var titles = { lga: 'Add LGA', ward: 'Add Ward', polling_unit: 'Add Polling Unit' };
  document.getElementById('entryTitle').textContent = titles[type] || 'Add';
  document.getElementById('entryName').placeholder = (type === 'polling_unit' ? 'Polling unit name' : 'Name');
  document.getElementById('entryCode').parentElement.style.display = (type === 'lga' || type === 'ward') ? '' : 'none';
  new bootstrap.Modal(document.getElementById('entryModal')).show();
}

document.getElementById('stateForm').addEventListener('submit', function (ev) {
  ev.preventDefault();
  var fd = new FormData(this); fd.append('_token', csrf);
  vts.post(<?= json_encode(url('geography/states/save')) ?>, fd).then(function (res) {
    if (res.success) { window.vtsToast('success', res.message); setTimeout(function () { window.location.reload(); }, 700); }
    else { window.vtsToast('danger', res.message); }
  });
});

document.getElementById('entryForm').addEventListener('submit', function (ev) {
  ev.preventDefault();
  var type = document.getElementById('entryType').value;
  var parent = document.getElementById('entryParent').value;
  var fd = new FormData(this);
  fd.append('_token', csrf);
  var endpoints = { lga: 'lgas/save', ward: 'wards/save', polling_unit: 'polling-units/save' };
  if (type === 'lga') { fd.append('state_id', parent); fd.delete('parent_id'); }
  if (type === 'ward') { fd.append('lga_id', parent); fd.delete('parent_id'); }
  if (type === 'polling_unit') { fd.append('ward_id', parent); fd.delete('parent_id'); }
  vts.post(<?= json_encode(url('geography')) ?> + '/' + endpoints[type], fd).then(function (res) {
    if (res.success) { window.vtsToast('success', res.message); setTimeout(function () { window.location.reload(); }, 700); }
    else { window.vtsToast('danger', res.message); }
  });
});

var yearSelect = document.getElementById('inecYearSelect');
if (yearSelect) {
  yearSelect.addEventListener('change', function(){
    loadStateStats();
    loadSummary();
    if (stack.length) {
      var top = stack[stack.length - 1];
      loadStatsForCells(top.type === 'state' ? 'lga' : (top.type === 'lga' ? 'ward' : 'polling_unit'));
    }
  });
  vts.get(<?= json_encode(url('api/geography/inec/years')) ?>).then(function (res) {
    var years = (res && res.data) || [];
    yearSelect.innerHTML = years.length
      ? '<option value="">Select election year</option>' + years.map(function(y){ return '<option value="' + y + '">' + y + '</option>'; }).join('')
      : '<option value="">No verified data</option>';
    if (years.length) { yearSelect.value = String(years[0]); }
    loadStateStats();
    loadSummary();
  }).catch(function(){ loadStateStats(); loadSummary(); });
}
</script>
