<?php
/** @var array|null $campaign @var array $supporters @var array $agents @var array $users @var array $canvassing @var int $preselectedSupporter @var array $priorities @var array|null $followup */
use Vts\Core\Csrf;
$isEdit = isset($followup) && $followup;
$action = $isEdit ? url('followups/' . $followup['id'] . '/update') : url('followups/create');
?>
<div class="vts-card p-4 mw-780" >
  <form id="followupForm" method="post" action="<?= e($action) ?>">
    <?= Csrf::field() ?>
    <h5 class="form-section-title">Follow-up details</h5>
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label">Supporter *</label>
        <select class="form-select" name="supporter_id" required>
          <option value="">— Select —</option>
          <?php foreach ($supporters as $sp): ?>
            <option value="<?= (int)$sp['id'] ?>" <?= (($isEdit ? (int)$followup['supporter_id'] : $preselectedSupporter) === (int)$sp['id']) ? 'selected' : '' ?>><?= e($sp['full_name']) ?> (<?= e($sp['supporter_no']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label">Linked canvassing (optional)</label>
        <select class="form-select" name="canvassing_id">
          <option value="">— None —</option>
          <?php foreach ($canvassing as $cv): ?>
            <option value="<?= (int)$cv['id'] ?>" <?= $isEdit && (int)$cv['id'] === (int)$followup['canvassing_id'] ? 'selected' : '' ?>><?= e(date('d M', strtotime($cv['activity_date']))) ?> — <?= e($cv['supporter_name'] ?? '?') ?> (<?= e($cv['outcome']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-12">
        <label class="form-label">Title *</label>
        <input type="text" class="form-control" name="title" required value="<?= $isEdit ? e($followup['title']) : '' ?>">
      </div>
      <div class="col-12">
        <label class="form-label">Description</label>
        <textarea class="form-control" name="description" rows="3"><?= $isEdit && $followup['description'] ? e($followup['description']) : '' ?></textarea>
      </div>
      <div class="col-md-4">
        <label class="form-label">Priority *</label>
        <select class="form-select" name="priority" required>
          <?php foreach ($priorities as $p): ?><option value="<?= e($p) ?>" <?= $isEdit && $followup['priority'] === $p ? 'selected' : '' ?>><?= e(ucfirst($p)) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label">Due date</label>
        <input type="date" class="form-control" name="due_date" value="<?= $isEdit && $followup['due_date'] ? e($followup['due_date']) : '' ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label">Reminder</label>
        <input type="datetime-local" class="form-control" name="reminder_at" value="<?= $isEdit && $followup['reminder_at'] ? e(date('Y-m-d\TH:i', strtotime($followup['reminder_at']))) : '' ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label">Assign to agent</label>
        <select class="form-select" name="assigned_to_agent_id">
          <option value="">—</option>
          <?php foreach ($agents as $ag): ?><option value="<?= (int)$ag['id'] ?>" <?= $isEdit && (int)$followup['assigned_to_agent_id'] === (int)$ag['id'] ? 'selected' : '' ?>><?= e($ag['full_name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label">Assign to team member</label>
        <select class="form-select" name="assigned_to_user_id">
          <option value="">—</option>
          <?php foreach ($users as $u): ?><option value="<?= (int)$u['id'] ?>" <?= $isEdit && (int)$followup['assigned_to_user_id'] === (int)$u['id'] ? 'selected' : '' ?>><?= e($u['first_name'] . ' ' . $u['last_name']) ?></option><?php endforeach; ?>
        </select>
      </div>
    </div>

    <div id="formError" class="alert alert-danger d-none mt-3" role="alert" aria-live="assertive"></div>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Save changes' : 'Create follow-up' ?></button>
      <a href="<?= e($isEdit ? url('followups/' . $followup['id']) : url('followups')) ?>" class="btn btn-outline-secondary">Cancel</a>
    </div>
  </form>
</div>
<script>
  document.getElementById('followupForm').addEventListener('submit', function (ev) {
    ev.preventDefault();
    var btn = ev.target.querySelector('button[type=submit]');
    var err = document.getElementById('formError');
    err.classList.add('d-none'); btn.disabled = true;
    fetch(this.action, { method:'POST', body:new URLSearchParams(new FormData(this)), credentials:'same-origin', headers:{'X-Requested-With':'XMLHttpRequest'} })
      .then(function (r) { return r.json(); }).then(function (res) {
        if (res.success) {
          window.vtsToast('success', res.message);
          setTimeout(function () { window.location.href = res.data && res.data.id ? <?= json_encode(url('followups')) ?> + '/' + res.data.id : <?= json_encode(url('followups/' . ($followup['id'] ?? 0))) ?>; }, 800);
        }
        else { err.textContent = res.message || 'Validation failed.'; err.classList.remove('d-none'); btn.disabled = false; }
      });
  });
</script>
