<?php
/** @var array|null $campaign @var array $messages @var array $templates @var array $segment
 *  @var array $channels @var array $statuses @var int $pendingApproval */
use Vts\Core\Auth;
use Vts\Core\Csrf;

$canApprove = Auth::hasRole('super_admin', 'campaign_director');
$statusBadge = ['draft' => 'secondary', 'pending_approval' => 'warning', 'approved' => 'info', 'sent' => 'success', 'partially_sent' => 'warning', 'failed' => 'danger'];
?>
<?php if (!$campaign): ?>
  <div class="vts-card">
    <div class="vts-empty">
      <span class="vts-empty-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M21 11.5a8.38 8.38 0 0 1-8.5 8.5 8.5 8.5 0 0 1-3.8-.9L3 21l1.9-5.7a8.5 8.5 0 1 1 16.1-3.8z"/></svg>
      </span>
      <h5>No campaign yet</h5>
      <p>Create a campaign to send supporter communications.</p>
    </div>
  </div>
<?php else: ?>
<div class="row g-3 mb-3">
  <div class="col-6 col-lg-3"><div class="stat-card h-100"><div class="stat-label">Total contacts</div><div class="stat-value"><?= number_format($segment['total']) ?></div></div></div>
  <div class="col-6 col-lg-3"><div class="stat-card h-100"><div class="stat-label">Reachable (consented)</div><div class="stat-value"><?= number_format($segment['reachable_sms']) ?></div></div></div>
  <div class="col-6 col-lg-3"><div class="stat-card h-100"><div class="stat-label">Opted out</div><div class="stat-value"><?= number_format($segment['opted_out']) ?></div></div></div>
  <div class="col-6 col-lg-3"><div class="stat-card h-100"><div class="stat-label">Awaiting approval</div><div class="stat-value"><?= number_format($pendingApproval) ?></div></div></div>
</div>

<div class="vts-toolbar">
  <div class="d-flex flex-wrap align-items-center gap-2">
    <button class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#templateModal">Manage templates</button>
    <span class="toolbar-count"><?= count($messages) ?> message<?= count($messages) === 1 ? '' : 's' ?></span>
  </div>
  <div class="ms-auto">
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#commsModal">+ New message</button>
  </div>
</div>

<div class="vts-card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr><th scope="col">Channel</th><th scope="col">Subject / Body</th><th scope="col">Template</th><th scope="col">Recipients</th><th scope="col">Status</th><th scope="col">Created</th></tr></thead>
      <tbody>
      <?php if (empty($messages)): ?>
        <tr><td colspan="6">
          <div class="vts-empty">
            <span class="vts-empty-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M21 11.5a8.38 8.38 0 0 1-8.5 8.5 8.5 8.5 0 0 1-3.8-.9L3 21l1.9-5.7a8.5 8.5 0 1 1 16.1-3.8z"/></svg>
            </span>
            <h5>No messages yet</h5>
            <p>Draft a message, request approval, then send to consented supporters.</p>
            <button class="btn btn-primary btn-sm mt-2" data-bs-toggle="modal" data-bs-target="#commsModal">+ New message</button>
          </div>
        </td></tr>
      <?php else: foreach ($messages as $m): ?>
        <tr>
          <td><span class="badge text-bg-light"><?= e(strtoupper($m['channel'])) ?></span></td>
          <td>
            <a href="<?= e(url('communications/' . $m['id'])) ?>" class="text-decoration-none fw-semibold small"><?= e($m['subject'] ?? '—') ?></a>
            <div class="text-muted small mw-340" ><?= e(mb_substr($m['body'] ?? '', 0, 80)) ?><?= mb_strlen((string)$m['body']) > 80 ? '…' : '' ?></div>
          </td>
          <td class="small"><?= e($m['template_name'] ?? '—') ?></td>
          <td class="small"><?= number_format((int)$m['recipient_count']) ?></td>
          <td>
            <span class="badge text-bg-<?= $statusBadge[$m['status']] ?? 'secondary' ?>"><?= e(str_replace('_', ' ', $m['status'])) ?></span>
            <?php if ($m['status'] === 'pending_approval' && $canApprove): ?>
            <form method="post" action="<?= e(url('communications/' . $m['id'] . '/approve')) ?>" data-json class="d-inline">
              <?= Csrf::field() ?>
              <button class="btn btn-sm btn-outline-success ms-1" type="submit">Approve</button>
            </form>
            <?php endif; ?>
          </td>
          <td class="small"><?= e(date('d M Y H:i', strtotime($m['created_at']))) ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal fade" id="commsModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form id="commsForm" method="post" action="<?= e(url('communications/save')) ?>">
        <?= Csrf::field() ?>
        <div class="modal-header"><h5 class="modal-title">New Message</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6"><label class="form-label">Channel *</label>
              <select class="form-select" name="channel" required id="commsChannel"><?php foreach ($channels as $ch): ?><option value="<?= e($ch) ?>"><?= e(ucfirst($ch)) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-6"><label class="form-label">Template (optional)</label>
              <select class="form-select" name="template_id" id="commsTemplate"><option value="">— None —</option><?php foreach ($templates as $t): ?><option value="<?= (int)$t['id'] ?>"><?= e($t['name']) ?></option><?php endforeach; ?></select></div>
            <div class="col-12"><label class="form-label">Subject</label><input type="text" class="form-control" name="subject"></div>
            <div class="col-12"><label class="form-label">Body *</label><textarea class="form-control" name="body" rows="4" required></textarea></div>
            <div class="col-md-6"><label class="form-label">Workflow</label>
              <select class="form-select" name="status" id="commsStatus">
                <option value="pending_approval">Request approval</option>
                <option value="draft">Save as draft</option>
                <?php if ($canApprove): ?><option value="approved">Approve (send later)</option><option value="sent">Send now</option><?php endif; ?>
              </select>
              <div class="form-text">Opted-out and non-consented contacts are automatically excluded.</div></div>
            <div class="col-md-6"><label class="form-label">Schedule for</label><input type="datetime-local" class="form-control" name="scheduled_for"></div>
          </div>
        </div>
        <div class="modal-footer"><button class="btn btn-outline-secondary" data-bs-dismiss="modal" type="button">Cancel</button><button class="btn btn-primary" type="submit">Save message</button></div>
      </form>
    </div>
  </div>
