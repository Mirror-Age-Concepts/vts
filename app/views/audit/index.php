<?php
/** @var array $pagination @var array $users @var array $modules @var string $q @var string $module @var int $userId @var string $result @var string $from @var string $to */
?>
<div class="d-flex flex-wrap gap-2 justify-content-between mb-3">
  <form class="d-flex flex-wrap gap-2" method="get">
    <input type="text" name="q" class="form-control" placeholder="Search action, details…" value="<?= e($q) ?>">
    <select name="module" class="form-select mw-150" >
      <option value="">All modules</option>
      <?php foreach ($modules as $m): ?><option value="<?= e($m['module']) ?>" <?= $module === $m['module'] ? 'selected' : '' ?>><?= e($m['module']) ?></option><?php endforeach; ?>
    </select>
    <select name="user" class="form-select mw-200" >
      <option value="">All users</option>
      <?php foreach ($users as $u): ?><option value="<?= (int)$u['id'] ?>" <?= $userId === (int)$u['id'] ? 'selected' : '' ?>><?= e($u['first_name'] . ' ' . $u['last_name']) ?></option><?php endforeach; ?>
    </select>
    <select name="result" class="form-select mw-130" >
      <option value="">All results</option>
      <?php foreach (['SUCCESS','FAILURE','DENIED'] as $r): ?><option value="<?= e($r) ?>" <?= $result === $r ? 'selected' : '' ?>><?= e($r) ?></option><?php endforeach; ?>
    </select>
    <input type="date" name="from" class="form-control mw-150"  value="<?= e($from) ?>">
    <input type="date" name="to" class="form-control mw-150"  value="<?= e($to) ?>">
    <button class="btn btn-outline-primary">Filter</button>
  </form>
  <a href="<?= e(url('audit/export')) ?>" class="btn btn-outline-secondary">Export CSV</a>
</div>

<div class="vts-card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0 text-85" >
      <thead><tr><th>When</th><th>User</th><th>Action</th><th>Module</th><th>Entity</th><th>Details</th><th>Result</th><th>IP</th><th>Device</th></tr></thead>
      <tbody>
      <?php if (empty($pagination['rows'])): ?>
        <tr><td colspan="9" class="text-center text-muted py-4">No audit records found.</td></tr>
      <?php else: foreach ($pagination['rows'] as $a): ?>
        <tr>
          <td class="text-nowrap"><?= e(date('d M Y H:i:s', strtotime($a['created_at']))) ?></td>
          <td class="small"><?= e(trim(($a['first_name'] ?? '') . ' ' . ($a['last_name'] ?? ''))) ?: '<span class="text-muted">System</span>' ?></td>
          <td><span class="badge text-bg-light"><?= e($a['action']) ?></span></td>
          <td class="small"><?= e($a['module']) ?></td>
          <td class="small"><?= e($a['entity_type'] ?? '') ?><?= $a['entity_id'] ? ' #' . (int)$a['entity_id'] : '' ?></td>
          <td class="small text-muted mw-260"  title="<?= e($a['details'] ?? '') ?>"><?= e(mb_substr((string)($a['details'] ?? ''), 0, 70)) ?><?= mb_strlen((string)($a['details'] ?? '')) > 70 ? '…' : '' ?></td>
          <td><span class="badge text-bg-<?= $a['result'] === 'SUCCESS' ? 'success' : 'danger' ?>"><?= e($a['result']) ?></span></td>
          <td class="small text-muted"><?= e($a['ip_address'] ?? '—') ?></td>
          <td class="small text-muted mw-140" ><?= e($a['device'] ?? 'web') ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ($pagination['pages'] > 1): ?>
  <div class="p-3 d-flex justify-content-end">
    <nav><ul class="pagination pagination-sm">
      <?php for ($i = 1; $i <= $pagination['pages']; $i++): ?>
        <li class="page-item <?= $i === $pagination['page'] ? 'active' : '' ?>"><a class="page-link" href="?page=<?= $i ?>&q=<?= e(urlencode($q)) ?>&module=<?= e(urlencode($module)) ?>&user=<?= $userId ?>&result=<?= e(urlencode($result)) ?>&from=<?= e($from) ?>&to=<?= e($to) ?>"><?= $i ?></a></li>
      <?php endfor; ?>
    </ul></nav>
  </div>
  <?php endif; ?>
</div>
