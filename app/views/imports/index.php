<?php
/** @var array|null $campaign @var array $pagination @var array $totals @var array $types @var string $type @var string $status */
$rows = $pagination['rows'];
$statusBadge = ['pending' => 'secondary', 'processing' => 'warning', 'completed' => 'success', 'failed' => 'danger'];
?>
<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-label">Import batches</div><div class="stat-value"><?= number_format($totals['all']) ?></div></div></div>
  <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-label">Records imported</div><div class="stat-value text-success"><?= number_format($totals['successful']) ?></div></div></div>
  <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-label">Duplicates skipped</div><div class="stat-value"><?= number_format($totals['duplicates']) ?></div></div></div>
  <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-label">Failed rows</div><div class="stat-value text-danger"><?= number_format($totals['failed']) ?></div></div></div>
</div>

<div class="d-flex flex-wrap gap-2 justify-content-between mb-3">
  <form class="d-flex flex-wrap gap-2" method="get">
    <select name="type" class="form-select mw-200" >
      <option value="">All types</option>
      <?php foreach ($types as $t): ?><option value="<?= e($t) ?>" <?= $type === $t ? 'selected' : '' ?>><?= e(str_replace('_', ' ', $t)) ?></option><?php endforeach; ?>
    </select>
    <select name="status" class="form-select mw-150" >
      <option value="">All statuses</option>
      <?php foreach (['pending','processing','completed','failed'] as $s): ?><option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= e(ucfirst($s)) ?></option><?php endforeach; ?>
    </select>
    <button class="btn btn-outline-primary">Filter</button>
  </form>
</div>

<div class="vts-card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th>ID</th><th>Type</th><th>Source</th><th>Imported by</th><th>Records</th><th>Status</th><th>When</th></tr></thead>
      <tbody>
      <?php if (empty($rows)): ?>
        <tr><td colspan="7" class="text-center text-muted py-4">No imports recorded yet.</td></tr>
      <?php else: foreach ($rows as $i): ?>
        <tr>
          <td><a href="<?= e(url('imports/' . $i['id'])) ?>" class="text-decoration-none">#<?= (int)$i['id'] ?></a></td>
          <td><span class="badge text-bg-light"><?= e(str_replace('_', ' ', $i['type'])) ?></span></td>
          <td class="small"><?= e($i['source_file'] ?? '—') ?><?php if ($i['data_source']): ?><div class="text-muted text-75" ><?= e($i['data_source']) ?></div><?php endif; ?></td>
          <td class="small"><?= e(trim(($i['user_first'] ?? '') . ' ' . ($i['user_last'] ?? ''))) ?: '—' ?></td>
          <td class="small">
            <?= number_format((int)$i['successful']) ?> ok / <?= number_format((int)$i['duplicates']) ?> dup / <?= number_format((int)$i['failed']) ?> failed
          </td>
          <td><span class="badge text-bg-<?= $statusBadge[$i['status']] ?? 'secondary' ?>"><?= e($i['status']) ?></span></td>
          <td class="small text-muted"><?= e(date('d M Y H:i', strtotime($i['created_at']))) ?></td>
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
          <a class="page-link" href="?page=<?= $p ?>&type=<?= e($type) ?>&status=<?= e($status) ?>"><?= $p ?></a>
        </li>
      <?php endfor; ?>
    </ul></nav>
  </div>
  <?php endif; ?>
</div>
