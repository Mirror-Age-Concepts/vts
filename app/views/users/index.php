<?php
/** @var array $pagination @var array $roles @var string $q @var string $roleFilter @var string $statusFilter */
use Vts\Core\Csrf;
?>
<div class="d-flex flex-wrap gap-2 justify-content-between mb-3">
  <form class="search-box d-flex gap-2" method="get">
    <input type="text" name="q" class="form-control" placeholder="Search name, email, phone" value="<?= e($q) ?>">
    <select name="role" class="form-select mw-180" >
      <option value="">All roles</option>
      <?php foreach ($roles as $r): ?>
        <option value="<?= e($r['key']) ?>" <?= $roleFilter === $r['key'] ? 'selected' : '' ?>><?= e($r['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="status" class="form-select mw-140" >
      <option value="">Status</option>
      <option value="1" <?= $statusFilter === '1' ? 'selected' : '' ?>>Active</option>
      <option value="0" <?= $statusFilter === '0' ? 'selected' : '' ?>>Inactive</option>
    </select>
    <button class="btn btn-outline-primary" type="submit">Search</button>
  </form>
  <a href="<?= e(url('users/create')) ?>" class="btn btn-primary">+ New User</a>
</div>

<div class="vts-card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Roles</th><th>Status</th><th>Last login</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
      <?php if (empty($pagination['rows'])): ?>
        <tr><td colspan="7" class="text-center text-muted py-4">No users found.</td></tr>
      <?php else: foreach ($pagination['rows'] as $u): ?>
        <tr>
          <td class="fw-semibold"><?= e($u['first_name']) ?> <?= e($u['last_name']) ?></td>
          <td><?= e($u['email']) ?></td>
          <td><?= e($u['phone'] ?? '—') ?></td>
          <td>
            <?php foreach (array_filter(explode(', ', (string)$u['role_names'])) as $rn): ?>
              <span class="badge text-bg-light border"><?= e($rn) ?></span>
            <?php endforeach; ?>
          </td>
          <td>
            <span class="badge <?= (int)$u['status'] === 1 ? 'text-bg-success' : 'text-bg-secondary' ?>">
              <?= (int)$u['status'] === 1 ? 'Active' : 'Inactive' ?>
            </span>
          </td>
          <td class="small"><?= e($u['last_login_at'] ? date('d M Y H:i', strtotime($u['last_login_at'])) : 'Never') ?></td>
          <td class="text-end text-nowrap">
            <a href="<?= e(url('users/' . $u['id'])) ?>" class="btn btn-sm btn-outline-secondary">View</a>
            <a href="<?= e(url('users/' . $u['id'] . '/edit')) ?>" class="btn btn-sm btn-outline-primary">Edit</a>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ($pagination['pages'] > 1): ?>
  <div class="p-3 d-flex justify-content-end">
    <nav><ul class="pagination pagination-sm">
      <?php for ($i = 1; $i <= $pagination['pages']; $i++): ?>
        <li class="page-item <?= $i === $pagination['page'] ? 'active' : '' ?>">
          <a class="page-link" href="?page=<?= $i ?>&q=<?= e(urlencode($q)) ?>&role=<?= e(urlencode($roleFilter)) ?>&status=<?= e(urlencode($statusFilter)) ?>"><?= $i ?></a>
        </li>
      <?php endfor; ?>
    </ul></nav>
  </div>
  <?php endif; ?>
</div>
