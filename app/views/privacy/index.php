<?php
/** @var array|null $campaign @var array $pagination @var array $stats @var array $requests
 *  @var array $types @var array $reqStatuses @var array $filters */
use Vts\Core\Csrf;

$rows = $pagination['rows'];
$reqRows = $requests['rows'];
$typeBadge = ['access' => 'info', 'correction' => 'secondary', 'erasure' => 'danger', 'opt_out' => 'warning', 'objection' => 'dark', 'consent_renewal' => 'primary'];
$reqStatusBadge = ['open' => 'warning', 'in_progress' => 'info', 'completed' => 'success', 'rejected' => 'danger'];
$csrf = Csrf::token();
?>
<?php if (!$campaign): ?>
  <div class="vts-card p-5 text-center text-muted">Create a campaign to manage privacy and consent.</div>
<?php else: ?>
<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-label">Consented</div><div class="stat-value text-success"><?= number_format($stats['consented']) ?></div></div></div>
  <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-label">No consent</div><div class="stat-value"><?= number_format($stats['no_consent']) ?></div></div></div>
  <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-label">Opted out</div><div class="stat-value text-warning"><?= number_format($stats['opted_out']) ?></div></div></div>
  <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-label">Retention due</div><div class="stat-value text-danger"><?= number_format($stats['due_retention']) ?></div></div></div>
</div>

<div class="vts-card mb-3 p-3 no-print">
  <form method="get" class="row g-2 align-items-end">
    <div class="col-6 col-lg-3"><label class="form-label small mb-1">Search supporter</label>
      <input type="text" name="q" class="form-control" placeholder="Name, phone, email" value="<?= e($filters['q']) ?>"></div>
    <div class="col-6 col-lg-2"><label class="form-label small mb-1">Consent state</label>
      <select name="consent" class="form-select">
        <option value="">All states</option>
        <option value="yes" <?= $filters['consent'] === 'yes' ? 'selected' : '' ?>>Consented</option>
        <option value="no" <?= $filters['consent'] === 'no' ? 'selected' : '' ?>>No consent</option>
        <option value="opted_out" <?= $filters['consent'] === 'opted_out' ? 'selected' : '' ?>>Opted out</option>
        <option value="retention" <?= $filters['consent'] === 'retention' ? 'selected' : '' ?>>Retention due</option>
      </select></div>
    <div class="col-12 col-lg-3"><button class="btn btn-primary btn-sm w-100">Filter</button></div>
  </form>
</div>

