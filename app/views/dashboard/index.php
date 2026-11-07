<?php
/** @var array|null $campaign @var array $stats @var array $contactStatuses
 *  @var array $canvassingOutcomes @var array $followupStatuses @var array $weeklyActivity
 *  @var array $areaBreakdown @var array $recentActivity @var array $upcomingEvents
 *  @var array $openIncidents @var array $geoCoverage */
use Vts\Core\Auth;

$hour = (int)date('H');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$viewer = Auth::user();
$viewerName = trim((string)($viewer['first_name'] ?? ''));
if ($viewerName === '') { $viewerName = 'there'; }
$canField = $viewer && Auth::hasRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator', 'field_agent');

$outcomeBadge = [
    'contacted' => 'success', 'no_response' => 'warning', 'follow_up_required' => 'info',
    'opted_out' => 'danger', 'unavailable' => 'secondary', 'requested_info' => 'primary', 'other' => 'light',
];
$severityBadge = ['critical' => 'danger', 'high' => 'warning', 'medium' => 'info', 'low' => 'secondary'];
?>
<?php if (!$campaign): ?>
<div class="vts-card">
  <div class="vts-empty">
    <div class="vts-empty-icon">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 21V4"/><path d="M4 4h13l-2 3 2 3H4"/></svg>
    </div>
    <h5>Create your first campaign</h5>
    <p>Set up a campaign to start organizing supporters, agents and field operations in one place.</p>
    <a href="<?= e(url('campaigns/create')) ?>" class="btn btn-primary mt-2">Create campaign</a>
  </div>
</div>
<?php else: ?>

<?php
$s = $stats;
$statusData = array_values(array_map(fn($r) => (int)$r['value'], $contactStatuses));
$statusLabels = array_map(fn($r) => (string)$r['label'], $contactStatuses);
$outcomeData = array_values(array_map(fn($r) => (int)$r['value'], $canvassingOutcomes));
$outcomeLabels = array_map(fn($r) => (string)$r['label'], $canvassingOutcomes);
$fuData = array_values(array_map(fn($r) => (int)$r['value'], $followupStatuses));
$fuLabels = array_map(fn($r) => (string)$r['label'], $followupStatuses);
$weekDays = array_map(fn($r) => (string)$r['day'], $weeklyActivity);
$weekValues = array_map(fn($r) => (int)$r['value'], $weeklyActivity);
$areaLabels = array_map(fn($r) => (string)$r['label'], $areaBreakdown);
$areaValues = array_map(fn($r) => (int)$r['value'], $areaBreakdown);
$statusTotal = array_sum($statusData);
$outcomeTotal = array_sum($outcomeData);
$fuTotal = array_sum($fuData);
$weekTotal = array_sum($weekValues);
$areaTotal = array_sum($areaValues);
$js = fn($value) => json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>

<section class="command-band mb-4">
  <div class="band-copy">
    <div class="band-eyebrow"><span class="status-dot" aria-hidden="true"></span> Campaign command centre</div>
    <h2 class="band-title"><?= e($greeting) ?>, <?= e($viewerName) ?>.</h2>
    <p class="band-sub"><?= e($campaign['name']) ?> is live — here is the latest picture across contacts, field coverage and follow-ups.</p>
  </div>
  <div class="band-actions">
    <?php if ($canField): ?>
      <a href="<?= e(url('supporters/create')) ?>" class="btn btn-light">Register supporter</a>
      <a href="<?= e(url('canvassing/create')) ?>" class="btn btn-outline-light">Record canvassing</a>
    <?php else: ?>
      <a href="<?= e(url('reports')) ?>" class="btn btn-light">View reports</a>
    <?php endif; ?>
  </div>
</section>

