<?php
/** @var array $states */
use Vts\Core\Auth;
use Vts\Core\Csrf;

$canEdit = Auth::hasRole('super_admin', 'campaign_director', 'data_manager');
?>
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
          <thead><tr><th scope="col">State</th><th scope="col" class="text-center">LGAs</th><th scope="col" class="text-center">Contacts</th></tr></thead>
          <tbody>
          <?php foreach ($states as $st): ?>
            <tr class="cursor-pointer geo-state" data-id="<?= (int)$st['id'] ?>" data-name="<?= e($st['name']) ?>">
              <td class="fw-semibold"><?= e($st['name']) ?> <small class="text-muted">(<?= e($st['code']) ?>)</small></td>
              <td class="text-center"><?= number_format($st['lga_count']) ?></td>
              <td class="text-center"><?= number_format($st['supporter_count']) ?></td>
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
      entry.html = table(['Name', 'Code'], res.data.map(function (p) {
        return '<tr><td class="fw-semibold">' + esc(p.name) + '</td><td><code>' + esc(p.code) + '</code></td></tr>';
      }));
    } else {
      var childType = entry.type === 'state' ? 'lga' : 'ward';
      var header = entry.type === 'state' ? ['LGA'] : ['Ward'];
      entry.html = table(header, res.data.map(function (x) {
        return '<tr class="cursor-pointer geo-drill" data-type="' + childType + '" data-id="' + x.id + '" data-name="' + esc(x.name) + '"><td class="fw-semibold">' + esc(x.name) + '</td></tr>';
      }));
    }
    if (stack.length && stack[stack.length - 1] === entry) {
      panel(TITLES[entry.type] + ' — ' + entry.name, entry.html);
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
</script>
