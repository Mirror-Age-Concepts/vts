<?php /** @var string $pageTitle */ ?>
<?= \Vts\Core\Csrf::field() ?>
<div class="d-flex justify-content-end mb-3">
  <a href="<?= e(url('imports')) ?>" class="btn btn-outline-secondary btn-sm">Import history</a>
</div>
<div class="vts-card p-4 mw-760" >
  <h5 class="mb-3">Import supporter data</h5>
  <p class="text-muted small">
    Upload a CSV file. Recognized columns: <code>full_name</code> (or <code>name</code>), <code>phone</code>,
    <code>email</code>, <code>gender</code>, <code>lga</code>, <code>ward</code>, <code>polling_unit</code>,
    <code>address</code>, <code>support_level</code>, <code>communication_pref</code>, <code>consent</code>,
    <code>registration_date</code>. Records are validated and duplicates skipped.
  </p>
  <form id="importForm" enctype="multipart/form-data">
    <?= \Vts\Core\Csrf::field() ?>
    <div class="mb-3">
      <label class="form-label">Data source (optional)</label>
      <input type="text" class="form-control" name="data_source" placeholder="e.g. March rally sign-up sheet">
    </div>
    <div class="mb-3">
      <label class="form-label">CSV file *</label>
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
    fetch(<?= json_encode(url('supporters/import')) ?>, { method:'POST', body:new FormData(this), credentials:'same-origin', headers:{'X-Requested-With':'XMLHttpRequest'} })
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
      });
  });
</script>