<div class="row g-3">
  <div class="col-lg-8">
    <div class="vts-card mb-3">
      <div class="card-header-custom">Supporter consent register</div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead><tr><th>Supporter</th><th>Consent</th><th>Given at</th><th>Source</th><th>Retention until</th><th></th></tr></thead>
          <tbody>
          <?php if (empty($rows)): ?>
            <tr><td colspan="6" class="text-center text-muted py-4">No supporters match.</td></tr>
          <?php else: foreach ($rows as $s): ?>
            <tr>
              <td><?= e($s['full_name']) ?><div class="text-muted small"><?= e($s['supporter_no']) ?></div></td>
              <td>
                <?php if ($s['contact_status'] === 'erased'): ?>
                  <span class="badge text-bg-danger">Erased</span>
                <?php elseif ($s['contact_status'] === 'opted_out' || (int)$s['consent_given'] === 0): ?>
                  <span class="badge text-bg-warning">Opted out</span>
                <?php else: ?>
                  <span class="badge text-bg-success">Consented</span>
                <?php endif; ?>
              </td>
              <td class="small"><?= $s['consent_at'] ? e(date('d M Y', strtotime($s['consent_at']))) : '—' ?></td>
              <td class="small"><?= e($s['consent_source'] ?? '—') ?></td>
              <td class="small">
                <?= $s['data_retention_until'] ? e(date('d M Y', strtotime($s['data_retention_until']))) : '—' ?>
                <?php if ($s['data_retention_until'] && strtotime($s['data_retention_until']) <= time()): ?>
                  <span class="badge text-bg-danger ms-1">Due</span>
                <?php endif; ?>
              </td>
              <td class="text-end text-nowrap">
                <?php if ((int)$s['consent_given'] === 1 && $s['contact_status'] !== 'erased'): ?>
                  <form method="post" action="<?= e(url('privacy/supporter/' . $s['id'] . '/opt-out')) ?>" data-confirm="Mark this supporter as opted out?" class="d-inline">
                    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                    <button class="btn btn-sm btn-outline-warning">Opt out</button>
                  </form>
                <?php else: ?>
                  <form method="post" action="<?= e(url('privacy/supporter/' . $s['id'] . '/reinstate')) ?>" data-confirm="Reinstate consent for this supporter?" class="d-inline">
                    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                    <button class="btn btn-sm btn-outline-success">Reinstate</button>
                  </form>
                <?php endif; ?>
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
              <a class="page-link" href="?page=<?= $p ?>&q=<?= e(urlencode($filters['q'])) ?>&consent=<?= e($filters['consent']) ?>"><?= $p ?></a>
            </li>
          <?php endfor; ?>
        </ul></nav>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="vts-card mb-3">
      <div class="card-header-custom">Log privacy request</div>
      <form method="post" action="<?= e(url('privacy/requests/create')) ?>" class="p-3">
        <input type="hidden" name="_token" value="<?= e($csrf) ?>">
        <input type="text" name="supporter_id" class="form-control mb-2" placeholder="Supporter ID" required>
        <select name="request_type" class="form-select mb-2">
          <option value="access">Access (data copy)</option>
          <option value="correction">Correction</option>
          <option value="erasure">Erasure</option>
          <option value="objection">Objection</option>
          <option value="consent_renewal">Consent renewal</option>
        </select>
        <textarea name="notes" class="form-control mb-2" rows="2" placeholder="Notes (optional)"></textarea>
        <button class="btn btn-primary btn-sm">Log request</button>
      </form>
    </div>

    <div class="vts-card">
      <div class="card-header-custom d-flex justify-content-between align-items-center">
        <span>Privacy requests</span>
        <form method="get" class="d-flex gap-1">
          <select name="type" class="form-select form-select-sm" style="width:110px"><option value="">Type</option>
            <?php foreach ($types as $t): ?><option value="<?= e($t['request_type']) ?>" <?= $filters['type'] === $t['request_type'] ? 'selected' : '' ?>><?= e($t['request_type']) ?></option><?php endforeach; ?>
          </select>
          <select name="status" class="form-select form-select-sm" style="width:110px"><option value="">Status</option>
            <?php foreach ($reqStatuses as $rs): ?><option value="<?= e($rs) ?>" <?= $filters['status'] === $rs ? 'selected' : '' ?>><?= e($rs) ?></option><?php endforeach; ?>
          </select>
          <button class="btn btn-sm btn-outline-primary">Go</button>
        </form>
      </div>
      <div class="list-group list-group-flush">
        <?php if (empty($reqRows)): ?><div class="p-3 text-muted small">No privacy requests.</div><?php endif; ?>
        <?php foreach ($reqRows as $r): ?>
        <div class="list-group-item">
          <div class="d-flex justify-content-between align-items-center">
            <span class="badge text-bg-<?= $typeBadge[$r['request_type']] ?? 'secondary' ?>"><?= e($r['request_type']) ?></span>
            <span class="badge text-bg-<?= $reqStatusBadge[$r['status']] ?? 'secondary' ?>"><?= e($r['status']) ?></span>
          </div>
          <div class="small mt-1"><?= e($r['supporter_name'] ?? 'Supporter #' . $r['supporter_id']) ?></div>
          <div class="text-muted text-75" ><?= e(date('d M Y H:i', strtotime($r['created_at']))) ?></div>
          <?php if ($r['status'] !== 'completed' && $r['status'] !== 'rejected'): ?>
          <form method="post" action="<?= e(url('privacy/requests/' . $r['id'] . '/process')) ?>" data-confirm="<?= $r['request_type'] === 'erasure' ? 'ERASE personal data of this supporter? This anonymises the record.' : 'Mark this request completed?' ?>" class="mt-2">
            <input type="hidden" name="_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="<?= $r['request_type'] === 'erasure' ? 'erase' : 'complete' ?>">
            <button class="btn btn-sm btn-outline-primary"><?= $r['request_type'] === 'erasure' ? 'Process erasure' : 'Complete' ?></button>
          </form>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>
