<?php
/** @var array|null $campaign @var array $aspirants @var array $positions */
use Vts\Core\Csrf;

$isEdit = !empty($campaign);
$actionUrl = $isEdit ? url('campaigns/' . $campaign['id'] . '/update') : url('campaigns/create');
?>
<div class="vts-card p-4 mw-760" >
  <form id="campaignForm" method="post" action="<?= e($actionUrl) ?>">
    <?= Csrf::field() ?>
    <h5 class="form-section-title">Campaign details</h5>
    <div class="row g-3">
      <div class="col-md-8">
        <label class="form-label">Campaign name *</label>
        <input type="text" class="form-control" name="name" required value="<?= e($campaign['name'] ?? '') ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label">Election type *</label>
        <select class="form-select" name="election_type">
          <?php foreach (['general', 'by-election', 'primary', 'local'] as $t): ?>
            <option value="<?= e($t) ?>" <?= ($campaign['election_type'] ?? 'general') === $t ? 'selected' : '' ?>><?= e(ucfirst($t)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label">Position contested *</label>
        <select class="form-select" name="position" required>
          <option value="">— Select position —</option>
          <?php
          $levels = ['federal' => 'Federal', 'state' => 'State', 'local' => 'Local'];
          $curPosition = $campaign['position'] ?? '';
          $knownPositions = array_column($positions, 'name');
          if ($curPosition !== '' && !in_array($curPosition, $knownPositions, true)):
              ?>
            <option value="<?= e($curPosition) ?>" selected><?= e($curPosition) ?></option>
          <?php
          endif;
          foreach ($levels as $lvl => $label):
              $opts = array_values(array_filter($positions, fn($p) => $p['level'] === $lvl));
              if (!$opts) continue;
          ?>
            <optgroup label="<?= e($label) ?>">
              <?php foreach ($opts as $p): ?>
                <option value="<?= e($p['name']) ?>" <?= $curPosition === $p['name'] ? 'selected' : '' ?>><?= e($p['name']) ?></option>
              <?php endforeach; ?>
            </optgroup>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label">Aspirant</label>
        <select class="form-select" name="aspirant_id">
          <option value="">— None —</option>
          <?php foreach ($aspirants as $a): ?>
            <option value="<?= (int)$a['id'] ?>" <?= (int)($campaign['aspirant_id'] ?? 0) === (int)$a['id'] ? 'selected' : '' ?>><?= e($a['full_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label">Start date *</label>
        <input type="date" class="form-control" name="start_date" required value="<?= e($campaign['start_date'] ?? date('Y-m-d')) ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label">End date</label>
        <input type="date" class="form-control" name="end_date" value="<?= e($campaign['end_date'] ?? '') ?>">
      </div>
      <div class="col-12">
        <label class="form-label">Description</label>
        <textarea class="form-control" name="description" rows="3"><?= e($campaign['description'] ?? '') ?></textarea>
      </div>
    </div>
    <div id="formError" class="alert alert-danger d-none mt-3" role="alert" aria-live="assertive"></div>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Save changes' : 'Create campaign' ?></button>
      <a href="<?= e(url('campaigns')) ?>" class="btn btn-outline-secondary">Cancel</a>
    </div>
  </form>
</div>
<script>
  document.getElementById('campaignForm').addEventListener('submit', function (ev) {
    ev.preventDefault();
    var btn = ev.target.querySelector('button[type=submit]');
    var err = document.getElementById('formError');
    err.classList.add('d-none'); btn.disabled = true;
    fetch(this.action, { method:'POST', body:new URLSearchParams(new FormData(this)), credentials:'same-origin', headers:{'X-Requested-With':'XMLHttpRequest'} })
      .then(function (r) { return r.json(); }).then(function (res) {
        if (res.success) { window.vtsToast('success', res.message); setTimeout(function () { window.location.href = <?= json_encode(url('campaigns')) ?>; }, 700); }
        else { err.textContent = res.message; err.classList.remove('d-none'); btn.disabled = false; }
      });
  });
</script>
