<?php
/** @var array $campaign @var array $supporters @var array $agents @var int $preselectedSupporter @var array $types @var array $outcomes */
use Vts\Core\Csrf;
?>
<div class="vts-card p-4 mw-820" >
  <form id="canvassForm" method="post" action="<?= e(url('canvassing/create')) ?>">
    <?= Csrf::field() ?>
    <h5 class="form-section-title">Contact &amp; timing</h5>
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label">Supporter</label>
        <select class="form-select" name="supporter_id">
          <option value="">— Select (optional) —</option>
          <?php foreach ($supporters as $sp): ?>
            <option value="<?= (int)$sp['id'] ?>" <?= $preselectedSupporter === (int)$sp['id'] ? 'selected' : '' ?>><?= e($sp['full_name']) ?> (<?= e($sp['supporter_no']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label">Agent</label>
        <select class="form-select" name="agent_id">
          <option value="">— Select (optional) —</option>
          <?php foreach ($agents as $ag): ?>
            <option value="<?= (int)$ag['id'] ?>"><?= e($ag['full_name']) ?> (<?= e($ag['agent_code']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label">Activity date *</label>
        <input type="datetime-local" class="form-control" name="activity_date" required value="<?= date('Y-m-d\TH:i') ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label">Activity type *</label>
        <select class="form-select" name="activity_type" required>
          <?php foreach ($types as $t): ?><option value="<?= e($t) ?>"><?= e(str_replace('_', ' ', ucfirst($t))) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label">Outcome *</label>
        <select class="form-select" name="outcome" required id="cOutcome">
          <?php foreach ($outcomes as $o): ?><option value="<?= e($o) ?>"><?= e(str_replace('_', ' ', ucfirst($o))) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label">Outcome detail</label>
        <input type="text" class="form-control" name="outcome_detail">
      </div>
      <div class="col-12"><hr class="my-1"></div>
      <div class="col-md-6">
        <label class="form-label">GPS location <span class="small text-muted fw-normal">(auto-detected)</span></label>
        <div class="input-group">
          <input type="text" class="form-control" name="location_lat" placeholder="Latitude" aria-label="Latitude" readonly>
          <input type="text" class="form-control" name="location_lng" placeholder="Longitude" aria-label="Longitude" readonly>
          <button class="btn btn-outline-secondary" type="button" id="geoBtn" title="Re-detect location" aria-label="Re-detect location">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 21s-7-5.1-7-11a7 7 0 0 1 14 0c0 5.9-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
          </button>
        </div>
        <div class="form-text">Captured from the device to verify field location.</div>
      </div>
      <div class="col-md-6">
        <label class="form-label">Follow-up</label>
        <div class="form-check mt-2">
          <input class="form-check-input" type="checkbox" name="follow_up_required" value="1" id="fuReq">
          <label class="form-check-label" for="fuReq">Follow-up required (creates a follow-up task)</label>
        </div>
      </div>
      <div class="col-12">
        <label class="form-label">Notes</label>
        <textarea class="form-control" name="notes" rows="3"></textarea>
      </div>
    </div>

    <div class="form-actions">
      <button class="btn btn-primary" type="submit" id="saveBtn">Save activity</button>
      <a href="<?= e(url('canvassing')) ?>" class="btn btn-outline-secondary">Cancel</a>
    </div>
  </form>
</div>
<script>
  function vtsFillGeo() {
    if (!navigator.geolocation) { window.vtsToast('warning', 'Geolocation not available'); return; }
    navigator.geolocation.getCurrentPosition(function (pos) {
      document.querySelector('input[name=location_lat]').value = pos.coords.latitude.toFixed(7);
      document.querySelector('input[name=location_lng]').value = pos.coords.longitude.toFixed(7);
      window.vtsToast('success', 'Location detected');
    }, function () { window.vtsToast('danger', 'Unable to get location'); });
  }
  document.getElementById('geoBtn').addEventListener('click', vtsFillGeo);
  vtsFillGeo();
  document.getElementById('canvassForm').addEventListener('submit', function (ev) {
    ev.preventDefault();
    var btn = document.getElementById('saveBtn');
    btn.disabled = true;
    fetch(this.action, { method:'POST', body:new URLSearchParams(new FormData(this)), credentials:'same-origin', headers:{'X-Requested-With':'XMLHttpRequest'} })
      .then(function (r) { return r.json(); }).then(function (res) {
        if (res.success) {
          window.vtsToast('success', res.message);
          setTimeout(function () { window.location.href = <?= json_encode(url('canvassing')) ?> + '/' + res.data.id; }, 800);
        } else { window.vtsToast('danger', res.message); btn.disabled = false; }
      });
  });
</script>
