<?php
/** @var array $pagination @var string $q @var string $status */
use Vts\Core\Auth;

$canEdit = Auth::hasRole('super_admin', 'campaign_director', 'data_manager');
$statusBadge = ['active' => 'success', 'pending' => 'warning', 'suspended' => 'danger', 'inactive' => 'secondary'];
$total = (int)($pagination['total'] ?? 0);
$filtered = $q !== '' || $status !== '';
$initials = function (string $name): string {
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $first = mb_substr($parts[0] ?? '?', 0, 1);
    $last = count($parts) > 1 ? mb_substr($parts[count($parts) - 1], 0, 1) : '';
    return mb_strtoupper($first . $last);
};
?>
<div class="vts-toolbar">
  <form class="d-flex flex-wrap align-items-center gap-2" method="get" role="search" aria-label="Filter field agents">
    <div class="input-group grow" style="max-width: 320px">
      <span class="input-group-text bg-transparent" aria-hidden="true">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
      </span>
      <input type="search" name="q" class="form-control border-start-0" placeholder="Search name, phone, code…" value="<?= e($q) ?>" aria-label="Search field agents">
    </div>
    <select name="status" class="form-select w-auto mw-150" aria-label="Filter by status">
      <option value="">All statuses</option>
      <?php foreach (['active', 'pending', 'suspended', 'inactive'] as $st): ?>
        <option value="<?= e($st) ?>" <?= $status === $st ? 'selected' : '' ?>><?= e(ucfirst($st)) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-outline-primary">Apply</button>
    <?php if ($filtered): ?><a href="<?= e(url('agents')) ?>" class="btn btn-link btn-sm text-decoration-none">Reset</a><?php endif; ?>
  </form>

  <div class="d-flex flex-wrap align-items-center gap-2 ms-auto">
    <span class="toolbar-count"><?= number_format($total) ?> agent<?= $total === 1 ? '' : 's' ?></span>
    <?php if ($canEdit): ?>
      <span class="toolbar-sep d-none d-md-inline-block" aria-hidden="true"></span>
      <a href="<?= e(url('agents/create')) ?>" class="btn btn-primary btn-sm">+ Register agent</a>
    <?php endif; ?>
  </div>
</div>

<div class="vts-card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr>
        <th scope="col">Agent</th><th scope="col">Phone</th><th scope="col">Assigned LGAs</th><th scope="col">Activities</th><th scope="col">Open follow-ups</th><th scope="col">Verified</th><th scope="col">Status</th><th scope="col" class="text-end">Actions</th>
      </tr></thead>
      <tbody>
      <?php if (empty($pagination['rows'])): ?>
        <tr><td colspan="8">
          <div class="vts-empty">
            <span class="vts-empty-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/><path d="M12 11v6M9 14h6"/></svg>
            </span>
            <h5><?= $filtered ? 'No matching agents' : 'No field agents yet' ?></h5>
            <p><?= $filtered ? 'Try a different search term or clear the status filter.' : 'Register field agents to assign territories and track canvassing.' ?></p>
            <?php if (!$filtered && $canEdit): ?><a href="<?= e(url('agents/create')) ?>" class="btn btn-primary btn-sm mt-2">+ Register agent</a><?php endif; ?>
          </div>
        </td></tr>
      <?php else: foreach ($pagination['rows'] as $a): ?>
        <tr data-href="<?= e(url('agents/' . $a['id'])) ?>">
          <td>
            <div class="person-cell">
              <span class="avatar avatar-sm" aria-hidden="true"><?= e($initials((string)$a['full_name'])) ?></span>
              <span>
                <span class="person-name"><?= e($a['full_name']) ?></span>
                <span class="person-sub"><code><?= e($a['agent_code']) ?></code></span>
              </span>
            </div>
          </td>
          <td><?= e($a['phone']) ?></td>
          <td class="small text-muted"><?= e($a['assigned_lgas'] ?? '—') ?></td>
          <td><?= number_format($a['activities']) ?></td>
          <td><?= number_format($a['open_followups']) ?></td>
          <td><?= (int)$a['verified'] === 1 ? '<span class="badge text-bg-success">Verified</span>' : '<span class="badge text-bg-secondary">Pending</span>' ?></td>
          <td><span class="badge text-bg-<?= $statusBadge[$a['status']] ?? 'secondary' ?>"><?= e($a['status']) ?></span></td>
          <td class="text-end text-nowrap">
            <a href="<?= e(url('agents/' . $a['id'])) ?>" class="btn btn-sm btn-outline-secondary">View</a>
            <?php if ($canEdit): ?><a href="<?= e(url('agents/' . $a['id'] . '/edit')) ?>" class="btn btn-sm btn-outline-primary">Edit</a><?php endif; ?>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ($pagination['pages'] > 1): ?>
  <div class="p-3 d-flex flex-wrap justify-content-between align-items-center gap-2 border-top">
    <span class="toolbar-count">Page <?= (int)$pagination['page'] ?> of <?= (int)$pagination['pages'] ?></span>
    <nav aria-label="Agent pages"><ul class="pagination pagination-sm mb-0">
      <?php for ($i = 1; $i <= $pagination['pages']; $i++): ?>
        <li class="page-item <?= $i === $pagination['page'] ? 'active' : '' ?>"><a class="page-link" href="?page=<?= $i ?>&q=<?= e(urlencode($q)) ?>&status=<?= e(urlencode($status)) ?>"<?= $i === $pagination['page'] ? ' aria-current="page"' : '' ?>><?= $i ?></a></li>
      <?php endfor; ?>
    </ul></nav>
  </div>
  <?php endif; ?>
</div>
