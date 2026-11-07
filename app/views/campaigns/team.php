<?php
/** @var array $campaign @var array $members @var array $users */
use Vts\Core\Csrf;

$canManage = \Vts\Core\Auth::hasRole('super_admin', 'campaign_director');
$memberIds = array_column($members, 'user_id');
?>
<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
  <div>
    <h1 class="h5 mb-1">Campaign Team</h1>
    <div class="text-muted small"><?= e($campaign['name']) ?> · <?= e($campaign['position'] ?? '—') ?></div>
  </div>
  <a href="<?= e(url('campaigns/' . $campaign['id'])) ?>" class="btn btn-outline-secondary btn-sm">&larr; Back to campaign</a>
</div>

<?php if (!$canManage): ?>
  <div class="alert alert-warning">You have read-only access to this team roster.</div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-lg-4">
    <div class="vts-card p-4">
      <div class="fw-semibold mb-3">Add team member</div>
      <form id="teamAddForm" method="post" action="<?= e(url('campaigns/' . $campaign['id'] . '/team')) ?>">
        <?= Csrf::field() ?>
        <div class="mb-3">
          <label class="form-label">User *</label>
          <select class="form-select" name="user_id" required>
            <option value="">— Select user —</option>
            <?php foreach ($users as $u): ?>
              <option value="<?= (int)$u['id'] ?>" <?= in_array((int)$u['id'], $memberIds, true) ? 'disabled' : '' ?>>
                <?= e($u['last_name'] . ' ' . $u['first_name']) ?> (<?= e($u['email']) ?>)
                <?= in_array((int)$u['id'], $memberIds, true) ? ' — already on team' : '' ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Designation / role title</label>
          <input type="text" class="form-control" name="designation" maxlength="100" placeholder="e.g. Zonal Coordinator">
        </div>
        <div class="form-check form-switch mb-4">
          <input class="form-check-input" type="checkbox" name="is_lead" value="1" id="isLeadAdd">
          <label class="form-check-label" for="isLeadAdd">Campaign lead</label>
        </div>
        <button class="btn btn-primary w-100" type="submit">Add to team</button>
      </form>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="vts-card">
      <div class="card-header-custom">Team roster</div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead><tr>
            <th>Member</th><th>Roles</th><th>Designation</th><th>Lead</th><th>Active</th><th class="text-end">Actions</th>
          </tr></thead>
          <tbody>
          <?php if (empty($members)): ?>
            <tr><td colspan="6" class="text-center text-muted py-4">No team members yet. Add the first member on the left.</td></tr>
          <?php else: foreach ($members as $m): ?>
            <tr>
              <td>
                <div class="fw-semibold"><?= e($m['last_name'] . ' ' . $m['first_name']) ?></div>
                <div class="small text-muted"><?= e($m['email']) ?><?= $m['phone'] ? ' · ' . e($m['phone']) : '' ?></div>
              </td>
              <td class="small"><?= e($m['role_names'] ?? '—') ?></td>
              <td>
                <?php if ($canManage): ?>
                  <form data-team-form method="post" action="<?= e(url('campaign-team/' . $m['id'] . '/update')) ?>">
                    <?= Csrf::field() ?>
                    <div class="input-group input-group-sm">
                      <input type="text" name="designation" class="form-control" value="<?= e($m['designation'] ?? '') ?>" placeholder="—" maxlength="100">
                      <button class="btn btn-outline-secondary" type="submit">Save</button>
                    </div>
                  </form>
                <?php else: ?>
                  <?= e($m['designation'] ?? '—') ?>
                <?php endif; ?>
              </td>
              <td>
                <?php if ($canManage): ?>
                  <form data-team-form method="post" action="<?= e(url('campaign-team/' . $m['id'] . '/update')) ?>">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="is_lead" value="0">
                    <div class="form-check form-switch">
                      <input class="form-check-input" type="checkbox" name="is_lead" value="1" <?= (int)$m['is_lead'] === 1 ? 'checked' : '' ?> onchange="this.form.submit()" id="lead_<?= (int)$m['id'] ?>">
                      <label class="form-check-label small" for="lead_<?= (int)$m['id'] ?>"><?= (int)$m['is_lead'] === 1 ? 'Lead' : 'Member' ?></label>
                    </div>
                  </form>
                <?php else: ?>
                  <?= (int)$m['is_lead'] === 1 ? '<span class="badge text-bg-primary">Lead</span>' : '<span class="badge text-bg-secondary">Member</span>' ?>
                <?php endif; ?>
              </td>
              <td>
                <?php if ($canManage): ?>
                  <form data-team-form method="post" action="<?= e(url('campaign-team/' . $m['id'] . '/update')) ?>">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="status" value="0">
                    <div class="form-check form-switch">
                      <input class="form-check-input" type="checkbox" name="status" value="1" <?= (int)$m['status'] === 1 ? 'checked' : '' ?> onchange="this.form.submit()" id="active_<?= (int)$m['id'] ?>">
                      <label class="form-check-label small" for="active_<?= (int)$m['id'] ?>"><?= (int)$m['status'] === 1 ? 'Active' : 'Inactive' ?></label>
                    </div>
                  </form>
                <?php else: ?>
                  <span class="badge text-bg-<?= (int)$m['status'] === 1 ? 'success' : 'secondary' ?>"><?= (int)$m['status'] === 1 ? 'Active' : 'Inactive' ?></span>
                <?php endif; ?>
              </td>
              <td class="text-end">
                <?php if ($canManage): ?>
                  <form data-team-form data-confirm="Remove this member from the team?" method="post" action="<?= e(url('campaign-team/' . $m['id'] . '/remove')) ?>" class="d-inline">
                    <?= Csrf::field() ?>
                    <button class="btn btn-sm btn-outline-danger" type="submit">Remove</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script>
  function vtsTeamSubmit(form) {
    var btn = form.querySelector('button[type=submit]');
    if (btn) { btn.disabled = true; }
    fetch(form.action, { method: 'POST', body: new URLSearchParams(new FormData(form)), credentials:'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res.success) { window.vtsToast('success', res.message); setTimeout(function () { window.location.reload(); }, 700); }
        else { window.vtsToast('danger', res.message); if (btn) { btn.disabled = false; } }
      })
      .catch(function () { if (btn) { btn.disabled = false; } });
  }

  var teamAddForm = document.getElementById('teamAddForm');
  if (teamAddForm) {
    teamAddForm.addEventListener('submit', function (ev) {
      ev.preventDefault();
      vtsTeamSubmit(this);
    });
  }
  document.querySelectorAll('form[data-team-form]').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
      ev.preventDefault();
      if (f.dataset.confirm && !confirm(f.dataset.confirm)) { return; }
      vtsTeamSubmit(this);
    });
  });
</script>
