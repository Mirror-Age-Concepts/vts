<?php
/** @var array|null $campaign @var array $pagination @var array $states @var array $lgas @var array $wards @var array $filters */
$rows = $pagination['rows'];
?>
<div class="vts-card mb-3 no-print p-3">
  <form method="get" class="row g-2 align-items-end">
    <div class="col-6 col-lg-3"><label class="form-label small mb-1">State</label>
      <select name="state" class="form-select" onchange="this.form.submit()"><option value="">All states</option>
        <?php foreach ($states as $st): ?><option value="<?= (int)$st['id'] ?>" <?= (int)$filters['state'] === (int)$st['id'] ? 'selected' : '' ?>><?= e($st['name']) ?></option><?php endforeach; ?>
      </select></div>
    <div class="col-6 col-lg-3"><label class="form-label small mb-1">LGA</label>
      <select name="lga" class="form-select" onchange="this.form.submit()"><option value="">All LGAs</option>
        <?php foreach ($lgas as $l): ?><option value="<?= (int)$l['id'] ?>" <?= (int)$filters['lga'] === (int)$l['id'] ? 'selected' : '' ?>><?= e($l['name']) ?></option><?php endforeach; ?>
      </select></div>
    <div class="col-6 col-lg-3"><label class="form-label small mb-1">Ward</label>
      <select name="ward" class="form-select" onchange="this.form.submit()"><option value="">All wards</option>
        <?php foreach ($wards as $w): ?><option value="<?= (int)$w['id'] ?>" <?= (int)$filters['ward'] === (int)$w['id'] ? 'selected' : '' ?>><?= e($w['name']) ?></option><?php endforeach; ?>
      </select></div>
    <div class="col-6 col-lg-3"><button class="btn btn-primary btn-sm w-100">Filter</button></div>
  </form>
</div>

<div class="vts-card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th scope="col">Code</th><th scope="col">Polling unit</th><th scope="col">Ward / LGA / State</th><th scope="col" class="text-center">Supporters</th><th scope="col">Last check-in</th></tr></thead>
      <tbody>
      <?php if (empty($rows)): ?>
        <tr><td colspan="5">
          <div class="vts-empty">
            <span class="vts-empty-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M12 2 2 9l10 7 10-7-10-7z"/><path d="M6 11v6a6 6 0 0 0 12 0v-6"/></svg>
            </span>
            <h5>No polling units found</h5>
            <p>Adjust the state, LGA or ward filters to find polling units.</p>
          </div>
        </td></tr>
      <?php else: foreach ($rows as $pu): ?>
        <tr>
          <td><code class="small"><?= e($pu['code']) ?></code></td>
          <td class="fw-semibold"><?= e($pu['name']) ?></td>
          <td class="small"><?= e($pu['ward_name']) ?> / <?= e($pu['lga_name']) ?> / <?= e($pu['state_name']) ?></td>
          <td class="text-center"><?= number_format((int)$pu['supporters']) ?></td>
          <td class="small"><?= $pu['last_checkin'] ? e(date('d M Y H:i', strtotime($pu['last_checkin']))) : '<span class="text-muted">Never</span>' ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ($pagination['pages'] > 1): ?>
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-3 border-top">
    <span class="toolbar-count">Page <?= (int)$pagination['page'] ?> of <?= (int)$pagination['pages'] ?></span>
    <nav aria-label="Polling unit pages"><ul class="pagination pagination-sm mb-0">
      <?php for ($p = 1; $p <= $pagination['pages']; $p++): ?>
        <li class="page-item <?= $p === $pagination['page'] ? 'active' : '' ?>">
          <a class="page-link" href="?page=<?= $p ?>&state=<?= (int)$filters['state'] ?>&lga=<?= (int)$filters['lga'] ?>&ward=<?= (int)$filters['ward'] ?>"<?= $p === $pagination['page'] ? ' aria-current="page"' : '' ?>><?= $p ?></a>
        </li>
      <?php endfor; ?>
    </ul></nav>
  </div>
  <?php endif; ?>
</div>
