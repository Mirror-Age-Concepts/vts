<?php
/** @var array|null $campaign @var array|null $agent @var int $agentId @var array $myTasks
 *  @var int $openCount @var int $overdueCount @var int $todayCanvassing
 *  @var array|null $activeFieldActivity @var array $assignedAreas @var array $recentCanvassing */
use Vts\Core\Auth;
use Vts\Core\Csrf;

$priorityBadge = ['urgent' => 'danger', 'high' => 'warning', 'normal' => 'primary', 'low' => 'secondary'];
$statusBadge = ['pending' => 'light', 'in_progress' => 'info', 'assigned' => 'primary', 'completed' => 'success', 'cancelled' => 'secondary'];
$outcomeBadge = ['contacted' => 'success', 'no_response' => 'warning', 'follow_up_required' => 'info', 'opted_out' => 'danger', 'unavailable' => 'secondary', 'requested_info' => 'primary', 'other' => 'light'];
$user = Auth::user();
$firstName = trim((string)($user['first_name'] ?? ''));
if ($firstName === '') { $firstName = 'Agent'; }
?>
<div class="row g-3 mb-4">
  <div class="col-6 col-md-3">
    <div class="stat-card d-flex align-items-center justify-content-between gap-3">
      <div>
        <div class="stat-label">My open tasks</div>
        <div class="stat-value"><?= number_format($openCount) ?></div>
        <div class="stat-meta">Assigned to you</div>
      </div>
      <div class="stat-icon bg-primary-subtle"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 14l2 2 4-4"/></svg></div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card d-flex align-items-center justify-content-between gap-3">
      <div>
        <div class="stat-label">Overdue</div>
        <div class="stat-value text-danger"><?= number_format($overdueCount) ?></div>
        <div class="stat-meta">Needs attention today</div>
      </div>
      <div class="stat-icon bg-danger-subtle"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg></div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card d-flex align-items-center justify-content-between gap-3">
      <div>
        <div class="stat-label">Canvassing today</div>
        <div class="stat-value"><?= number_format($todayCanvassing) ?></div>
        <div class="stat-meta">Visits logged since midnight</div>
      </div>
      <div class="stat-icon bg-info-subtle"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/></svg></div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card d-flex align-items-center justify-content-between gap-3">
      <div>
        <div class="stat-label">Field session</div>
        <div class="stat-value <?= $activeFieldActivity ? 'text-success' : '' ?>"><?= $activeFieldActivity ? 'Active' : 'Idle' ?></div>
        <div class="stat-meta"><?= $activeFieldActivity ? 'Started ' . e(date('H:i', strtotime($activeFieldActivity['started_at']))) : 'No session running' ?></div>
      </div>
      <div class="stat-icon bg-<?= $activeFieldActivity ? 'success' : 'secondary' ?>-subtle"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 21s-7-5.1-7-11a7 7 0 0 1 14 0c0 5.9-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg></div>
    </div>
  </div>
</div>

<?php if (!$agent): ?>
  <div class="vts-card">
    <div class="vts-empty">
      <div class="vts-empty-icon">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
      </div>
      <h5>No agent profile linked</h5>
      <p>Your account has a field role, but no agent record is linked yet. Ask a campaign director or administrator to link an agent profile to your user account.</p>
      <a href="<?= e(url('agents')) ?>" class="btn btn-outline-primary mt-2">Go to agents</a>
    </div>
  </div>
<?php else: ?>

<section class="command-band mb-4">
  <div class="band-copy">
    <div class="band-eyebrow"><span class="status-dot" aria-hidden="true"></span> Field agent workspace</div>
    <h2 class="band-title">Welcome back, <?= e($firstName) ?>.</h2>
    <p class="band-sub"><?= e($agent['full_name']) ?><?= !empty($agent['agent_code']) ? ' · ' . e($agent['agent_code']) : '' ?> — your tasks, assigned areas and recent canvassing in one view.</p>
  </div>
  <div class="band-actions">
    <a href="<?= e(url('field-activities')) ?>" class="btn btn-light"><?= $activeFieldActivity ? 'Manage field session' : 'Start field activity' ?></a>
    <a href="<?= e(url('canvassing/create')) ?>" class="btn btn-outline-light">Record canvassing</a>
  </div>
</section>

