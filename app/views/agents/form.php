<?php
/** @var array $campaign @var array $campaigns @var array|null $agent @var array $states @var array $areas */
use Vts\Core\Csrf;

$isEdit = !empty($agent);
$actionUrl = $isEdit ? url('agents/' . $agent['id'] . '/update') : url('agents/create');
$a = $agent ?? [];
?>
<div class="vts-card p-4 mw-760" >
  <?php if ($isEdit): ?><div class="mb-3"><code><?= e($a['agent_code']) ?></code></div>
  <?php else: ?><div class="alert alert-info mb-3">An agent code will be generated automatically.</div><?php endif; ?>

  <form id="agentForm" method="post" action="<?= e($actionUrl) ?>">
    <?= Csrf::field() ?>
    <h5 class="form-section-title">Agent details</h5>
    <div class="row g-3">
      <div class="col-md-8">
        <label class="form-label">Full name *</label>
        <input type="text" class="form-control" name="full_name" required autocomplete="name" value="<?= e($a['full_name'] ?? '') ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label">Phone *</label>
        <input type="tel" class="form-control" name="phone" required inputmode="tel" autocomplete="tel" value="<?= e($a['phone'] ?? '') ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label">Email</label>
        <input type="email" class="form-control" name="email" inputmode="email" autocomplete="email" value="<?= e($a['email'] ?? '') ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label">Campaign *</label>
        <?php if ($isEdit): ?>
          <input type="text" class="form-control" value="<?= e($campaign['name'] ?? '') ?>" disabled>
        <?php else: ?>
          <select class="form-select" name="campaign_id" required>
            <?php foreach ($campaigns as $cp): ?>
              <option value="<?= (int)$cp['id'] ?>" <?= (int)$cp['is_primary'] === 1 ? 'selected' : '' ?>>
                <?= e($cp['name']) ?> (<?= e(ucfirst($cp['election_type'])) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        <?php endif; ?>
      </div>
      <?php if (!$isEdit): ?>
      <div class="col-12">
        <div class="form-check">
          <input class="form-check-input" type="checkbox" name="create_account" value="1" id="createAcct">
          <label class="form-check-label" for="createAcct">Also create a login account (requires email above)</label>
        </div>
      </div>
      <?php endif; ?>
    </div>
    <div id="formError" class="alert alert-danger d-none mt-3" role="alert" aria-live="assertive"></div>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Save changes' : 'Register agent' ?></button>
      <a href="<?= e(url('agents')) ?>" class="btn btn-outline-secondary">Cancel</a>
    </div>
  </form>
</div>
<script>
  document.getElementById('agentForm').addEventListener('submit', function (ev) {
    ev.preventDefault();
    var btn = ev.target.querySelector('button[type=submit]');
    var err = document.getElementById('formError');
    err.classList.add('d-none'); btn.disabled = true;
    fetch(this.action, { method:'POST', body:new URLSearchParams(new FormData(this)), credentials:'same-origin', headers:{'X-Requested-With':'XMLHttpRequest'} })
      .then(function (r) { return r.json(); }).then(function (res) {
        if (res.success) {
          var msg = res.message;
          if (res.data.temp_password) { msg += ' Login: ' + res.data.login + ' / Temp password: ' + res.data.temp_password; }
          window.vtsToast('success', msg);
          setTimeout(function () { window.location.href = <?= json_encode(url('agents')) ?> + '/' + res.data.id; }, 900);
        } else {
          err.textContent = res.message || 'Validation failed.';
          err.classList.remove('d-none'); btn.disabled = false;
        }
      });
  });
</script>
