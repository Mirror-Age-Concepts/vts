<?php
/** @var array $activity @var array $points @var array $assignments */
$typeBadge = ['field_work' => 'secondary', 'canvassing' => 'primary', 'meeting' => 'info', 'rally' => 'warning', 'community' => 'success', 'supervision' => 'dark', 'other' => 'light'];
$distance = function (array $a, array $b) {
    $r = 6371000; $dLat = deg2rad((float)$b['latitude'] - (float)$a['latitude']); $dLng = deg2rad((float)$b['longitude'] - (float)$a['longitude']);
    $h = sin($dLat / 2) ** 2 + cos(deg2rad((float)$a['latitude'])) * cos(deg2rad((float)$b['latitude'])) * sin($dLng / 2) ** 2;
    return 2 * $r * asin(sqrt($h));
};
$mins = $activity['ended_at'] ? max(0, (int)round((strtotime($activity['ended_at']) - strtotime($activity['started_at'])) / 60)) : null;
?>
<div class="detail-hero">
  <span class="page-head-icon" aria-hidden="true">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 21s-7-5.1-7-11a7 7 0 0 1 14 0c0 5.9-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
  </span>
  <div class="detail-identity">
    <h2><?= e($activity['agent_name'] ?? 'Field activity') ?></h2>
    <div class="detail-meta">
      <span class="badge text-bg-<?= $typeBadge[$activity['activity_type']] ?? 'secondary' ?>"><?= e(str_replace('_', ' ', $activity['activity_type'])) ?></span>
      <span class="badge text-bg-<?= $activity['status'] === 'started' ? 'success' : 'secondary' ?>"><?= e($activity['status']) ?></span>
      <?php if (!empty($activity['agent_code'])): ?><code><?= e($activity['agent_code']) ?></code><?php endif; ?>
      <span><?= e(date('d M Y H:i', strtotime($activity['started_at']))) ?></span>
    </div>
  </div>
  <div class="detail-actions">
    <a href="<?= e(url('field-activities')) ?>" class="btn btn-outline-secondary btn-sm">&larr; Back</a>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-8">
    <div class="vts-card mb-3">
      <div class="card-header-custom"><span>Session details</span></div>
      <div class="p-4">
        <div class="row g-3 small">
          <div class="col-md-4"><div class="text-muted">Started</div><div class="fw-semibold"><?= e(date('d M Y H:i', strtotime($activity['started_at']))) ?></div></div>
          <div class="col-md-4"><div class="text-muted">Ended</div><div class="fw-semibold"><?= $activity['ended_at'] ? e(date('d M Y H:i', strtotime($activity['ended_at']))) : '—' ?></div></div>
          <div class="col-md-4"><div class="text-muted">Duration</div><div class="fw-semibold"><?= $mins === null ? '—' : ($mins >= 60 ? floor($mins / 60) . 'h ' . ($mins % 60) . 'm' : $mins . 'm') ?></div></div>
          <div class="col-md-4"><div class="text-muted">Agent code</div><div class="fw-semibold"><?= e($activity['agent_code'] ?? '—') ?></div></div>
          <div class="col-md-8"><div class="text-muted">Recorded by</div><div class="fw-semibold"><?= e(trim(($activity['user_first'] ?? '') . ' ' . ($activity['user_last'] ?? '')) ?: '—') ?></div></div>
        </div>
        <?php if ($activity['notes']): ?><div class="small p-3 mt-3 card-surface-2 rounded border"><?= e($activity['notes']) ?></div><?php endif; ?>
      </div>
    </div>

    <div class="vts-card">
      <div class="card-header-custom"><span>GPS trail (<?= count($points) ?>)</span></div>
      <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
          <thead><tr><th scope="col">#</th><th scope="col">Captured</th><th scope="col">Latitude</th><th scope="col">Longitude</th><th scope="col">Accuracy</th><th scope="col">Distance</th></tr></thead>
          <tbody>
          <?php if (empty($points)): ?>
            <tr><td colspan="6">
              <div class="vts-empty compact">
                <span class="vts-empty-icon" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M12 21s-7-5.1-7-11a7 7 0 0 1 14 0c0 5.9-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
                </span>
                <h5>No GPS points</h5>
                <p>No location fixes were captured during this session.</p>
              </div>
            </td></tr>
          <?php else: foreach ($points as $i => $p): ?>
            <tr>
              <td class="text-muted small"><?= $i + 1 ?></td>
              <td class="small text-nowrap"><?= e(date('d M Y H:i:s', strtotime($p['captured_at']))) ?></td>
              <td class="small font-monospace"><?= e($p['latitude']) ?></td>
              <td class="small font-monospace"><?= e($p['longitude']) ?></td>
              <td class="small"><?= $p['accuracy_m'] !== null ? e(round((float)$p['accuracy_m'], 1)) . ' m' : '—' ?></td>
              <td class="small"><?= $i === 0 ? 'start' : e(round($distance($points[$i - 1], $p) / 1000, 2)) . ' km' ?></td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="vts-card mb-3">
      <div class="card-header-custom"><span>Assigned areas</span></div>
      <div class="p-3">
        <?php if (empty($assignments)): ?>
          <div class="text-muted small">No active geographic assignments for this agent.</div>
        <?php else: ?>
          <ul class="list-unstyled small mb-0">
            <?php foreach ($assignments as $as): ?>
              <li class="mb-2 pb-2 border-bottom">
                <?php if ($as['area_name']): ?><span class="badge text-bg-light border"><?= e($as['area_name']) ?></span><?php endif; ?>
                <div class="mt-1"><?= e($as['lga_name'] ?? '') ?><?= $as['ward_name'] ? ' / ' . e($as['ward_name']) : '' ?><?= $as['pu_name'] ? ' / ' . e($as['pu_name']) : '' ?></div>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
    </div>
    <div class="vts-card p-3">
      <div class="small text-muted"><strong class="text-body">Privacy note:</strong> GPS is only captured while an agent runs an authorized field activity. It is used to support campaign field operations and is never used to covertly track supporters or individuals.</div>
    </div>
  </div>
</div>
