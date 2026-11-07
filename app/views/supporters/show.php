<?php
/** @var array $supporter @var array $campaign @var array $history @var array $canvassing @var array $followups */
use Vts\Core\Auth;
use Vts\Core\Csrf;

$statusBadge = ['new' => 'secondary', 'contacted' => 'success', 'no_response' => 'warning', 'follow_up' => 'info', 'opted_out' => 'danger', 'other' => 'light'];
$parts = preg_split('/\s+/', trim((string)$supporter['full_name'])) ?: [];
$initials = mb_strtoupper(mb_substr($parts[0] ?? '?', 0, 1) . (count($parts) > 1 ? mb_substr($parts[count($parts) - 1], 0, 1) : ''));
$supporterId = (int)$supporter['id'];
?>
<div class="detail-hero">
  <span class="avatar avatar-md" aria-hidden="true"><?= e($initials) ?></span>
  <div class="detail-identity">
    <h2><?= e($supporter['full_name']) ?></h2>
    <div class="detail-meta">
      <code><?= e($supporter['supporter_no']) ?></code>
      <span class="badge text-bg-<?= $statusBadge[$supporter['contact_status']] ?? 'light' ?>"><?= e(str_replace('_', ' ', $supporter['contact_status'])) ?></span>
      <?php if ($supporter['support_level']): ?><span class="badge text-bg-secondary"><?= e($supporter['support_level']) ?></span><?php endif; ?>
      <span>Registered <?= e(date('d M Y', strtotime($supporter['registration_date']))) ?></span>
    </div>
  </div>
  <div class="detail-actions">
    <a href="<?= e(url('supporters/' . $supporterId . '/edit')) ?>" class="btn btn-outline-primary btn-sm">Edit</a>
    <?php if (Auth::hasRole('super_admin', 'campaign_director', 'data_manager')): ?>
    <form method="post" action="<?= e(url('supporters/' . $supporterId . '/status')) ?>" data-confirm="Deactivate this supporter record?">
      <?= Csrf::field() ?>
      <button class="btn btn-outline-danger btn-sm">Deactivate</button>
    </form>
    <?php endif; ?>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-4">
    <div class="vts-card p-4 mb-3">
      <h5 class="form-section-title">Profile</h5>
      <dl class="detail-list">
        <dt>Phone</dt><dd><?= e($supporter['phone'] ?? '—') ?></dd>
        <dt>Email</dt><dd><?= e($supporter['email'] ?? '—') ?></dd>
        <dt>Gender</dt><dd><?= e($supporter['gender'] ?? '—') ?></dd>
        <dt>Date of birth</dt><dd><?= e($supporter['date_of_birth'] ?? '—') ?></dd>
        <dt>State</dt><dd><?= e($supporter['state_name'] ?? '—') ?></dd>
        <dt>LGA</dt><dd><?= e($supporter['lga_name'] ?? '—') ?></dd>
        <dt>Ward</dt><dd><?= e($supporter['ward_name'] ?? '—') ?></dd>
        <dt>Polling unit</dt><dd><?= e($supporter['pu_name'] ?? '—') ?></dd>
        <dt>Campaign area</dt><dd><?= e($supporter['area_name'] ?? '—') ?></dd>
        <dt>Agent</dt><dd><?= e($supporter['agent_name'] ?? '—') ?></dd>
        <dt>Comms preference</dt><dd><?= e($supporter['communication_pref'] ?? '—') ?></dd>
        <dt>Source</dt><dd><?= e($supporter['registration_source'] ?? '—') ?></dd>
        <dt>Follow-up</dt><dd><?= e(str_replace('_', ' ', $supporter['follow_up_status'])) ?></dd>
        <dt>Consent</dt><dd><?= (int)$supporter['consent_given'] === 1 ? 'Yes' : 'No' ?></dd>
      </dl>
      <?php if ($supporter['address']): ?>
        <div class="small text-muted mt-3"><strong class="text-body">Address:</strong> <?= e($supporter['address']) ?></div>
      <?php endif; ?>
      <?php if ($supporter['notes']): ?>
        <div class="small text-muted mt-2"><strong class="text-body">Notes:</strong> <?= nl2br(e($supporter['notes'])) ?></div>
      <?php endif; ?>
    </div>

    <div class="vts-card">
      <div class="card-header-custom"><span>Activity history</span></div>
      <?php if (empty($history)): ?>
        <div class="vts-empty compact">
          <span class="vts-empty-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
          </span>
          <h5>No activity yet</h5>
          <p>Changes to this supporter will be listed here.</p>
        </div>
      <?php else: ?>
      <ul class="list-unstyled small mb-0 p-3 scroll-list">
        <?php foreach ($history as $h): ?>
          <li class="mb-2 pb-2 border-bottom">
            <span class="badge text-bg-light"><?= e($h['action']) ?></span>
            <div class="text-muted mt-1"><?= e($h['details'] ?? '') ?> <span class="text-nowrap">· <?= e(date('d M H:i', strtotime($h['created_at']))) ?></span></div>
          </li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="vts-card mb-3">
      <div class="card-header-custom"><span>Canvassing records</span></div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead><tr><th scope="col">Date</th><th scope="col">Type</th><th scope="col">Outcome</th><th scope="col">Agent</th><th scope="col">Notes</th></tr></thead>
          <tbody>
          <?php if (empty($canvassing)): ?>
            <tr><td colspan="5">
              <div class="vts-empty compact">
                <span class="vts-empty-icon" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M9 15l2 2 4-4"/></svg>
                </span>
                <h5>No canvassing recorded</h5>
                <p>Field contact with this supporter will appear here.</p>
              </div>
            </td></tr>
          <?php else: foreach ($canvassing as $c): ?>
            <tr>
              <td class="small text-nowrap"><?= e(date('d M Y H:i', strtotime($c['activity_date']))) ?></td>
              <td><span class="badge text-bg-light"><?= e($c['activity_type']) ?></span></td>
              <td><span class="badge text-bg-<?= $c['outcome'] === 'contacted' ? 'success' : ($c['outcome'] === 'opted_out' ? 'danger' : 'secondary') ?>"><?= e(str_replace('_', ' ', $c['outcome'])) ?></span></td>
              <td class="small"><?= e($c['agent_name'] ?? $c['user_first'] ?? '—') ?></td>
              <td class="small text-muted"><?= e($c['outcome_detail'] ?? '') ?></td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="vts-card">
      <div class="card-header-custom">
        <span>Follow-ups</span>
        <a href="<?= e(url('followups/create')) ?>?supporter_id=<?= $supporterId ?>" class="btn btn-sm btn-primary">+ Follow-up</a>
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead><tr><th scope="col">Title</th><th scope="col">Priority</th><th scope="col">Due</th><th scope="col">Status</th><th scope="col">Agent</th></tr></thead>
          <tbody>
          <?php if (empty($followups)): ?>
            <tr><td colspan="5">
              <div class="vts-empty compact">
                <span class="vts-empty-icon" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M4 17l6-6-6-6M12 19h8"/></svg>
                </span>
                <h5>No follow-ups</h5>
                <p>Schedule a follow-up to keep this contact warm.</p>
              </div>
            </td></tr>
          <?php else: foreach ($followups as $f): ?>
            <tr>
              <td><?= e($f['title']) ?></td>
              <td><span class="badge text-bg-<?= $f['priority'] === 'urgent' ? 'danger' : ($f['priority'] === 'high' ? 'warning' : 'light') ?>"><?= e($f['priority']) ?></span></td>
              <td class="small"><?= e($f['due_date'] ? date('d M Y', strtotime($f['due_date'])) : '—') ?></td>
              <td><span class="badge text-bg-<?= $f['status'] === 'completed' ? 'success' : ($f['status'] === 'cancelled' ? 'light' : 'info') ?>"><?= e(str_replace('_', ' ', $f['status'])) ?></span></td>
              <td class="small"><?= e($f['agent_name'] ?? '—') ?></td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
