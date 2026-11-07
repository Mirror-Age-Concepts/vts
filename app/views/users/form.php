<?php
/** @var array|null $user @var array $roles @var array $states @var int|null $userRoleId @var array|null $geo */
use Vts\Core\Csrf;
use Vts\Core\Request;

$isEdit = !empty($user);
$actionUrl = $isEdit ? url('users/' . $user['id'] . '/update') : url('users/create');
$stateId = (int)($geo['state_id'] ?? Request::input('state_id', 0));
?>
<div class="vts-card p-4 mw-820" >
  <form id="userForm" method="post" action="<?= e($actionUrl) ?>">
    <?= Csrf::field() ?>
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label">First name *</label>
        <input type="text" class="form-control" name="first_name" required value="<?= e($user['first_name'] ?? '') ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label">Last name *</label>
        <input type="text" class="form-control" name="last_name" required value="<?= e($user['last_name'] ?? '') ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label">Email *</label>
        <input type="email" class="form-control" name="email" required value="<?= e($user['email'] ?? '') ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label">Phone</label>
        <input type="text" class="form-control" name="phone" value="<?= e($user['phone'] ?? '') ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label">Role *</label>
        <select name="role_id" class="form-select" required>
          <option value="">Select role</option>
          <?php foreach ($roles as $r): ?>
            <option value="<?= (int)$r['id'] ?>" <?= ($userRoleId ?? null) === (int)$r['id'] ? 'selected' : '' ?>>
              <?= e($r['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label">Status</label>
        <select name="status" class="form-select" disabled>
          <option value="1" <?= !$isEdit || (int)$user['status'] === 1 ? 'selected' : '' ?>>Active</option>
          <option value="0" <?= $isEdit && (int)$user['status'] === 0 ? 'selected' : '' ?>>Inactive</option>
        </select>
        <div class="form-text">Activation is managed on the user's profile page.</div>
      </div>
      <?php if (!$isEdit): ?>
      <div class="col-md-6">
        <label class="form-label">Temporary password *</label>
        <input type="password" class="form-control" name="password" required minlength="8" autocomplete="new-password">
      </div>
      <div class="col-md-6">
        <label class="form-label">Confirm password *</label>
        <input type="password" class="form-label form-control" name="password_confirmation" required minlength="8" autocomplete="new-password">
      </div>
      <?php endif; ?>
    </div>

    <h6 class="mt-4 mb-2 text-uppercase small text-muted">Geographic responsibility</h6>
    <div class="row g-3">
      <div class="col-md-4">
        <label class="form-label">State</label>
        <select name="state_id" id="geoState" class="form-select">
          <option value="">— None —</option>
          <?php foreach ($states as $st): ?>
            <option value="<?= (int)$st['id'] ?>" <?= $stateId === (int)$st['id'] ? 'selected' : '' ?>><?= e($st['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label">LGA</label>
        <select name="lga_id" id="geoLga" class="form-select"><option value="">—</option></select>
      </div>
      <div class="col-md-4">
        <label class="form-label">Ward</label>
        <select name="ward_id" id="geoWard" class="form-select"><option value="">—</option></select>
      </div>
    </div>

    <div id="formError" class="alert alert-danger d-none mt-3"></div>
    <div class="mt-4 d-flex gap-2">
      <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Save changes' : 'Create user' ?></button>
      <a href="<?= e(url('users')) ?>" class="btn btn-outline-secondary">Cancel</a>
    </div>
  </form>
</div>

<script>
var geoState = document.getElementById('geoState');
var stateId = <?= json_encode($stateId) ?>;
var lgaId = <?= json_encode((int)($geo['lga_id'] ?? 0)) ?>;
var wardId = <?= json_encode((int)($geo['ward_id'] ?? 0)) ?>;

function loadLgas() {
  var sel = document.getElementById('geoLga');
  sel.innerHTML = '<option value="">—</option>';
  if (!geoState.value) return;
  fetch('<?= e(url('geography/states')) ?>/' + geoState.value + '/lgas', { credentials:'same-origin', headers: {'X-Requested-With':'XMLHttpRequest'} })
    .then(function (r) { return r.json(); }).then(function (res) {
      res.data.forEach(function (l) {
        var o = document.createElement('option');
        o.value = l.id; o.textContent = l.name;
        if (l.id === lgaId) o.selected = true;
        sel.appendChild(o);
      });
      if (lgaId) loadWards();
    });
}
function loadWards() {
  var sel = document.getElementById('geoWard');
  var lga = document.getElementById('geoLga');
  sel.innerHTML = '<option value="">—</option>';
  if (!lga.value) return;
  fetch('<?= e(url('geography/lgas')) ?>/' + lga.value + '/wards', { credentials:'same-origin', headers: {'X-Requested-With':'XMLHttpRequest'} })
    .then(function (r) { return r.json(); }).then(function (res) {
      res.data.forEach(function (w) {
        var o = document.createElement('option');
        o.value = w.id; o.textContent = w.name;
        if (w.id === wardId) o.selected = true;
        sel.appendChild(o);
      });
    });
}
geoState.addEventListener('change', function () { lgaId = 0; wardId = 0; loadLgas(); });
document.getElementById('geoLga').addEventListener('change', function () { wardId = 0; loadWards(); });
loadLgas();

document.getElementById('userForm').addEventListener('submit', function (ev) {
  ev.preventDefault();
  var btn = ev.target.querySelector('button[type=submit]');
  var err = document.getElementById('formError');
  err.classList.add('d-none');
  btn.disabled = true;
  fetch(this.action, { method:'POST', body:new URLSearchParams(new FormData(this)), credentials:'same-origin', headers:{'X-Requested-With':'XMLHttpRequest'} })
    .then(function (r) { return r.json(); }).then(function (res) {
      if (res.success) {
        window.vtsToast('success', res.message);
        setTimeout(function () { window.location.href = <?= json_encode(url('users')) ?>; }, 900);
      } else {
        err.textContent = res.message || 'Validation failed.';
        err.classList.remove('d-none');
        btn.disabled = false;
      }
    });
});
</script>
