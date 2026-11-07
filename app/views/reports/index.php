<?php
/** @var array|null $campaign @var array $summary @var array $lgaBreakdown @var array $agentPerformance
 *  @var array $weeklyTrend @var array $filters @var array $states @var array $lgas @var array $wards @var array $pus @var array $agents */
?>
<?php if (!$campaign): ?>
  <div class="vts-card p-5 text-center text-muted">Create a campaign to generate reports.</div>
<?php else: ?>
<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-label">Total contacts</div><div class="stat-value"><?= number_format($summary['total_supporters']) ?></div></div></div>
  <div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-label">Contacts reached</div><div class="stat-value"><?= number_format($summary['supporters_contacted']) ?></div></div></div>
  <div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-label">Strong support</div><div class="stat-value"><?= number_format($summary['strong_support']) ?></div></div></div>
  <div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-label">Follow-up completion</div><div class="stat-value"><?= $summary['followup_rate'] ?>%</div></div></div>
</div>

<form class="vts-card p-3 mb-3 no-print" method="get">
  <div class="row g-2 align-items-end">
    <div class="col-6 col-lg-2"><label class="form-label small mb-1">From</label><input type="date" name="from" class="form-control" value="<?= e($filters['from']) ?>"></div>
    <div class="col-6 col-lg-2"><label class="form-label small mb-1">To</label><input type="date" name="to" class="form-control" value="<?= e($filters['to']) ?>"></div>
    <div class="col-6 col-lg-2"><label class="form-label small mb-1">State</label>
      <select name="state" class="form-select" onchange="this.form.submit()"><option value="">All states</option>
        <?php foreach ($states as $st): ?><option value="<?= (int)$st['id'] ?>" <?= (int)$filters['state'] === (int)$st['id'] ? 'selected' : '' ?>><?= e($st['name']) ?></option><?php endforeach; ?>
      </select></div>
    <div class="col-6 col-lg-2"><label class="form-label small mb-1">LGA</label>
      <select name="lga" class="form-select" onchange="this.form.submit()"><option value="">All LGAs</option>
        <?php foreach ($lgas as $l): ?><option value="<?= (int)$l['id'] ?>" <?= (int)$filters['lga'] === (int)$l['id'] ? 'selected' : '' ?>><?= e($l['name']) ?></option><?php endforeach; ?>
      </select></div>
    <div class="col-6 col-lg-2"><label class="form-label small mb-1">Ward</label>
      <select name="ward" class="form-select" onchange="this.form.submit()"><option value="">All wards</option>
        <?php foreach ($wards as $w): ?><option value="<?= (int)$w['id'] ?>" <?= (int)$filters['ward'] === (int)$w['id'] ? 'selected' : '' ?>><?= e($w['name']) ?></option><?php endforeach; ?>
      </select></div>
    <div class="col-6 col-lg-2"><label class="form-label small mb-1">Polling unit</label>
      <select name="pu" class="form-select"><option value="">All PUs</option>
        <?php foreach ($pus as $p): ?><option value="<?= (int)$p['id'] ?>" <?= (int)$filters['pu'] === (int)$p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option><?php endforeach; ?>
      </select></div>
    <div class="col-6 col-lg-2"><label class="form-label small mb-1">Agent</label>
      <select name="agent" class="form-select"><option value="">All agents</option>
        <?php foreach ($agents as $a): ?><option value="<?= (int)$a['id'] ?>" <?= (int)$filters['agent'] === (int)$a['id'] ? 'selected' : '' ?>><?= e($a['full_name']) ?></option><?php endforeach; ?>
      </select></div>
    <div class="col-12 col-lg-2 d-flex gap-2">
      <button class="btn btn-primary btn-sm flex-fill">Apply</button>
      <a href="<?= e(url('reports')) ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
    </div>
  </div>
</form>

<div class="d-flex flex-wrap gap-2 mb-3 no-print">
  <a href="<?= e(url('reports/export/supporters')) ?>" class="btn btn-outline-primary btn-sm">Export supporters CSV</a>
  <a href="<?= e(url('reports/export/canvassing')) ?>" class="btn btn-outline-primary btn-sm">Export canvassing CSV</a>
  <a href="<?= e(url('reports/export/followups')) ?>" class="btn btn-outline-primary btn-sm">Export follow-ups CSV</a>
  <a href="<?= e(url('reports/export/incidents')) ?>" class="btn btn-outline-primary btn-sm">Export incidents CSV</a>
  <a href="<?= e(url('reports/export/communications')) ?>" class="btn btn-outline-primary btn-sm">Export comms CSV</a>
  <a href="<?= e(url('reports/export/events')) ?>" class="btn btn-outline-primary btn-sm">Export events CSV</a>
  <button class="btn btn-outline-secondary btn-sm" onclick="window.print()">🖨 Print report</button>
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="vts-card mb-3">
      <div class="card-header-custom">Weekly field activity trend</div>
      <div class="p-3"><canvas id="trendChart" height="220"></canvas></div>
    </div>
    <div class="vts-card">
      <div class="card-header-custom">Support disposition by LGA</div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead><tr><th>LGA</th><th class="text-center">Total</th><th class="text-center">Strong</th><th class="text-center">Contacted</th></tr></thead>
          <tbody>
          <?php foreach ($lgaBreakdown as $r): ?>
            <tr>
              <td><?= e($r['lga']) ?></td>
              <td class="text-center"><?= number_format((int)$r['total']) ?></td>
              <td class="text-center"><?= number_format((int)$r['strong']) ?></td>
              <td class="text-center"><?= number_format((int)$r['contacted']) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="vts-card">
      <div class="card-header-custom">Agent performance</div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead><tr><th>Agent</th><th class="text-center">Assigned</th><th class="text-center">Activities</th><th class="text-center">Contacts</th><th class="text-center">Follow-ups done</th></tr></thead>
          <tbody>
          <?php foreach ($agentPerformance as $a): ?>
            <tr>
              <td><?= e($a['full_name']) ?><div><code class="small"><?= e($a['agent_code']) ?></code></div></td>
              <td class="text-center"><?= number_format((int)$a['assigned']) ?></td>
              <td class="text-center"><?= number_format((int)$a['activities']) ?></td>
              <td class="text-center"><?= number_format((int)$a['contacts_made']) ?></td>
              <td class="text-center"><?= number_format((int)$a['followups_completed']) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script>
new Chart(document.getElementById('trendChart'), { type: 'bar', data: {
  labels: <?= json_encode(array_map(fn($w) => date('d M', strtotime($w['week_start'])), $weeklyTrend)) ?>,
  datasets: [{ label: 'Field activities', data: <?= json_encode(array_map(fn($w) => (int)$w['activities'], $weeklyTrend)) ?>, backgroundColor: '#0055d0', borderRadius: 6, maxBarThickness: 34 }]
}, options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, x: { grid: { display: false } } } }});
</script>
<?php endif; ?>
