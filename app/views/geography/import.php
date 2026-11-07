<?php
/** @var string $type @var string $pageTitle */
use Vts\Core\Csrf;
?>
<div class="vts-card p-4 mw-760" >
  <h5 class="mb-3">Import geographic dataset</h5>
  <p class="text-muted small">
    Upload an approved CSV dataset. Supported types: <strong>LGA</strong>, <strong>Ward</strong> and
    <strong>Polling Unit</strong>. Required columns are listed for each type.
  </p>

  <div class="mb-4">
    <div class="row g-2">
      <div class="col-md-6">
        <div class="form-check vts-card p-3">
          <input class="form-check-input" type="radio" name="type" value="lga" id="tLga" checked>
          <label class="form-check-label" for="tLga"><strong>LGA import</strong></label>
          <div class="small text-muted">Columns: <code>state, lga</code> (optional <code>code</code>)</div>
        </div>
      </div>
      <div class="col-md-6">
        <div class="form-check vts-card p-3">
          <input class="form-check-input" type="radio" name="type" value="ward" id="tWard">
          <label class="form-check-label" for="tWard"><strong>Ward import</strong></label>
          <div class="small text-muted">Columns: <code>lga, ward</code> (optional <code>code</code>)</div>
        </div>
      </div>
      <div class="col-md-12">
        <div class="form-check vts-card p-3">
          <input class="form-check-input" type="radio" name="type" value="polling_unit" id="tPu">
          <label class="form-check-label" for="tPu"><strong>Polling Unit import</strong></label>
          <div class="small text-muted">Columns: <code>ward, name, code</code> (optional <code>latitude, longitude</code>)</div>
        </div>
      </div>
    </div>
  </div>

  <form id="importForm" enctype="multipart/form-data">
    <?= Csrf::field() ?>
    <div class="mb-3">
      <input type="file" class="form-control" name="file" accept=".csv,text/csv" required>
    </div>
    <div id="result" class="alert d-none"></div>
    <button class="btn btn-primary" type="submit">Upload &amp; import</button>
  </form>
</div>

<script>
  document.getElementById('importForm').addEventListener('submit', function (ev) {
    ev.preventDefault();
    var btn = ev.target.querySelector('button[type=submit]');
    var res = document.getElementById('result');
    btn.disabled = true; btn.textContent = 'Importing…';
    var fd = new FormData(this);
    fd.append('type', document.querySelector('input[name=type]:checked').value);
    fetch(<?= json_encode(url('geography/import')) ?>, { method:'POST', body:fd, credentials:'same-origin', headers:{'X-Requested-With':'XMLHttpRequest'} })
      .then(function (r) { return r.json(); }).then(function (data) {
        res.classList.remove('d-none');
        if (data.success) {
          res.className = 'alert alert-success';
          res.textContent = data.message + ' — ' + data.data.successful + ' imported, ' + data.data.duplicates + ' duplicates, ' + data.data.failed + ' failed.';
          btn.disabled = true; btn.textContent = 'Done';
        } else {
          res.className = 'alert alert-danger';
          res.textContent = data.message || 'Import failed.';
          btn.disabled = false; btn.textContent = 'Upload & import';
        }
      }).catch(function () {
        res.className = 'alert alert-danger';
        res.textContent = 'Upload failed.';
        btn.disabled = false; btn.textContent = 'Upload & import';
      });
  });
</script>
