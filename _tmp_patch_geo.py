from pathlib import Path
p=Path(r'C:\xampp\htdocs\vts\app\views\geography\index.php')
s=p.read_text(encoding='utf-8')
old = """function showLevel(entry) {
  document.getElementById('btnBack').classList.remove('d-none');
  var btn = ADD_BTN[entry.type];
  document.getElementById('levelButtons').innerHTML = addButton(btn[0], btn[1], btn[2], entry.id);
  document.getElementById('levelButtons').classList.remove('d-none');
  panel(TITLES[entry.type] + ' �?" ' + entry.name, entry.html || 'Loading�?�');
}"""
new = """function selectedYear() { var el=document.getElementById('inecYearSelect'); return el && el.value ? parseInt(el.value,10) : 0; }
function fmtVoters(v){ return (v===null||v===undefined||v==='') ? '<span class="text-muted">Pending verification</span>' : Number(v).toLocaleString(); }
function statBadge(status){ if(status==='verified') return '<span class="badge text-bg-success">Verified</span>'; if(status==='pending_verification') return '<span class="badge text-bg-warning">Pending</span>'; if(status==='no_data') return '<span class="badge text-bg-secondary">No data</span>'; return '<span class="badge text-bg-secondary">'+esc(status||'Pending')+'</span>'; }
async function loadScopeStat(scope, id){
  var y = selectedYear(); if(!y) return {status:'no_data', registered_voters:null};
  var res = await vts.get(<?= json_encode(url('api/geography/stats')) ?> + '/' + (scope==='polling_unit'?'polling-unit':scope) + '/' + id + '?election_year=' + encodeURIComponent(y));
  return res && res.data ? res.data : {status:'no_data', registered_voters:null};
}
async function loadStateStats(){
  var cells = Array.prototype.slice.call(document.querySelectorAll('.inec-stat[data-scope="state"]'));
  if(!selectedYear()){ cells.forEach(function(c){ c.innerHTML='<span class="text-muted">Pending</span>'; }); return; }
  await Promise.all(cells.map(async function(cell){
    try { var d = await loadScopeStat('state', cell.dataset.id); cell.innerHTML = fmtVoters(d.registered_voters) + '<div>'+statBadge(d.status)+'</div>'; }
    catch(e){ cell.innerHTML='<span class="text-muted">Pending</span>'; }
  }));
}
function showLevel(entry) {
  document.getElementById('btnBack').classList.remove('d-none');
  var btn = ADD_BTN[entry.type];
  document.getElementById('levelButtons').innerHTML = addButton(btn[0], btn[1], btn[2], entry.id);
  document.getElementById('levelButtons').classList.remove('d-none');
  panel(TITLES[entry.type] + ' �?" ' + entry.name, entry.html || 'Loading�?�');
}"""
if old not in s:
    raise SystemExit('NOTFOUND')
p.write_text(s.replace(old,new), encoding='utf-8')
print('ok')
