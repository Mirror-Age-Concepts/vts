<?php
/** @var array|null $campaign @var array $import @var array $pagination @var array $resultCounts @var string $resultFilter */
$rows = $pagination['rows'];
$resultBadge = ['success' => 'success', 'duplicate' => 'warning', 'failed' => 'danger', 'pending' => 'secondary'];
?>
<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
  <a href="<?= e(url('imports')) ?>" class="btn btn-outline-secondary btn-sm">&larr; All imports</a>
  <span class="badge text-bg-light fs-6"><?= e(str_replace('_', ' ', $import['type'])) ?></span>
</div>

<div class="vts-card mb-3 p-3">
  <div class="row g-3 text-center">
    <div class="col"><div class="stat-label">Source file</div><div class="small"><?= e($import['source_file'] ?? '—') ?></div></div>
    <div class="col"><div class="stat-label">Records</div><div class="small"><?= number_format((int)$import['total_records']) ?></div></div>
    <div class="col"><div class="stat-label">Successful</div><div class="small text-success"><?= number_format((int)$import['successful']) ?></div></div>
    <div class="col"><div class="stat-label">Duplicates</div><div class="small"><?= number_format((int)$import['duplicates']) ?></div></div>
    <div class="col"><div class="stat-label">Failed</div><div class="small text-danger"><?= number_format((int)$import['failed']) ?></div></div>
    <div class="col"><div class="stat-label">Status</div><div class="small"><span class="badge text-bg-<?= $import['status'] === 'completed' ? 'success' : 'warning' ?>"><?= e($import['status']) ?></span></div></div>
  </div>
  <?php if ($import['error_log']): ?>
  <pre class="bg-light rounded p-2 small mt-3 mb-0 scroll-pre" ><?= e($import['error_log']) ?></pre>
  <?php endif; ?>
</div>

<div class="vts-card">
  <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center card-header-custom">
    <span>Row results (<?= number_format($pagination['total']) ?>)</span>
    <form method="get" class="d-flex gap-2">
      <select name="result" class="form-select form-select-sm" style="width:160px">
        <option value="">All results</option>
        <?php foreach ($resultCounts as $rc): ?>
          <option value="<?= e($rc['status']) ?>" <?= $resultFilter === $rc['status'] ? 'selected' : '' ?>><?= e(ucfirst($rc['status'])) ?> (<?= number_format((int)$rc['total']) ?>)</option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-sm btn-outline-primary">Filter</button>
    </form>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th>Row</th><th>Result</th><th>Reason / Record</th><th>Data snapshot</th></tr></thead>
      <tbody>
      <?php if (empty($rows)): ?>
        <tr><td colspan="4" class="text-center text-muted py-4">No row records for this filter.</td></tr>
      <?php else: foreach ($rows as $r): ?>
        <tr>
          <td class="small"><?= number_format((int)$r['row_number']) ?></td>
          <td><span class="badge text-bg-<?= $resultBadge[$r['status']] ?? 'secondary' ?>"><?= e($r['status']) ?></span></td>
          <td class="small"><?= e($r['reason'] ?? '—') ?></td>
          <td class="small text-muted mw-360" >
            <?php
              $snap = json_decode((string)$r['data_snapshot'], true);
              echo e(is_array($snap) ? implode(' | ', array_filter(array_map(
                  fn($k, $v) => $v !== '' && $v !== null ? $k . ': ' . (is_array($v) ? json_encode($v) : $v) : '',
                  array_keys($snap), array_values($snap)))) : (string)$r['data_snapshot']);
            ?>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ($pagination['pages'] > 1): ?>
  <div class="d-flex justify-content-center p-3">
    <nav><ul class="pagination pagination-sm mb-0">
      <?php for ($p = 1; $p <= $pagination['pages']; $p++): ?>
        <li class="page-item <?= $p === $pagination['page'] ? 'active' : '' ?>">
          <a class="page-link" href="?page=<?= $p ?>&result=<?= e($resultFilter) ?>"><?= $p ?></a>
        </li>
      <?php endfor; ?>
    </ul></nav>
  </div>
  <?php endif; ?>
</div>
