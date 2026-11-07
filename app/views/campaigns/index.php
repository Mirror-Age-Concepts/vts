<?php /** @var array $campaigns @var array $aspirants */ ?>
<div class="vts-toolbar">
  <div class="d-flex align-items-center gap-2">
    <span class="page-head-icon" style="width:38px;height:38px;border-radius:.7rem" aria-hidden="true">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:18px;height:18px"><path d="M4 21V4"/><path d="M4 4h13l-2 3 2 3H4"/></svg>
    </span>
    <div>
      <div class="fw-semibold"><?= count($campaigns) ?> campaign<?= count($campaigns) === 1 ? '' : 's' ?></div>
      <div class="toolbar-count">Manage election cycles and their working context</div>
    </div>
  </div>
  <div class="d-flex flex-wrap align-items-center gap-2 ms-auto">
    <a href="<?= e(url('aspirants')) ?>" class="btn btn-outline-secondary btn-sm">Aspirant profile</a>
    <a href="<?= e(url('campaigns/create')) ?>" class="btn btn-primary btn-sm">+ New campaign</a>
  </div>
</div>

<?php if (empty($campaigns)): ?>
  <div class="vts-card">
    <div class="vts-empty">
      <span class="vts-empty-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M4 21V4"/><path d="M4 4h13l-2 3 2 3H4"/></svg>
      </span>
      <h5>No campaigns yet</h5>
      <p>Create a campaign to define the election context for supporters, agents and field operations.</p>
      <a href="<?= e(url('campaigns/create')) ?>" class="btn btn-primary btn-sm mt-2">+ Create campaign</a>
    </div>
  </div>
<?php else: ?>
<div class="row g-3">
<?php foreach ($campaigns as $c): ?>
  <div class="col-md-6 col-xl-4">
    <div class="vts-card h-100 d-flex flex-column">
      <div class="card-header-custom">
        <span class="text-truncate"><?= e($c['name']) ?></span>
        <span class="badge text-bg-<?= $c['status'] === 'active' ? 'success' : ($c['status'] === 'draft' ? 'secondary' : 'warning') ?>"><?= e($c['status']) ?></span>
      </div>
      <div class="p-3 d-flex flex-column flex-grow-1">
        <div class="d-flex align-items-center gap-3 mb-3">
          <?php if (!empty($c['photo_path'])): ?>
            <img src="<?= e(asset('uploads/' . $c['photo_path'])) ?>" alt="" class="rounded-circle" style="width:56px;height:56px;object-fit:cover">
          <?php else: ?>
            <span class="avatar avatar-md" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($c['name'], 0, 1))) ?></span>
          <?php endif; ?>
          <div class="min-w-0">
            <div class="fw-semibold text-truncate"><?= e($c['aspirant_name'] ?? 'No aspirant assigned') ?></div>
            <div class="text-muted small"><?= e($c['position']) ?> &middot; <?= e(ucfirst($c['election_type'])) ?></div>
          </div>
        </div>
        <div class="small text-muted mb-3">
          <?= e(date('d M Y', strtotime($c['start_date']))) ?><?= $c['end_date'] ? ' → ' . e(date('d M Y', strtotime($c['end_date']))) : '' ?>
        </div>
        <div class="row g-2 text-center mb-3">
          <div class="col-3"><div class="fw-bold"><?= number_format($c['supporters']) ?></div><small class="text-muted d-block" style="font-size:.68rem">Contacts</small></div>
          <div class="col-3"><div class="fw-bold"><?= number_format($c['agents']) ?></div><small class="text-muted d-block" style="font-size:.68rem">Agents</small></div>
          <div class="col-3"><div class="fw-bold"><?= number_format($c['activities']) ?></div><small class="text-muted d-block" style="font-size:.68rem">Activities</small></div>
          <div class="col-3 d-flex align-items-center justify-content-center"><?= (int)$c['is_primary'] === 1 ? '<span class="badge text-bg-primary">Primary</span>' : '<span class="text-muted small">—</span>' ?></div>
        </div>
        <div class="d-flex gap-2 mt-auto">
          <a href="<?= e(url('campaigns/' . $c['id'])) ?>" class="btn btn-sm btn-outline-secondary flex-fill">View</a>
          <a href="<?= e(url('campaigns/' . $c['id'] . '/edit')) ?>" class="btn btn-sm btn-outline-primary flex-fill">Edit</a>
        </div>
      </div>
    </div>
  </div>
<?php endforeach; ?>
</div>
<?php endif; ?>
