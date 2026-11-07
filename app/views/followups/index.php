<?php
/** @var array $pagination @var string $status @var string $priority @var int $assignedToMe @var array $priorities */
use Vts\Core\Auth;

$canCreate = Auth::hasRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator', 'field_agent');
$priorityBadge = ['urgent' => 'danger', 'high' => 'warning', 'normal' => 'primary', 'low' => 'secondary'];
$total = (int)($pagination['total'] ?? 0);
$filtered = $status !== '' || $priority !== '' || $assignedToMe === 1;
?>
<div class="vts-toolbar">
  <form class="d-flex flex-wrap align-items-center gap-2" method="get" role="search" aria-label="Filter follow-ups">
    <select name="status" class="form-select w-auto mw-150" aria-label="Filter by status">
      <option value="">All statuses</option>
      <?php foreach (['pending', 'assigned', 'in_progress', 'completed', 'cancelled'] as $st): ?>
        <option value="<?= e($st) ?>" <?= $status === $st ? 'selected' : '' ?>><?= e(ucfirst(str_replace('_', ' ', $st))) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="priority" class="form-select w-auto mw-140" aria-label="Filter by priority">
      <option value="">All priorities</option>
      <?php foreach ($priorities as $p): ?>
        <option value="<?= e($p) ?>" <?= $priority === $p ? 'selected' : '' ?>><?= e(ucfirst($p)) ?></option>
      <?php endforeach; ?>
    </select>
    <div class="form-check align-self-center m-0">
      <input class="form-check-input" type="checkbox" name="mine" value="1" id="mineChk" <?= $assignedToMe === 1 ? 'checked' : '' ?>>
      <label class="form-check-label" for="mineChk">Assigned to me</label>
    </div>
    <button class="btn btn-outline-primary">Apply</button>
    <?php if ($filtered): ?><a href="<?= e(url('followups')) ?>" class="btn btn-link btn-sm text-decoration-none">Reset</a><?php endif; ?>
  </form>

  <div class="d-flex flex-wrap align-items-center gap-2 ms-auto">
    <span class="toolbar-count"><?= number_format($total) ?> task<?= $total === 1 ? '' : 's' ?></span>
    <?php if ($canCreate): ?>
      <span class="toolbar-sep d-none d-md-inline-block" aria-hidden="true"></span>
      <a href="<?= e(url('followups/create')) ?>" class="btn btn-primary btn-sm">+ New follow-up</a>
    <?php endif; ?>
  </div>
</div>

<div class="vts-card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th scope="col">Task</th><th scope="col">Supporter</th><th scope="col">Priority</th><th scope="col">Due</th><th scope="col">Status</th><th scope="col">Assignee</th><th scope="col">Reminder</th><th scope="col" class="text-end">Actions</th></tr></thead>
      <tbody>
      <?php if (empty($pagination['rows'])): ?>
        <tr><td colspan="8">
          <div class="vts-empty">
            <span class="vts-empty-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M4 17l6-6-6-6M12 19h8"/></svg>
            </span>
            <h5><?= $filtered ? 'No matching follow-ups' : 'No follow-ups yet' ?></h5>
            <p><?= $filtered ? 'Try a different filter or clear the current selection.' : 'Follow-up tasks keep supporter contacts from going cold.' ?></p>
            <?php if (!$filtered && $canCreate): ?><a href="<?= e(url('followups/create')) ?>" class="btn btn-primary btn-sm mt-2">+ New follow-up</a><?php endif; ?>
          </div>
        </td></tr>
      <?php else: foreach ($pagination['rows'] as $f): ?>
        <?php $isOverdue = $f['due_date'] && !in_array($f['status'], ['completed', 'cancelled'], true) && strtotime($f['due_date']) < strtotime('today'); ?>
        <?php $reminderDue = $f['reminder_at'] && !in_array($f['status'], ['completed', 'cancelled'], true) && strtotime($f['reminder_at']) <= time(); ?>
        <tr data-href="<?= e(url('followups/' . $f['id'])) ?>">
          <td class="fw-semibold"><?= e($f['title']) ?></td>
          <td class="small"><?= e($f['supporter_name'] ?? '—') ?><?= $f['supporter_no'] ? ' <code class="small">' . e($f['supporter_no']) . '</code>' : '' ?></td>
          <td><span class="badge text-bg-<?= $priorityBadge[$f['priority']] ?? 'secondary' ?>"><?= e($f['priority']) ?></span></td>
          <td class="small text-nowrap"><?= e($f['due_date'] ? date('d M Y', strtotime($f['due_date'])) : '—') ?><?= $isOverdue ? ' <span class="badge text-bg-danger">Overdue</span>' : '' ?></td>
          <td><span class="badge text-bg-<?= $f['status'] === 'completed' ? 'success' : ($isOverdue ? 'danger' : ($f['status'] === 'pending' ? 'secondary' : ($f['status'] === 'in_progress' ? 'info' : 'dark'))) ?>"><?= e($isOverdue ? 'overdue' : str_replace('_', ' ', $f['status'])) ?></span></td>
          <td class="small"><?= e($f['agent_name'] ?? trim(($f['user_first'] ?? '') . ' ' . ($f['user_last'] ?? '')) ?: '—') ?></td>
          <td class="small text-nowrap"><?= $f['reminder_at'] ? e(date('d M H:i', strtotime($f['reminder_at']))) . ($reminderDue ? ' <span class="badge text-bg-warning">due</span>' : '') : '—' ?></td>
          <td class="text-end"><a href="<?= e(url('followups/' . $f['id'])) ?>" class="btn btn-sm btn-outline-secondary">View</a></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ($pagination['pages'] > 1): ?>
  <div class="p-3 d-flex flex-wrap justify-content-between align-items-center gap-2 border-top">
    <span class="toolbar-count">Page <?= (int)$pagination['page'] ?> of <?= (int)$pagination['pages'] ?></span>
    <nav aria-label="Follow-up pages"><ul class="pagination pagination-sm mb-0">
      <?php for ($i = 1; $i <= $pagination['pages']; $i++): ?>
        <li class="page-item <?= $i === $pagination['page'] ? 'active' : '' ?>"><a class="page-link" href="?page=<?= $i ?>&status=<?= e(urlencode($status)) ?>&priority=<?= e(urlencode($priority)) ?>&mine=<?= $assignedToMe ?>"<?= $i === $pagination['page'] ? ' aria-current="page"' : '' ?>><?= $i ?></a></li>
      <?php endfor; ?>
    </ul></nav>
  </div>
  <?php endif; ?>
</div>
