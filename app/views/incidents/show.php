<?php
/** @var array|null $campaign @var array $incident @var array $evidence @var array $timeline
 *  @var array $escalationUsers @var array $categories @var array $severities @var array $statuses */
use Vts\Core\Auth;
use Vts\Core\Csrf;

$canManage = Auth::hasRole('super_admin', 'campaign_director', 'election_officer', 'lga_coordinator');
$canAttach = Auth::hasRole('super_admin', 'campaign_director', 'election_officer', 'lga_coordinator', 'ward_coordinator');
$severityBadge = ['critical' => 'danger', 'high' => 'warning', 'medium' => 'primary', 'low' => 'secondary'];
$statusBadge = ['open' => 'danger', 'investigating' => 'warning', 'escalated' => 'primary', 'resolved' => 'success', 'closed' => 'secondary'];
$reporter = $incident['agent_name'] ?? trim(($incident['reporter_first'] ?? '') . ' ' . ($incident['reporter_last'] ?? ''));
$escalatedTo = trim(($incident['escalated_first'] ?? '') . ' ' . ($incident['escalated_last'] ?? ''));
?>
<div class="detail-hero">
  <span class="page-head-icon" aria-hidden="true">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 9v4M12 17h.01M10.3 3.9L1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/></svg>
  </span>
  <div class="detail-identity">
    <h2><?= e($incident['title']) ?></h2>
    <div class="detail-meta">
      <span class="badge text-bg-<?= $statusBadge[$incident['status']] ?? 'secondary' ?>"><?= e($incident['status']) ?></span>
      <span class="badge text-bg-<?= $severityBadge[$incident['severity']] ?? 'secondary' ?>"><?= e($incident['severity']) ?></span>
      <span class="badge text-bg-light"><?= e(str_replace('_', ' ', $incident['category'])) ?></span>
      <span><?= e(date('d M Y H:i', strtotime($incident['created_at']))) ?></span>
    </div>
  </div>
  <div class="detail-actions">
    <a href="<?= e(url('incidents')) ?>" class="btn btn-outline-secondary btn-sm">&larr; All incidents</a>
  </div>
</div>

