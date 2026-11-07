<?php
/** @var array $campaign @var array $pagination @var array $states @var array $lgas
 *  @var string $q @var int $stateFilter @var int $lgaFilter @var string $statusFilter @var array $statuses */
use Vts\Core\Auth;

$canImport = Auth::hasRole('super_admin', 'campaign_director', 'data_manager');
$canExport = Auth::hasRole('super_admin', 'campaign_director', 'data_manager', 'communications_officer');
$canRegister = Auth::hasRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator', 'field_agent');
$searchActive = $q !== '' || $stateFilter || $lgaFilter || $statusFilter !== '';
$noResults = empty($pagination['rows']) && $campaign;
$total = (int)($pagination['total'] ?? 0);
$initials = function (string $name): string {
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $first = mb_substr($parts[0] ?? '?', 0, 1);
    $last = count($parts) > 1 ? mb_substr($parts[count($parts) - 1], 0, 1) : '';
    return mb_strtoupper($first . $last);
};
?>
<div class="vts-toolbar">
  <form class="d-flex flex-wrap align-items-center gap-2" method="get" role="search" aria-label="Filter supporters">
    <div class="input-group grow" style="max-width: 340px">
      <span class="input-group-text bg-transparent" aria-hidden="true">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
      </span>
      <input type="search" name="q" class="form-control border-start-0" placeholder="Search name, phone, ID…" value="<?= e($q) ?>" aria-label="Search supporters">
    </div>
    <select name="state" id="fState" class="form-select w-auto mw-150" aria-label="Filter by state">
      <option value="">All states</option>
      <?php foreach ($states as $st): ?>
        <option value="<?= (int)$st['id'] ?>" <?= $stateFilter === (int)$st['id'] ? 'selected' : '' ?>><?= e($st['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="lga" id="fLga" class="form-select w-auto mw-150" aria-label="Filter by LGA">
      <option value="">All LGAs</option>
      <?php foreach ($lgas as $l): ?>
        <option value="<?= (int)$l['id'] ?>" <?= $lgaFilter === (int)$l['id'] ? 'selected' : '' ?>><?= e($l['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="status" class="form-select w-auto mw-150" aria-label="Filter by status">
      <option value="">All statuses</option>
      <?php foreach ($statuses as $st): ?>
        <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e(str_replace('_', ' ', ucfirst($st))) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-outline-primary" type="submit">Apply</button>
    <?php if ($searchActive): ?>
      <a href="<?= e(url('supporters')) ?>" class="btn btn-link btn-sm text-decoration-none">Reset</a>
    <?php endif; ?>
  </form>

  <div class="d-flex flex-wrap align-items-center gap-2 ms-auto">
    <span class="toolbar-count"><?= number_format($total) ?> supporter<?= $total === 1 ? '' : 's' ?></span>
    <span class="toolbar-sep d-none d-md-inline-block" aria-hidden="true"></span>
    <?php if ($canImport): ?>
      <a href="<?= e(url('supporters/import')) ?>" class="btn btn-outline-secondary btn-sm">Import</a>
    <?php endif; ?>
    <?php if ($canExport): ?>
      <a href="<?= e(url('supporters/export')) ?>" class="btn btn-outline-secondary btn-sm">Export</a>
    <?php endif; ?>
    <a href="<?= e(url('supporters/create')) ?>" class="btn btn-primary btn-sm">+ Register supporter</a>
  </div>
</div>

<?php if ($searchActive && $noResults && $canRegister): ?>
  <div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div class="small">
      No supporter matches
      <?php if ($q !== ''): ?>"<strong><?= e($q) ?></strong>"<?php endif; ?>
      in this campaign.
      <?php if ($q !== ''): ?>If this is a new person, register them below — the search term is pre-filled.<?php endif; ?>
    </div>
    <a href="<?= e(url('supporters/create')) ?><?= $q !== '' ? '?name=' . urlencode($q) : '' ?>" class="btn btn-sm btn-primary">Register as new supporter →</a>
  </div>
<?php endif; ?>

<div class="vts-card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr>
        <th scope="col">Supporter</th><th scope="col">Phone</th><th scope="col">Location</th><th scope="col">Agent</th><th scope="col">Status</th><th scope="col">Support</th><th scope="col" class="text-end">Actions</th>
      </tr></thead>
      <tbody>
      <?php if (empty($pagination['rows'])): ?>
        <tr>
          <td colspan="7">
            <div class="vts-empty">
              <span class="vts-empty-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
              </span>
              <h5><?= $searchActive ? 'No matching supporters' : 'No supporters yet' ?></h5>
              <p><?= $searchActive ? 'Try a different search term or clear the filters.' : ($campaign ? 'Register your first supporter to start building the campaign roll.' : 'Create a campaign first, then register supporters against it.') ?></p>
              <?php if (!$searchActive && $canRegister): ?><a href="<?= e(url('supporters/create')) ?>" class="btn btn-primary btn-sm mt-2">+ Register supporter</a><?php endif; ?>
            </div>
          </td>
        </tr>
      <?php else: foreach ($pagination['rows'] as $s): ?>
        <tr data-href="<?= e(url('supporters/' . $s['id'])) ?>">
          <td>
            <div class="person-cell">
              <span class="avatar avatar-sm" aria-hidden="true"><?= e($initials((string)$s['full_name'])) ?></span>
              <span>
                <span class="person-name"><?= e($s['full_name']) ?></span>
                <span class="person-sub"><code><?= e($s['supporter_no']) ?></code></span>
              </span>
            </div>
          </td>
          <td><?= e($s['phone'] ?? '—') ?></td>
          <td class="small text-muted"><?= e($s['lga_name'] ?? '—') ?><?= $s['ward_name'] ? ' / ' . e($s['ward_name']) : '' ?></td>
          <td class="small"><?= e($s['agent_name'] ?? '—') ?></td>
          <td><span class="badge text-bg-light"><?= e(str_replace('_', ' ', $s['contact_status'])) ?></span></td>
          <td><?= $s['support_level'] ? '<span class="badge text-bg-secondary">' . e($s['support_level']) . '</span>' : '—' ?></td>
          <td class="text-end text-nowrap">
            <a href="<?= e(url('supporters/' . $s['id'])) ?>" class="btn btn-sm btn-outline-secondary">View</a>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ($pagination['pages'] > 1): ?>
  <div class="p-3 d-flex flex-wrap justify-content-between align-items-center gap-2 border-top">
    <span class="toolbar-count">Page <?= (int)$pagination['page'] ?> of <?= (int)$pagination['pages'] ?></span>
    <nav aria-label="Supporter pages"><ul class="pagination pagination-sm mb-0">
      <?php for ($i = 1; $i <= $pagination['pages']; $i++): ?>
        <li class="page-item <?= $i === $pagination['page'] ? 'active' : '' ?>">
          <a class="page-link" href="?page=<?= $i ?>&q=<?= e(urlencode($q)) ?>&state=<?= $stateFilter ?>&lga=<?= $lgaFilter ?>&status=<?= e(urlencode($statusFilter)) ?>"<?= $i === $pagination['page'] ? ' aria-current="page"' : '' ?>><?= $i ?></a>
        </li>
      <?php endfor; ?>
    </ul></nav>
  </div>
  <?php endif; ?>
</div>

<script>
  document.getElementById('fState').addEventListener('change', function () {
    var sel = document.getElementById('fLga');
    sel.innerHTML = '<option value="">All LGAs</option>';
    if (!this.value) { return; }
    fetch(<?= json_encode(url('geography/states')) ?> + '/' + this.value + '/lgas', { credentials:'same-origin', headers: {'X-Requested-With':'XMLHttpRequest'} })
      .then(function (r) { return r.json(); }).then(function (res) {
        res.data.forEach(function (l) {
          var o = document.createElement('option');
          o.value = l.id; o.textContent = l.name;
          if (parseInt(o.value) === <?= (int)$lgaFilter ?>) { o.selected = true; }
          sel.appendChild(o);
        });
      });
  });
</script>
