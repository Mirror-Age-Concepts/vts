<?php
/** @var array $campaign @var array|null $supporter @var array $agents @var array $states
 *  @var array $lgas @var array $wards @var array $pus @var array $areas */
use Vts\Core\Csrf;

$isEdit = !empty($supporter);
$actionUrl = $isEdit ? url('supporters/' . $supporter['id'] . '/update') : url('supporters/create');
$s = $supporter ?? [];
?>
<div class="vts-card p-4 mw-900" >
  <?php if ($isEdit): ?>
    <div class="mb-3"><code><?= e($s['supporter_no']) ?></code></div>
  <?php else: ?>
    <div class="alert alert-info mb-3">A unique supporter ID will be generated automatically.</div>
  <?php endif; ?>

  <form id="supporterForm" method="post" action="<?= e($actionUrl) ?>">
    <?= Csrf::field() ?>
    <h5 class="form-section-title">Identification</h5>
    <div class="row g-3 mb-4">
      <div class="col-md-8">
        <label class="form-label">Full name *</label>
        <input type="text" class="form-control" name="full_name" required autocomplete="name" value="<?= e($s['full_name'] ?? ($prefillName ?? '')) ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label">Gender</label>
        <select class="form-select" name="gender">
          <option value="">—</option>
          <option value="M" <?= ($s['gender'] ?? '') === 'M' ? 'selected' : '' ?>>Male</option>
          <option value="F" <?= ($s['gender'] ?? '') === 'F' ? 'selected' : '' ?>>Female</option>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label">Phone</label>
        <input type="tel" class="form-control" name="phone" inputmode="tel" autocomplete="tel" value="<?= e($s['phone'] ?? ($prefillPhone ?? '')) ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label">Email</label>
        <input type="email" class="form-control" name="email" inputmode="email" autocomplete="email" value="<?= e($s['email'] ?? '') ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label">Date of birth</label>
        <input type="date" class="form-control" name="date_of_birth" autocomplete="bday" value="<?= e($s['date_of_birth'] ?? '') ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label">Campaign reference</label>
        <input type="text" class="form-control" name="reference" value="<?= e($s['reference'] ?? '') ?>">
      </div>
    </div>

    <h5 class="form-section-title">Geographic information</h5>
    <div class="row g-3 mb-4">
      <div class="col-md-3">
        <label class="form-label">State</label>
        <select name="state_id" class="form-select" id="supState">
          <option value="">—</option>
          <?php foreach ($states as $st): ?>
            <option value="<?= (int)$st['id'] ?>" <?= (int)($s['state_id'] ?? 0) === (int)$st['id'] ? 'selected' : '' ?>><?= e($st['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label">LGA</label>
        <select name="lga_id" class="form-select" id="supLga">
          <option value="">—</option>
          <?php foreach ($lgas as $l): ?>
            <option value="<?= (int)$l['id'] ?>" <?= (int)($s['lga_id'] ?? 0) === (int)$l['id'] ? 'selected' : '' ?>><?= e($l['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label">Ward</label>
        <select name="ward_id" class="form-select" id="supWard">
          <option value="">—</option>
          <?php foreach ($wards as $w): ?>
            <option value="<?= (int)$w['id'] ?>" <?= (int)($s['ward_id'] ?? 0) === (int)$w['id'] ? 'selected' : '' ?>><?= e($w['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label">Polling unit</label>
        <select name="polling_unit_id" class="form-select" id="supPu">
          <option value="">—</option>
          <?php foreach ($pus as $p): ?>
            <option value="<?= (int)$p['id'] ?>" <?= (int)($s['polling_unit_id'] ?? 0) === (int)$p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?> (<?= e($p['code']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label">Campaign area</label>
        <select class="form-select" name="constituency_id" id="supArea">
          <option value="">—</option>
        </select>
        <textarea class="form-control mt-1 d-none" name="campaign_area_name" id="supAreaCustom" rows="1" placeholder="Type campaign area (e.g. Senatorial District / Federal Constituency)"></textarea>
        <div class="form-text small d-none" id="supAreaHint">No INEC constituency data for this state — type it manually.</div>
      </div>
      <div class="col-md-8">
        <label class="form-label">Address</label>
        <input type="text" class="form-control" name="address" value="<?= e($s['address'] ?? '') ?>">
      </div>
    </div>

    <h5 class="form-section-title">Campaign information</h5>
    <div class="row g-3 mb-4">
      <div class="col-md-4">
        <label class="form-label">Assigned agent</label>
        <select class="form-select" name="assigned_agent_id">
          <option value="">—</option>
          <?php foreach ($agents as $a): ?>
            <option value="<?= (int)$a['id'] ?>" <?= (int)($s['assigned_agent_id'] ?? 0) === (int)$a['id'] ? 'selected' : '' ?>><?= e($a['full_name']) ?> (<?= e($a['agent_code']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label">Communication preference</label>
        <select class="form-select" name="communication_pref">
          <option value="">—</option>
          <?php foreach (['sms', 'whatsapp', 'email', 'call', 'none'] as $cp): ?>
            <option value="<?= e($cp) ?>" <?= ($s['communication_pref'] ?? '') === $cp ? 'selected' : '' ?>><?= e(ucfirst($cp)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label">Support level</label>
        <select class="form-select" name="support_level">
          <option value="">—</option>
          <?php foreach (['strong', 'leaning', 'neutral', 'undecided', 'opposed'] as $sl): ?>
            <option value="<?= e($sl) ?>" <?= ($s['support_level'] ?? '') === $sl ? 'selected' : '' ?>><?= e(ucfirst($sl)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-12">
        <div class="form-check">
          <input class="form-check-input" type="checkbox" name="consent_given" value="1" id="consent" <?= !empty($s['consent_given']) ? 'checked' : '' ?>>
          <label class="form-check-label" for="consent">Consent / lawful basis recorded</label>
        </div>
      </div>
      <div class="col-12">
        <label class="form-label">Notes</label>
        <textarea class="form-control" name="notes" rows="3"><?= e($s['notes'] ?? '') ?></textarea>
      </div>
    </div>

    <div id="formError" class="alert alert-danger d-none" role="alert" aria-live="assertive"></div>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Save changes' : 'Register supporter' ?></button>
      <a href="<?= e(url('supporters')) ?>" class="btn btn-outline-secondary">Cancel</a>
    </div>
  </form>
</div>

<script>
var stateId = <?= json_encode((int)($s['state_id'] ?? 0)) ?>;
var lgaId = <?= json_encode((int)($s['lga_id'] ?? 0)) ?>;
var wardId = <?= json_encode((int)($s['ward_id'] ?? 0)) ?>;
var currentArea = <?= json_encode(trim((string)($currentArea ?? ''))) ?>;

function loadSel(sel, url, current, label) {
  return fetch(url, { credentials:'same-origin', headers: {'X-Requested-With':'XMLHttpRequest'} }).then(function (r) { return r.json(); }).then(function (res) {
    sel.innerHTML = '<option value="">' + label + '</option>';
    res.data.forEach(function (x) {
      var o = document.createElement('option');
      o.value = x.id; o.textContent = x.name;
      if (x.id === current) o.selected = true;
      sel.appendChild(o);
    });
  });
}

var stateSel = document.getElementById('supState');
var lgaSel = document.getElementById('supLga');
var wardSel = document.getElementById('supWard');
var puSel = document.getElementById('supPu');
var areaSel = document.getElementById('supArea');
var areaCustom = document.getElementById('supAreaCustom');
var areaHint = document.getElementById('supAreaHint');

function syncAreaInput() {
  var custom = areaSel.value === 'custom';
  areaCustom.classList.toggle('d-none', !custom);
  if (custom) {
    areaCustom.focus();
  } else {
    areaCustom.value = '';
  }
}

function chainLgas() {
  lgaSel.innerHTML = '<option value="">—</option>';
  wardSel.innerHTML = '<option value="">—</option>';
  puSel.innerHTML = '<option value="">—</option>';
  if (!stateSel.value) return;
  loadSel(lgaSel, <?= json_encode(url('geography/states')) ?> + '/' + stateSel.value + '/lgas', lgaId, '—').then(function () {
    if (lgaId) chainWards();
  });
  loadAreas();
}
function loadAreas() {
  areaSel.innerHTML = '<option value="">Loading…</option>';
  areaCustom.classList.add('d-none');
  areaHint.classList.add('d-none');
  areaCustom.value = '';
  if (!stateSel.value) {
    areaSel.innerHTML = '<option value="">—</option>';
    areaHint.classList.remove('d-none');
    return;
  }
  fetch(<?= json_encode(url('geography/states')) ?> + '/' + stateSel.value + '/constituencies', { credentials:'same-origin', headers: {'X-Requested-With':'XMLHttpRequest'} })
    .then(function (r) { return r.json(); }).then(function (res) {
      if (!res.data || !res.data.length) {
        areaSel.innerHTML = '<option value="">—</option><option value="custom">— Type manually —</option>';
        areaHint.classList.remove('d-none');
        return;
      }
      var html = '<option value="">— Select constituency —</option>';
      var matched = false;
      var sen = res.data.filter(function (x) { return x.type === 'senatorial'; });
      var fed = res.data.filter(function (x) { return x.type === 'house_of_rep'; });
      if (sen.length) {
        html += '<option disabled>— Senatorial district —</option>';
        sen.forEach(function (x) {
          if (x.name === currentArea) { matched = true; }
          html += '<option value="' + x.id + '"' + (x.name === currentArea ? ' selected' : '') + '>' + x.name + '</option>';
        });
      }
      if (fed.length) {
        html += '<option disabled>— Federal constituency —</option>';
        fed.forEach(function (x) {
          if (x.name === currentArea) { matched = true; }
          html += '<option value="' + x.id + '"' + (x.name === currentArea ? ' selected' : '') + '>' + x.name + '</option>';
        });
      }
      var sta = res.data.filter(function (x) { return x.type === 'state'; });
      if (sta.length) {
        html += '<option disabled>— State constituency —</option>';
        sta.forEach(function (x) {
          if (x.name === currentArea) { matched = true; }
          html += '<option value="' + x.id + '"' + (x.name === currentArea ? ' selected' : '') + '>' + x.name + '</option>';
        });
      }
      if (currentArea && !matched) {
        html += '<option value="custom" selected>— Type manually —</option>';
      } else {
        html += '<option value="custom">— Type manually —</option>';
      }
      areaSel.innerHTML = html;
      syncAreaInput();
    });
}
function chainWards() {
  wardSel.innerHTML = '<option value="">—</option>';
  puSel.innerHTML = '<option value="">—</option>';
  if (!lgaSel.value) return;
  loadSel(wardSel, <?= json_encode(url('geography/lgas')) ?> + '/' + lgaSel.value + '/wards', wardId, '—').then(function () {
    if (wardId) chainPus();
  });
}
function chainPus() {
  puSel.innerHTML = '<option value="">—</option>';
  if (!wardSel.value) return;
  loadSel(puSel, <?= json_encode(url('geography/wards')) ?> + '/' + wardSel.value + '/polling-units', 0, '—');
}
stateSel.addEventListener('change', function () { lgaId = 0; wardId = 0; chainLgas(); });
lgaSel.addEventListener('change', function () { wardId = 0; chainWards(); });
wardSel.addEventListener('change', chainPus);
areaSel.addEventListener('change', syncAreaInput);
chainLgas();

document.getElementById('supporterForm').addEventListener('submit', function (ev) {
  ev.preventDefault();
  var btn = ev.target.querySelector('button[type=submit]');
  var err = document.getElementById('formError');
  err.classList.add('d-none'); btn.disabled = true;
  fetch(this.action, { method:'POST', body:new URLSearchParams(new FormData(this)), credentials:'same-origin', headers:{'X-Requested-With':'XMLHttpRequest'} })
    .then(function (r) { return r.json(); }).then(function (res) {
      if (res.success) {
        window.vtsToast('success', res.message + (res.data.supporter_no ? ' — ID: ' + res.data.supporter_no : ''));
        setTimeout(function () { window.location.href = res.data.id ? <?= json_encode(url('supporters')) ?> + '/' + res.data.id : <?= json_encode(url('supporters')) ?>; }, 900);
      } else {
        err.textContent = res.message || 'Validation failed.';
        err.classList.remove('d-none'); btn.disabled = false;
      }
    });
});
</script>