<div class="row g-3 mb-3">
  <div class="col-lg-8">
    <div class="vts-card p-4 mb-3">
      <h5 class="form-section-title">Incident details</h5>
      <?php if (!empty($incident['description'])): ?>
        <p class="mb-3"><?= nl2br(e($incident['description'])) ?></p>
      <?php endif; ?>
      <dl class="detail-list">
        <dt>Location</dt>
        <dd><?= e($incident['location'] ?? '—') ?><?php if ($incident['lga_name']): ?> <span class="text-muted">(<?= e($incident['lga_name']) ?><?= $incident['ward_name'] ? ' / ' . e($incident['ward_name']) : '' ?><?= $incident['pu_name'] ? ' / ' . e($incident['pu_name']) : '' ?>)</span><?php endif; ?></dd>
        <dt>Coordinates</dt><dd><?= $incident['latitude'] ? '<code>' . e($incident['latitude'] . ', ' . $incident['longitude']) . '</code>' : '—' ?></dd>
        <dt>Reported by</dt><dd><?= e($reporter ?: '—') ?></dd>
        <dt>Reported at</dt><dd><?= e(date('d M Y H:i', strtotime($incident['created_at']))) ?></dd>
        <dt>Escalated to</dt><dd><?= e($escalatedTo ?: '—') ?></dd>
        <dt>Resolution</dt><dd><?= e($incident['resolution'] ?? '—') ?></dd>
      </dl>
    </div>

    <?php if ($canManage): ?>
    <div class="vts-card p-4">
      <h5 class="form-section-title">Manage incident</h5>
      <div class="row g-3">
        <div class="col-md-6">
          <form method="post" action="<?= e(url('incidents/' . $incident['id'] . '/status')) ?>" data-json>
            <?= Csrf::field() ?>
            <label class="form-label small">Update status &amp; resolution</label>
            <select class="form-select form-select-sm mb-2" name="status" aria-label="Incident status">
              <?php foreach ($statuses as $st): ?><option value="<?= e($st) ?>" <?= $incident['status'] === $st ? 'selected' : '' ?>><?= e(ucfirst($st)) ?></option><?php endforeach; ?>
            </select>
            <input type="text" class="form-control form-control-sm mb-2" name="resolution" placeholder="Resolution note…" value="<?= e($incident['resolution'] ?? '') ?>">
            <button class="btn btn-sm btn-outline-primary" type="submit">Save</button>
          </form>
        </div>
        <div class="col-md-6">
          <form method="post" action="<?= e(url('incidents/' . $incident['id'] . '/escalate')) ?>" data-json>
            <?= Csrf::field() ?>
            <label class="form-label small">Escalate</label>
            <select class="form-select form-select-sm mb-2" name="escalated_to" aria-label="Escalate to">
              <option value="">— Select user —</option>
              <?php foreach ($escalationUsers as $u): ?><option value="<?= (int)$u['id'] ?>"><?= e($u['first_name'] . ' ' . $u['last_name']) ?></option><?php endforeach; ?>
            </select>
            <button class="btn btn-sm btn-danger" type="submit">Escalate incident</button>
          </form>
        </div>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <div class="col-lg-4">
    <div class="vts-card mb-3">
      <div class="card-header-custom"><span>Attach evidence</span></div>
      <div class="p-3">
        <?php if ($canAttach): ?>
        <form id="evidenceForm" method="post" enctype="multipart/form-data" action="<?= e(url('incidents/' . $incident['id'] . '/evidence')) ?>">
          <?= Csrf::field() ?>
          <input type="file" class="form-control form-control-sm mb-2" name="file" accept="image/*,application/pdf" required aria-label="Evidence file">
          <input type="text" class="form-control form-control-sm mb-2" name="description" placeholder="Short description…">
          <button class="btn btn-primary btn-sm w-100" type="submit">Upload</button>
        </form>
        <?php else: ?><p class="text-muted small mb-0">You cannot attach evidence.</p><?php endif; ?>
      </div>
    </div>

    <div class="vts-card">
      <div class="card-header-custom"><span>Evidence files (<?= number_format(count($evidence)) ?>)</span></div>
      <ul class="list-group list-group-flush">
        <?php if (empty($evidence)): ?><li class="list-group-item text-muted small">No evidence attached.</li><?php endif; ?>
        <?php foreach ($evidence as $ev): ?>
        <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
          <div class="small min-w-0">
            <a href="<?= e($ev['file_path']) ?>" target="_blank" rel="noopener" class="text-decoration-none fw-semibold"><?= e($ev['file_name']) ?></a>
            <?php if ($ev['description']): ?><div class="text-muted"><?= e($ev['description']) ?></div><?php endif; ?>
            <div class="text-muted text-72"><?= e(date('d M Y H:i', strtotime($ev['created_at']))) ?> &middot; <?= number_format((int)$ev['size_bytes'] / 1024, 1) ?> KB</div>
          </div>
          <span class="badge text-bg-light"><?= e(strtoupper((string)pathinfo($ev['file_name'], PATHINFO_EXTENSION))) ?></span>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</div>

<div class="vts-card">
  <div class="card-header-custom"><span>Activity timeline</span></div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th scope="col">When</th><th scope="col">Action</th><th scope="col">Details</th><th scope="col">User</th></tr></thead>
      <tbody>
      <?php if (empty($timeline)): ?>
        <tr><td colspan="4">
          <div class="vts-empty compact">
            <span class="vts-empty-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
            </span>
            <h5>No activity logged</h5>
            <p>Status changes, escalations and evidence uploads will appear here.</p>
          </div>
        </td></tr>
      <?php else: foreach ($timeline as $t): ?>
        <tr>
          <td class="small text-nowrap text-muted"><?= e(date('d M Y H:i', strtotime($t['created_at']))) ?></td>
          <td><span class="badge text-bg-light"><?= e($t['action']) ?></span></td>
          <td class="small"><?= e($t['details'] ?? '') ?></td>
          <td class="small"><?= e(trim(($t['user_first'] ?? '') . ' ' . ($t['user_last'] ?? ''))) ?: '—' ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
  var evForm = document.getElementById('evidenceForm');
  if (evForm) {
    evForm.addEventListener('submit', function (ev) {
      ev.preventDefault();
      var btn = evForm.querySelector('button[type=submit]');
      btn.disabled = true;
      fetch(evForm.action, { method: 'POST', body: new FormData(evForm), credentials:'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (res.success) { window.vtsToast('success', res.message); setTimeout(function () { window.location.reload(); }, 700); }
          else { window.vtsToast('danger', res.message); btn.disabled = false; }
        });
    });
  }
</script>