<div class="row g-3 mb-4">
  <div class="col-6 col-md-4 col-xl-3">
    <div class="stat-card d-flex align-items-center justify-content-between gap-3">
      <div>
        <div class="stat-label">Total contacts</div>
        <div class="stat-value"><?= number_format($s['total_contacts']) ?></div>
        <div class="stat-meta">All registered supporters</div>
      </div>
      <div class="stat-icon bg-primary-subtle"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl-3">
    <div class="stat-card d-flex align-items-center justify-content-between gap-3">
      <div>
        <div class="stat-label">New (30 days)</div>
        <div class="stat-value"><?= number_format($s['new_contacts_30d']) ?></div>
        <div class="stat-meta">Rolling 30-day intake</div>
      </div>
      <div class="stat-icon bg-success-subtle"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/></svg></div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl-3">
    <div class="stat-card d-flex align-items-center justify-content-between gap-3">
      <div>
        <div class="stat-label">Active agents</div>
        <div class="stat-value"><?= number_format($s['active_agents']) ?></div>
        <div class="stat-meta">Field force currently active</div>
      </div>
      <div class="stat-icon bg-info-subtle"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg></div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl-3">
    <div class="stat-card d-flex align-items-center justify-content-between gap-3">
      <div>
        <div class="stat-label">Contacts reached</div>
        <div class="stat-value"><?= number_format($s['contacts_reached']) ?></div>
        <div class="stat-meta">Supporters with a logged interaction</div>
      </div>
      <div class="stat-icon bg-warning-subtle"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 2 .7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.2a2 2 0 0 1 2.1-.5c.9.3 1.9.6 2.8.7a2 2 0 0 1 1.7 2z"/></svg></div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl-3">
    <div class="stat-card d-flex align-items-center justify-content-between gap-3">
      <div>
        <div class="stat-label">Open follow-ups</div>
        <div class="stat-value"><?= number_format($s['pending_followups']) ?></div>
        <div class="stat-meta">Pending or in progress</div>
      </div>
      <div class="stat-icon bg-danger-subtle"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg></div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl-3">
    <div class="stat-card d-flex align-items-center justify-content-between gap-3">
      <div>
        <div class="stat-label">Completed follow-ups</div>
        <div class="stat-value"><?= number_format($s['completed_followups']) ?></div>
        <div class="stat-meta">Closed successfully</div>
      </div>
      <div class="stat-icon bg-success-subtle"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M22 11.1V12a10 10 0 1 1-5.9-9.1"/><path d="M22 4L12 14l-3-3"/></svg></div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl-3">
    <div class="stat-card d-flex align-items-center justify-content-between gap-3">
      <div>
        <div class="stat-label">Canvassing today</div>
        <div class="stat-value"><?= number_format($s['canvassing_today']) ?></div>
        <div class="stat-meta">Visits logged since midnight</div>
      </div>
      <div class="stat-icon bg-primary-subtle"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/></svg></div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl-3">
    <div class="stat-card d-flex align-items-center justify-content-between gap-3">
      <div>
        <div class="stat-label">Geographic coverage</div>
        <div class="stat-value"><?= (int)$s['coverage_lgas'] ?>/<?= (int)$s['total_lgas'] ?></div>
        <div class="stat-meta">LGAs with registered supporters</div>
      </div>
      <div class="stat-icon bg-info-subtle"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 20l-7-3V4l7 3 6-3 7 3v13l-7-3-6 3z"/><path d="M9 20V7M15 4v13"/></svg></div>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-lg-4">
    <div class="vts-card h-100">
      <div class="card-header-custom">
        <span>Contact status</span>
        <a href="<?= e(url('supporters')) ?>">View supporters</a>
      </div>
      <?php if ($statusTotal > 0): ?>
        <div class="chart-wrap"><canvas id="contactStatusChart" height="220" role="img" aria-label="Contact status breakdown"></canvas></div>
      <?php else: ?>
        <div class="chart-empty">No contact status data yet.</div>
      <?php endif; ?>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="vts-card h-100">
      <div class="card-header-custom">
        <span>Canvassing outcomes</span>
        <a href="<?= e(url('canvassing')) ?>">View activity</a>
      </div>
      <?php if ($outcomeTotal > 0): ?>
        <div class="chart-wrap"><canvas id="outcomeChart" height="220" role="img" aria-label="Canvassing outcomes"></canvas></div>
      <?php else: ?>
        <div class="chart-empty">No canvassing activity recorded yet.</div>
      <?php endif; ?>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="vts-card h-100">
      <div class="card-header-custom">
        <span>Follow-up status</span>
        <a href="<?= e(url('followups')) ?>">View follow-ups</a>
      </div>
      <?php if ($fuTotal > 0): ?>
        <div class="chart-wrap"><canvas id="followupChart" height="220" role="img" aria-label="Follow-up status breakdown"></canvas></div>
      <?php else: ?>
        <div class="chart-empty">No follow-ups created yet.</div>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-lg-7">
    <div class="vts-card h-100">
      <div class="card-header-custom">
        <span>Field activity — last 7 days</span>
        <a href="<?= e(url('reports')) ?>">Reports</a>
      </div>
      <?php if ($weekTotal > 0): ?>
        <div class="chart-wrap"><canvas id="weeklyChart" height="260" role="img" aria-label="Field activity over the last seven days"></canvas></div>
      <?php else: ?>
        <div class="chart-empty">No field activity in the last 7 days.</div>
      <?php endif; ?>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="vts-card h-100">
      <div class="card-header-custom">
        <span>Contacts by LGA (top 10)</span>
        <a href="<?= e(url('geography')) ?>">Geography</a>
      </div>
      <?php if ($areaTotal > 0): ?>
        <div class="chart-wrap"><canvas id="areaChart" height="260" role="img" aria-label="Contacts by local government area"></canvas></div>
      <?php else: ?>
        <div class="chart-empty">No geographic contact data yet.</div>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="vts-card">
  <div class="card-header-custom">
    <span>Recent field activity</span>
    <a href="<?= e(url('canvassing')) ?>">View all</a>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr>
        <th scope="col">Date</th><th scope="col">Supporter</th><th scope="col">Agent</th><th scope="col">Type</th><th scope="col">Outcome</th>
      </tr></thead>
      <tbody>
      <?php if (empty($recentActivity)): ?>
        <tr><td colspan="5"><div class="vts-empty py-4"><p>No field activity recorded yet.</p></div></td></tr>
      <?php else: foreach ($recentActivity as $act): ?>
        <tr>
          <td class="text-nowrap small text-muted"><?= e(date('d M Y · H:i', strtotime($act['activity_date']))) ?></td>
          <td class="fw-semibold"><?= e($act['supporter_name'] ?? '—') ?></td>
          <td><?= e($act['agent_name'] ?? $act['user_first'] ?? '—') ?></td>
          <td><span class="badge text-bg-light"><?= e(str_replace('_', ' ', $act['activity_type'])) ?></span></td>
          <td><span class="badge text-bg-<?= $outcomeBadge[$act['outcome']] ?? 'secondary' ?>"><?= e(str_replace('_', ' ', $act['outcome'])) ?></span></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="row g-3 mt-1">
  <div class="col-lg-6">
    <div class="vts-card h-100">
      <div class="card-header-custom">
        <span>Upcoming events</span>
        <a href="<?= e(url('events')) ?>">View all</a>
      </div>
      <?php if (empty($upcomingEvents)): ?>
        <div class="vts-empty py-4"><p>No upcoming events scheduled.</p></div>
      <?php else: ?>
      <div class="list-group list-group-flush">
        <?php foreach ($upcomingEvents as $ev): ?>
        <a href="<?= e(url('events/' . $ev['id'])) ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-3">
          <div>
            <div class="fw-semibold small"><?= e($ev['name']) ?></div>
            <div class="text-muted text-75"><?= e(date('D, d M Y g:i A', strtotime($ev['starts_at']))) ?> &middot; <?= e(str_replace('_', ' ', $ev['event_type'])) ?></div>
          </div>
          <span class="badge text-bg-success text-nowrap"><?= (int)$ev['attended_count'] ?> attended</span>
        </a>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="vts-card h-100">
      <div class="card-header-custom">
        <span>Open incidents</span>
        <a href="<?= e(url('incidents')) ?>">View all</a>
      </div>
      <?php if (empty($openIncidents)): ?>
        <div class="vts-empty py-4"><p>No open incidents. All clear.</p></div>
      <?php else: ?>
      <div class="list-group list-group-flush">
        <?php foreach ($openIncidents as $inc): ?>
        <a href="<?= e(url('incidents/' . $inc['id'])) ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-3">
          <div>
            <div class="fw-semibold small"><?= e($inc['title']) ?></div>
            <div class="text-muted text-75"><?= e(str_replace('_', ' ', $inc['category'])) ?></div>
          </div>
          <span class="badge text-bg-<?= $severityBadge[$inc['severity']] ?? 'secondary' ?> text-nowrap"><?= e($inc['severity']) ?></span>
        </a>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php if (!empty($geoCoverage)): ?>
