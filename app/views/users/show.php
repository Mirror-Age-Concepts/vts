<?php
/** @var array $user @var array $activity @var array|null $geo */
use Vts\Core\Csrf;
?>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="vts-card p-4 text-center">
      <div class="avatar avatar-lg bg-primary text-white rounded-circle mx-auto mb-3 d-grid">
        <?= e(mb_strtoupper(mb_substr($user['first_name'], 0, 1) . mb_substr($user['last_name'], 0, 1))) ?>
      </div>
      <h4 class="h5 mb-1"><?= e($user['first_name']) ?> <?= e($user['last_name']) ?></h4>
      <div class="text-muted small mb-3"><?= e($user['email']) ?></div>
      <span class="badge <?= (int)$user['status'] === 1 ? 'text-bg-success' : 'text-bg-secondary' ?>">
        <?= (int)$user['status'] === 1 ? 'Active' : 'Inactive' ?>
      </span>
      <div class="mt-3 d-grid gap-2">
        <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#resetModal">Reset password</button>
        <form method="post" action="<?= e(url('users/' . $user['id'] . '/status')) ?>" data-confirm="<?= (int)$user['status'] === 1 ? 'Deactivate this user?' : 'Activate this user?' ?>">
          <?= Csrf::field() ?>
          <button class="btn btn-outline-<?= (int)$user['status'] === 1 ? 'danger' : 'success' ?> btn-sm w-100">
            <?= (int)$user['status'] === 1 ? 'Deactivate account' : 'Activate account' ?>
          </button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="vts-card mb-3">
      <div class="card-header-custom">Account details</div>
      <div class="p-4 row g-3">
        <div class="col-md-6"><div class="text-muted small">Phone</div><div><?= e($user['phone'] ?? '—') ?></div></div>
        <div class="col-md-6"><div class="text-muted small">Last login</div><div><?= e($user['last_login_at'] ? date('d M Y H:i', strtotime($user['last_login_at'])) : 'Never') ?></div></div>
        <div class="col-md-6"><div class="text-muted small">Last login IP</div><div><?= e($user['last_login_ip'] ?? '—') ?></div></div>
        <div class="col-md-6"><div class="text-muted small">Roles</div><div><?= e($user['role_names'] ?? '—') ?></div></div>
        <div class="col-md-6"><div class="text-muted small">2FA</div><div><?= (int)$user['two_factor_enabled'] === 1 ? 'Enabled' : 'Disabled' ?></div></div>
        <div class="col-md-6"><div class="text-muted small">Must change password</div><div><?= (int)$user['must_change_password'] === 1 ? 'Yes' : 'No' ?></div></div>
        <?php if ($geo): ?>
        <div class="col-12"><div class="text-muted small">Geographic responsibility</div>
          <div><?= e($geo['state_name'] ?? '—') ?> / <?= e($geo['lga_name'] ?? '—') ?> / <?= e($geo['ward_name'] ?? '—') ?></div>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="vts-card">
      <div class="card-header-custom">Recent activity</div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead><tr><th>When</th><th>Action</th><th>Module</th><th>Details</th><th>Result</th></tr></thead>
          <tbody>
          <?php if (empty($activity)): ?>
            <tr><td colspan="5" class="text-center text-muted py-4">No activity recorded.</td></tr>
          <?php else: foreach ($activity as $a): ?>
            <tr>
              <td class="small text-nowrap"><?= e(date('d M Y H:i', strtotime($a['created_at']))) ?></td>
              <td><span class="badge text-bg-light"><?= e($a['action']) ?></span></td>
              <td class="small"><?= e($a['module']) ?></td>
              <td class="small text-muted"><?= e($a['details'] ?? '') ?></td>
              <td><span class="badge text-bg-<?= $a['result'] === 'SUCCESS' ? 'success' : 'danger' ?>"><?= e($a['result']) ?></span></td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="resetModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content">
    <form id="resetForm">
      <div class="modal-header"><h5 class="modal-title">Reset password for <?= e($user['first_name']) ?></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <input type="password" class="form-control" name="password" placeholder="New temporary password" minlength="8" required>
        <div class="form-text">The user must change this on next login.</div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Reset password</button>
      </div>
    </form>
  </div></div>
</div>
<script>
  var csrf = <?= json_encode(Csrf::token()) ?>;
  document.getElementById('resetForm').addEventListener('submit', function (ev) {
    ev.preventDefault();
    var fd = new FormData(this);
    fd.append('_token', csrf);
    fetch(<?= json_encode(url('users/' . $user['id'] . '/reset-password')) ?>, { method:'POST', body:new URLSearchParams(fd), credentials:'same-origin', headers:{'X-Requested-With':'XMLHttpRequest'} })
      .then(function (r) { return r.json(); }).then(function (res) {
        if (res.success) { window.vtsToast('success', res.message); document.querySelector('#resetModal [data-bs-dismiss]').click(); }
        else { window.vtsToast('danger', res.message); }
      });
  });
</script>