</div>

<div class="modal fade" id="templateModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">Message Templates</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <form id="templateForm" method="post" action="<?= e(url('communications/templates/save')) ?>" class="border-bottom pb-3 mb-3">
          <?= Csrf::field() ?>
          <input type="hidden" name="id" id="tplId">
          <div class="row g-3">
            <div class="col-md-4"><label class="form-label small">Name *</label><input type="text" class="form-control form-control-sm" name="name" id="tplName" required></div>
            <div class="col-md-4"><label class="form-label small">Channel *</label>
              <select class="form-select form-select-sm" name="channel" id="tplChannel"><?php foreach ($channels as $ch): ?><option value="<?= e($ch) ?>"><?= e(ucfirst($ch)) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-4"><label class="form-label small">Default</label>
              <div class="form-check form-switch mt-2"><input class="form-check-input" type="checkbox" name="is_default" value="1" id="tplDefault"><label class="form-check-label small" for="tplDefault">Mark as default</label></div></div>
            <div class="col-12"><label class="form-label small">Subject</label><input type="text" class="form-control form-control-sm" name="subject" id="tplSubject"></div>
            <div class="col-12"><label class="form-label small">Body *</label><textarea class="form-control form-control-sm" name="body" rows="3" id="tplBody" required></textarea></div>
            <div class="col-12"><button class="btn btn-primary btn-sm" type="submit">Save template</button></div>
          </div>
        </form>
        <table class="table table-sm align-middle mb-0">
          <thead><tr><th scope="col">Name</th><th scope="col">Channel</th><th scope="col">Body</th><th scope="col" class="text-end">Actions</th></tr></thead>
          <tbody>
          <?php if (empty($templates)): ?>
            <tr><td colspan="4" class="text-center text-muted py-3">No templates yet.</td></tr>
          <?php else: foreach ($templates as $t): ?>
            <tr>
              <td class="fw-semibold small"><?= e($t['name']) ?><?= $t['is_default'] ? ' <span class="badge text-bg-info">default</span>' : '' ?></td>
              <td class="small"><?= e($t['channel']) ?></td>
              <td class="small text-muted mw-280" ><?= e(mb_substr($t['body'], 0, 60)) ?></td>
              <td class="text-end">
                <button class="btn btn-sm btn-outline-secondary" type="button" data-tpl-edit='<?= e(json_encode(['id' => (int)$t['id'], 'name' => $t['name'], 'channel' => $t['channel'], 'subject' => $t['subject'] ?? '', 'body' => $t['body'], 'is_default' => (int)$t['is_default']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>'>Edit</button>
                <form method="post" action="<?= e(url('communications/templates/' . $t['id'] . '/delete')) ?>" data-json data-confirm="Archive this template?" class="d-inline">
                  <?= Csrf::field() ?>
                  <button class="btn btn-sm btn-outline-danger" type="submit">Archive</button>
                </form>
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
  document.getElementById('commsForm').addEventListener('submit', function (ev) {
    ev.preventDefault();
    var btn = ev.target.querySelector('button[type=submit]');
    btn.disabled = true;
    fetch(this.action, { method:'POST', body:new URLSearchParams(new FormData(this)), credentials:'same-origin', headers:{'X-Requested-With':'XMLHttpRequest'} })
      .then(function (r) { return r.json(); }).then(function (res) {
        if (res.success) { window.vtsToast('success', res.message); setTimeout(function () { window.location.reload(); }, 800); }
        else { window.vtsToast('danger', res.message); btn.disabled = false; }
      });
  });

  document.getElementById('templateForm').addEventListener('submit', function (ev) {
    ev.preventDefault();
    var btn = ev.target.querySelector('button[type=submit]');
    btn.disabled = true;
    fetch(this.action, { method:'POST', body:new URLSearchParams(new FormData(this)), credentials:'same-origin', headers:{'X-Requested-With':'XMLHttpRequest'} })
      .then(function (r) { return r.json(); }).then(function (res) {
        if (res.success) { window.vtsToast('success', res.message); setTimeout(function () { window.location.reload(); }, 800); }
        else { window.vtsToast('danger', res.message); btn.disabled = false; }
      });
  });

  document.querySelectorAll('[data-tpl-edit]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var t = JSON.parse(btn.getAttribute('data-tpl-edit'));
      document.getElementById('tplId').value = t.id;
      document.getElementById('tplName').value = t.name;
      document.getElementById('tplChannel').value = t.channel;
      document.getElementById('tplSubject').value = t.subject;
      document.getElementById('tplBody').value = t.body;
      document.getElementById('tplDefault').checked = !!t.is_default;
    });
  });
</script>
<?php endif; ?>