<div class="vts-card mt-3">
  <div class="card-header-custom">
    <span>Geographic coverage by state</span>
    <a href="<?= e(url('geography')) ?>">Manage geography</a>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead><tr>
        <th scope="col">State</th><th scope="col">LGAs covered</th><th scope="col">Wards</th><th scope="col">Polling units</th><th scope="col">Supporters</th>
      </tr></thead>
      <tbody>
      <?php foreach ($geoCoverage as $g): ?>
        <tr>
          <td class="fw-semibold"><?= e($g['state_name']) ?></td>
          <td><?= number_format((int)$g['lgas_covered']) ?></td>
          <td><?= number_format((int)$g['wards_covered']) ?></td>
          <td><?= number_format((int)$g['pus_covered']) ?></td>
          <td><?= number_format((int)$g['supporters']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
  if (!window.Chart) { return; }
  var instances = {};
  var palette = ['#2563eb', '#06b6d4', '#0d9488', '#f59e0b', '#ef4444', '#8b5cf6', '#14b8a6', '#f97316'];

  function build() {
    var css = getComputedStyle(document.documentElement);
    var token = function (name, fallback) {
      var value = css.getPropertyValue(name).trim();
      return value || fallback;
    };
    var labelColor = token('--vts-chart-label', '#5d6b80');
    var gridColor = token('--vts-chart-grid', 'rgba(15,23,42,.08)');
    var surface = token('--vts-surface', '#ffffff');

    Chart.defaults.color = labelColor;
    Chart.defaults.font.family = '"Inter", "Segoe UI", system-ui, -apple-system, sans-serif';
    Chart.defaults.font.size = 12;

    Object.keys(instances).forEach(function (id) {
      if (instances[id]) { instances[id].destroy(); }
      delete instances[id];
    });

    function mount(id, config) {
      var el = document.getElementById(id);
      if (!el) { return; }
      instances[id] = new Chart(el, config);
    }

    var legend = {
      position: 'bottom',
      labels: { usePointStyle: true, pointStyle: 'circle', boxWidth: 8, boxHeight: 8, padding: 14, color: labelColor }
    };
    var yScale = { beginAtZero: true, ticks: { precision: 0, color: labelColor }, grid: { color: gridColor } };
    var xScale = { grid: { display: false }, ticks: { color: labelColor } };

    mount('contactStatusChart', {
      type: 'doughnut',
      data: {
        labels: <?= $js($statusLabels) ?>,
        datasets: [{ data: <?= $js($statusData) ?>, backgroundColor: palette, borderColor: surface, borderWidth: 2, hoverOffset: 6 }]
      },
      options: { cutout: '62%', plugins: { legend: legend } }
    });

    mount('outcomeChart', {
      type: 'bar',
      data: {
        labels: <?= $js($outcomeLabels) ?>,
        datasets: [{ label: 'Activities', data: <?= $js($outcomeData) ?>, backgroundColor: '#2563eb', borderRadius: 7, maxBarThickness: 36 }]
      },
      options: { plugins: { legend: { display: false } }, scales: { y: yScale, x: xScale } }
    });

    mount('followupChart', {
      type: 'pie',
      data: {
        labels: <?= $js($fuLabels) ?>,
        datasets: [{ data: <?= $js($fuData) ?>, backgroundColor: palette, borderColor: surface, borderWidth: 2, hoverOffset: 6 }]
      },
      options: { plugins: { legend: legend } }
    });

    mount('weeklyChart', {
      type: 'line',
      data: {
        labels: <?= $js($weekDays) ?>,
        datasets: [{
          label: 'Activities', data: <?= $js($weekValues) ?>,
          borderColor: '#0891b2', backgroundColor: 'rgba(8,145,178,.14)',
          fill: true, tension: .38, borderWidth: 2,
          pointBackgroundColor: '#0891b2', pointBorderColor: surface, pointRadius: 3
        }]
      },
      options: { plugins: { legend: { display: false } }, interaction: { intersect: false, mode: 'index' }, scales: { y: yScale, x: xScale } }
    });

    mount('areaChart', {
      type: 'bar',
      data: {
        labels: <?= $js($areaLabels) ?>,
        datasets: [{ label: 'Contacts', data: <?= $js($areaValues) ?>, backgroundColor: '#0d9488', borderRadius: 7, maxBarThickness: 22 }]
      },
      options: {
        indexAxis: 'y',
        plugins: { legend: { display: false } },
        scales: {
          x: { beginAtZero: true, ticks: { precision: 0, color: labelColor }, grid: { color: gridColor } },
          y: { grid: { display: false }, ticks: { color: labelColor } }
        }
      }
    });
  }

  build();
  document.addEventListener('vts:themechange', build);
});
</script>

<?php endif; ?>
