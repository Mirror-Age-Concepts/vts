<?php
/** @var array $pagination @var array $agents @var string $q @var string $outcome @var int $agentFilter @var string $dateFrom @var array $outcomes */
use Vts\Core\Auth;

$canCreate = Auth::hasRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator', 'field_agent');
$outcomeBadge = ['contacted' => 'success', 'no_response' => 'warning', 'follow_up_required' => 'info', 'opted_out' => 'danger', 'unavailable' => 'secondary', 'requested_info' => 'primary', 'other' => 'light'];
$total = (int)($pagination['total'] ?? 0);
$filtered = $q !== '' || $outcome !== '' || $agentFilter || $dateFrom !== '';
?>
<div class="vts-toolbar">
  <form class="d-flex flex-wrap align-items-center gap-2" method="get" role="search" aria-label="Filter canvassing records">
    <div class="input-group grow" style="max-width: 300px">
      <span class="input-group-text bg-transparent" aria-hidden="true">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
      </span>
      <input type="search" name="q" class="form-control border-start-0" placeholder="Search supporter or agent…" value="<?= e($q) ?>" aria-label="Search canvassing records">
    </div>
    <select name="outcome" class="form-select w-auto mw-170" aria-label="Filter by outcome">
      <option value="">All outcomes</option>
      <?php foreach ($outcomes as $o): ?>
        <option value="<?= e($o) ?>" <?= $outcome === $o ? 'selected' : '' ?>><?= e(str_replace('_', ' ', $o)) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="agent" class="form-select w-auto mw-170" aria-label="Filter by agent">
      <option value="">All agents</option>
      <?php foreach ($agents as $ag): ?>
        <option value="<?= (int)$ag['id'] ?>" <?= $agentFilter === (int)$ag['id'] ? 'selected' : '' ?>><?= e($ag['full_name']) ?></option>
      <?php endforeach; ?>
    </select>
    <input type="date" name="from" class="form-control w-auto mw-160" value="<?= e($dateFrom) ?>" aria-label="From date">
    <button class="btn btn-outline-primary">Apply</button>
    <?php if ($filtered): ?><a href="<?= e(url('canvassing')) ?>" class="btn btn-link btn-sm text-decoration-none">Reset</a><?php endif; ?>
  </form>

  <div class="d-flex flex-wrap align-items-center gap-2 ms-auto">
    <span class="toolbar-count"><?= number_format($total) ?> record<?= $total === 1 ? '' : 's' ?></span>
    <?php if ($canCreate): ?>
      <span class="toolbar-sep d-none d-md-inline-block" aria-hidden="true"></span>
      <a href="<?= e(url('canvassing/create')) ?>" class="btn btn-primary btn-sm">+ Record activity</a>
    <?php endif; ?>
  </div>
</div>

<div class="vts-card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th scope="col">Date</th><th scope="col">Supporter</th><th scope="col">Type</th><th scope="col">Outcome</th><th scope="col">Agent / User</th><th scope="col">Follow-up</th><th scope="col" class="text-end">Actions</th></tr></thead>
      <tbody>
      <?php if (empty($pagination['rows'])): ?>
        <tr><td colspan="7">
          <div class="vts-empty">
            <span class="vts-empty-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M9 15l2 2 4-4"/></svg>
            </span>
            <h5><?= $filtered ? 'No matching activity' : 'No canvassing records yet' ?></h5>
            <p><?= $filtered ? 'Try a different search term or clear the filters.' : 'Log field contacts to build the canvassing trail.' ?></p>
            <?php if (!$filtered && $canCreate): ?><a href="<?= e(url('canvassing/create')) ?>" class="btn btn-primary btn-sm mt-2">+ Record activity</a><?php endif; ?>
          </div>
        </td></tr>
      <?php else: foreach ($pagination['rows'] as $c): ?>
        <tr data-href="<?= e(url('canvassing/' . $c['id'])) ?>">
          <td class="small text-nowrap"><?= e(date('d M Y H:i', strtotime($c['activity_date']))) ?></td>
          <td>
            <?= e($c['supporter_name'] ?? '—') ?>
            <?php if ($c['supporter_no']): ?><div class="person-sub"><code><?= e($c['supporter_no']) ?></code></div><?php endif; ?>
          </td>
          <td><span class="badge text-bg-light"><?= e(str_replace('_', ' ', $c['activity_type'])) ?></span></td>
          <td><span class="badge text-bg-<?= $outcomeBadge[$c['outcome']] ?? 'secondary' ?>"><?= e(str_replace('_', ' ', $c['outcome'])) ?></span></td>
          <td class="small"><?= e($c['agent_name'] ?? trim(($c['user_first'] ?? '') . ' ' . ($c['user_last'] ?? '')) ?: '—') ?></td>
          <td><?= (int)$c['follow_up_required'] === 1 ? '<span class="badge text-bg-info">Required</span>' : '<span class="text-muted">—</span>' ?></td>
          <td class="text-end"><a href="<?= e(url('canvassing/' . $c['id'])) ?>" class="btn btn-sm btn-outline-secondary">View</a></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ($pagination['pages'] > 1): ?>
  <div class="p-3 d-flex flex-wrap justify-content-between align-items-center gap-2 border-top">
    <span class="toolbar-count">Page <?= (int)$pagination['page'] ?> of <?= (int)$pagination['pages'] ?></span>
    <nav aria-label="Canvassing pages"><ul class="pagination pagination-sm mb-0">
      <?php for ($i = 1; $i <= $pagination['pages']; $i++): ?>
        <li class="page-item <?= $i === $pagination['page'] ? 'active' : '' ?>"><a class="page-link" href="?page=<?= $i ?>&q=<?= e(urlencode($q)) ?>&outcome=<?= e(urlencode($outcome)) ?>&agent=<?= $agentFilter ?>&from=<?= e(urlencode($dateFrom)) ?>"<?= $i === $pagination['page'] ? ' aria-current="page"' : '' ?>><?= $i ?></a></li>
      <?php endfor; ?>
    </ul></nav>
  </div>
  <?php endif; ?>
</div>