<div class="row g-3 mb-4">
  <div class="col-lg-7">
    <div class="vts-card h-100">
      <div class="card-header-custom">
        <span>My assigned tasks</span>
        <a href="<?= e(url('followups/create')) ?>" class="btn btn-sm btn-primary">+ Follow-up</a>
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead><tr><th scope="col">Task</th><th scope="col">Due</th><th scope="col">Priority</th><th scope="col">Status</th><th scope="col" class="text-end"><span class="visually-hidden">Actions</span></th></tr></thead>
          <tbody>
          <?php if (empty($myTasks)): ?>
            <tr><td colspan="5"><div class="vts-empty py-4"><p>You have no open tasks.</p></div></td></tr>
          <?php else: foreach ($myTasks as $t): ?>
            <?php $overdue = $t['due_date'] && strtotime($t['due_date']) < strtotime('today') && !in_array($t['status'], ['completed', 'cancelled'], true); ?>
            <tr>
              <td>
                <a class="fw-semibold text-decoration-none" href="<?= e(url('followups/' . $t['id'])) ?>"><?= e($t['title']) ?></a>
                <?php if ($t['supporter_name']): ?><div class="small text-muted"><?= e($t['supporter_name']) ?><?= $t['supporter_phone'] ? ' · ' . e($t['supporter_phone']) : '' ?></div><?php endif; ?>
              </td>
              <td class="small text-nowrap <?= $overdue ? 'text-danger fw-semibold' : 'text-muted' ?>"><?= e($t['due_date'] ? date('d M Y', strtotime($t['due_date'])) : '—') ?></td>
              <td><span class="badge text-bg-<?= $priorityBadge[$t['priority']] ?? 'secondary' ?>"><?= e($t['priority']) ?></span></td>
              <td><span class="badge text-bg-<?= $statusBadge[$t['status']] ?? 'secondary' ?>"><?= e(str_replace('_', ' ', $t['status'])) ?></span></td>
              <td class="text-end"><a href="<?= e(url('followups/' . $t['id'])) ?>" class="btn btn-sm btn-outline-secondary">View</a></td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="vts-card h-100">
      <div class="card-header-custom">My assigned areas</div>
      <div class="p-3">
        <?php if (empty($assignedAreas)): ?>
          <div class="text-muted small mb-3">No geographic assignments yet.</div>
        <?php else: ?>
          <ul class="list-unstyled small mb-3">
            <?php foreach ($assignedAreas as $ar): ?>
              <li class="d-flex align-items-start gap-2 py-2 border-bottom">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="text-muted flex-shrink-0 mt-1" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/></svg>
                <div>
                  <?php if ($ar['area_name']): ?><span class="badge text-bg-light border"><?= e($ar['area_name']) ?></span><?php endif; ?>
                  <div><?= e($ar['lga_name'] ?? '') ?><?= $ar['ward_name'] ? ' / ' . e($ar['ward_name']) : '' ?><?= $ar['pu_name'] ? ' / ' . e($ar['pu_name']) : '' ?></div>
                </div>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
        <div class="d-flex flex-wrap gap-2 pt-2 border-top">
          <a href="<?= e(url('canvassing/create')) ?>" class="btn btn-sm btn-primary">Record canvassing</a>
          <a href="<?= e(url('field-activities')) ?>" class="btn btn-sm btn-outline-primary"><?= $activeFieldActivity ? 'Manage field session' : 'Start field activity' ?></a>
          <a href="<?= e(url('agents/' . $agentId)) ?>" class="btn btn-sm btn-outline-secondary">My profile</a>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="vts-card">
  <div class="card-header-custom">
    <span>My recent canvassing</span>
    <a href="<?= e(url('canvassing')) ?>">View all</a>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th scope="col">Date</th><th scope="col">Supporter</th><th scope="col">Outcome</th><th scope="col">Location</th></tr></thead>
      <tbody>
      <?php if (empty($recentCanvassing)): ?>
        <tr><td colspan="4"><div class="vts-empty py-4"><p>No canvassing recorded yet. Use “Record canvassing” above to log your first visit.</p></div></td></tr>
      <?php else: foreach ($recentCanvassing as $c): ?>
        <tr>
          <td class="text-nowrap small text-muted"><?= e(date('d M Y · H:i', strtotime($c['activity_date']))) ?></td>
          <td class="fw-semibold"><?= e($c['supporter_name'] ?? '—') ?></td>
          <td><span class="badge text-bg-<?= $outcomeBadge[$c['outcome']] ?? 'secondary' ?>"><?= e(str_replace('_', ' ', $c['outcome'])) ?></span></td>
          <td class="small text-muted"><?= e(str_replace('_', ' ', $c['activity_type'])) ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($activeFieldActivity): ?>
<div class="vts-card p-3 mt-3 d-flex flex-wrap align-items-center gap-3">
  <span class="badge text-bg-success badge-dot">Field session active</span>
  <div class="small text-muted">
    <?= e(str_replace('_', ' ', $activeFieldActivity['activity_type'])) ?>
    &middot; started <?= e(date('H:i', strtotime($activeFieldActivity['started_at']))) ?>
  </div>
  <form method="post" action="<?= e(url('field-activities/' . $activeFieldActivity['id'] . '/end')) ?>" class="m-0 ms-auto" data-confirm="End this field activity?" data-json>
    <?= Csrf::field() ?>
    <button class="btn btn-sm btn-outline-danger" type="submit">End session</button>
  </form>
</div>
<?php endif; ?>

<?php endif; ?>
