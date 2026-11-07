<?php
/** @var array $campaign @var array $stats @var array $areas */
use Vts\Core\Csrf;

$statusBadge = ['active' => 'success', 'draft' => 'secondary', 'completed' => 'primary', 'paused' => 'warning', 'archived' => 'dark'];
$campaignId = (int)$campaign['id'];
?>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="vts-card p-4 text-center mb-3">
      <?php if (!empty($campaign['photo_path'])): ?>
        <img src="<?= e(asset('uploads/' . $campaign['photo_path'])) ?>" alt="" class="rounded-circle mx-auto mb-3 profile-photo">
      <?php else: ?>
        <span class="avatar avatar-lg mx-auto mb-3" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($campaign['name'], 0, 1))) ?></span>
      <?php endif; ?>
      <h4 class="h5 mb-1"><?= e($campaign['name']) ?></h4>
      <div class="text-muted small"><?= e($campaign['aspirant_name'] ?? 'No aspirant') ?></div>
      <div class="mt-2">
        <span class="badge text-bg-<?= $statusBadge[$campaign['status']] ?? 'secondary' ?>"><?= e($campaign['status']) ?></span>
        <?php if ((int)$campaign['is_primary'] === 1): ?><span class="badge text-bg-primary">Primary</span><?php endif; ?>
      </div>
    </div>

    <div class="vts-card p-4">
      <h5 class="form-section-title">Campaign details</h5>
      <dl class="detail-list">
        <dt>Position</dt><dd><?= e($campaign['position']) ?></dd>
        <dt>Election</dt><dd><?= e(ucfirst($campaign['election_type'])) ?></dd>
        <dt>Starts</dt><dd><?= e(date('d M Y', strtotime($campaign['start_date']))) ?></dd>
        <dt>Ends</dt><dd><?= $campaign['end_date'] ? e(date('d M Y', strtotime($campaign['end_date']))) : '—' ?></dd>
      </dl>
      <form method="post" action="<?= e(url('campaigns/' . $campaignId . '/status')) ?>" class="mt-3 d-flex gap-2">
        <?= Csrf::field() ?>
        <select name="status" class="form-select form-select-sm mw-140" onchange="this.form.submit()" aria-label="Campaign status">
          <?php foreach (['draft', 'active', 'paused', 'completed', 'archived'] as $st): ?>
            <option value="<?= e($st) ?>" <?= $campaign['status'] === $st ? 'selected' : '' ?>><?= e(ucfirst($st)) ?></option>
          <?php endforeach; ?>
        </select>
        <button class="btn btn-sm btn-outline-secondary">Update</button>
      </form>
      <div class="d-flex gap-2 mt-2">
        <a href="<?= e(url('campaigns/' . $campaignId . '/team')) ?>" class="btn btn-sm btn-primary flex-fill">Team</a>
        <a href="<?= e(url('campaigns/' . $campaignId . '/edit')) ?>" class="btn btn-sm btn-outline-primary flex-fill">Edit</a>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="row g-3 mb-3">
      <?php
      $statIcons = [
          'supporters' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
          'agents' => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/><path d="M12 11v6M9 14h6"/>',
          'activities' => '<path d="M12 21s-7-5.1-7-11a7 7 0 0 1 14 0c0 5.9-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
          'followups' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
      ];
      foreach ([['supporters', 'Contacts'], ['agents', 'Agents'], ['activities', 'Activities'], ['followups', 'Follow-ups']] as [$key, $label]): ?>
      <div class="col-6 col-md-3">
        <div class="stat-card h-100 d-flex align-items-center justify-content-between">
          <div><div class="stat-label"><?= e($label) ?></div><div class="stat-value"><?= number_format($stats[$key] ?? 0) ?></div></div>
          <div class="stat-icon bg-primary-subtle text-primary"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><?= $statIcons[$key] ?></svg></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php if ($campaign['slogan']): ?><div class="alert alert-primary"><em>“<?= e($campaign['slogan']) ?>”</em></div><?php endif; ?>
    <?php if ($campaign['description']): ?><div class="vts-card p-3 mb-3"><div class="small"><?= nl2br(e($campaign['description'])) ?></div></div><?php endif; ?>

    <div class="vts-card">
      <div class="card-header-custom"><span>Campaign areas</span></div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead><tr><th scope="col">Area</th><th scope="col">State / LGA / Ward</th><th scope="col">Contacts</th></tr></thead>
          <tbody>
          <?php if (empty($areas)): ?>
            <tr><td colspan="3">
              <div class="vts-empty compact">
                <span class="vts-empty-icon" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M9 20l-7-3V4l7 3 6-3 7 3v13l-7-3-6 3z"/><path d="M9 20V7M15 4v13"/></svg>
                </span>
                <h5>No campaign areas defined</h5>
                <p>Campaign areas group states, LGAs and wards into reporting units.</p>
              </div>
            </td></tr>
          <?php else: foreach ($areas as $ar): ?>
            <tr><td class="fw-semibold"><?= e($ar['name']) ?></td><td class="small text-muted"><?= e($ar['description'] ?? '—') ?></td><td>—</td></tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
