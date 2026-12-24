<?php
/** @var array $sources @var array $recentImports @var array $years @var int $selectedYear @var array $dashboard */
use Vts\Core\Auth;
use Vts\Core\Csrf;
$canManage = Auth::hasRole('super_admin', 'campaign_director', 'data_manager');
$fmtVoters = static fn($v): string => $v === null || $v === '' ? 'Pending verification' : number_format((int)$v);
$rec = $dashboard['reconciliation'] ?? [];
$recStatus = (string)($rec['status'] ?? 'not_available');
$recBadge = ['reconciled' => 'success', 'mismatch' => 'danger', 'partial' => 'warning'][$recStatus] ?? 'secondary';
?>
<div class="row g-3">
  <div class="col-12"><div class="alert alert-warning mb-0"><strong>Data integrity rule:</strong> Only official INEC-published registered-voter aggregates may be imported. Do not enter fabricated figures. Records remain <span class="badge text-bg-secondary">pending verification</span> until an authorized admin verifies the source. Missing values are shown as pending/missing (not zero). Original uploads are archived privately by SHA-256 checksum.</div></div>
  <div class="col-12"><div class="d-flex gap-2 flex-wrap"><a class="btn btn-outline-primary btn-sm" href="<?= e(url('geography/inec-sources/registry')) ?>">Source registry &amp; monitoring</a><span class="small text-muted align-self-center">Register/test/monitor official INEC sources (no auto-publish).</span></div></div>
  <div class="col-12"><div class="vts-card"><div class="card-header-custom"><span><?= (int)$selectedYear ?> registered-voter coverage &amp; reconciliation</span><span class="badge text-bg-<?= $recBadge ?>"><?= e(str_replace('_', ' ', $recStatus)) ?></span></div>
    <div class="p-3">
      <div class="row g-2 small">
        <div class="col-6 col-md-3"><div class="border rounded p-2 h-100"><div class="text-muted">National registered voters</div><div class="fw-semibold"><?= e($fmtVoters($dashboard['national_registered_voters'] ?? null)) ?></div><div class="text-muted"><?= e((string)($dashboard['national_basis'] ?? '')) ?></div><?php if (($dashboard['national_registered_voters_male'] ?? null) !== null || ($dashboard['published_polling_units'] ?? null) !== null): ?><div class="text-muted">Male <?= e($fmtVoters($dashboard['national_registered_voters_male'] ?? null)) ?> · Female <?= e($fmtVoters($dashboard['national_registered_voters_female'] ?? null)) ?> · PUs <?= e($fmtVoters($dashboard['published_polling_units'] ?? null)) ?></div><?php endif; ?></div></div>
        <div class="col-6 col-md-3"><div class="border rounded p-2 h-100"><div class="text-muted">States covered</div><div class="fw-semibold"><?= (int)($dashboard['states_covered'] ?? 0) ?> / <?= (int)($dashboard['states_expected'] ?? 0) ?></div></div></div>
        <div class="col-6 col-md-3"><div class="border rounded p-2 h-100"><div class="text-muted">FCT coverage</div><div class="fw-semibold"><?= !empty($dashboard['fct']['covered']) ? e($fmtVoters($dashboard['fct']['registered_voters'])) : 'Unavailable' ?></div><div class="text-muted"><?= e((string)($dashboard['fct']['state'] ?? 'FCT')) ?></div></div></div>
        <div class="col-6 col-md-3"><div class="border rounded p-2 h-100"><div class="text-muted">LGAs / wards / PUs covered</div><div class="fw-semibold"><?= (int)($dashboard['lgas_covered'] ?? 0) ?> / <?= (int)($dashboard['wards_covered'] ?? 0) ?> / <?= (int)($dashboard['polling_units_covered'] ?? 0) ?></div></div></div>
        <div class="col-6 col-md-3"><div class="border rounded p-2 h-100"><div class="text-muted">Verified / pending / rejected records</div><div class="fw-semibold"><?= (int)($dashboard['verified_records'] ?? 0) ?> / <?= (int)($dashboard['pending_records'] ?? 0) ?> / <?= (int)($dashboard['rejected_records'] ?? 0) ?></div></div></div>
        <div class="col-6 col-md-3"><div class="border rounded p-2 h-100"><div class="text-muted">PU data coverage</div><div class="fw-semibold"><?= ($dashboard['data_coverage_percent'] ?? null) === null ? 'Unavailable' : e((string)$dashboard['data_coverage_percent']) . '%' ?></div><div class="text-muted"><?= (int)($dashboard['polling_units_covered'] ?? 0) ?> of <?= (int)($dashboard['polling_units_total'] ?? 0) ?> polling units</div></div></div>
        <div class="col-6 col-md-3"><div class="border rounded p-2 h-100"><div class="text-muted">PU rollup vs state records</div><div class="fw-semibold"><?= e($fmtVoters($rec['national_polling_unit_rollup'] ?? null)) ?> / <?= e($fmtVoters($rec['national_state_record_total'] ?? null)) ?></div></div></div>
        <div class="col-6 col-md-3"><div class="border rounded p-2 h-100"><div class="text-muted">State records / conflicts / duplicates</div><div class="fw-semibold"><?= (int)($rec['national_state_records'] ?? 0) ?> / <?= count($rec['conflicts'] ?? []) ?> / <?= (int)($rec['duplicate_current_records'] ?? 0) ?></div></div></div>
        <div class="col-6 col-md-3"><div class="border rounded p-2 h-100"><div class="text-muted">States/FCT sum vs national difference</div><div class="fw-semibold"><?= e($fmtVoters($rec['sum_of_states_and_fct'] ?? null)) ?></div><div class="text-muted">Difference: <?= ($rec['difference_from_national'] ?? null) === null ? 'Pending' : e(number_format((int)$rec['difference_from_national'])) ?></div></div></div>
        <div class="col-6 col-md-3"><div class="border rounded p-2 h-100"><div class="text-muted">Gender reconciliation</div><div class="fw-semibold"><?= ($rec['state_gender_totals_match_national'] ?? null) === null ? 'Pending' : (($rec['state_gender_totals_match_national'] ?? false) ? 'Matches' : 'Mismatch') ?></div><div class="text-muted">State M/F: <?= e($fmtVoters($rec['state_gender_male_total'] ?? null)) ?> / <?= e($fmtVoters($rec['state_gender_female_total'] ?? null)) ?></div></div></div>
      </div>
      <div class="small text-muted mt-2"><?= e((string)($rec['notes'] ?? 'No reconciliation data yet.')) ?></div>
      <?php if (!empty($rec['states_missing_records'])): ?><div class="small text-warning-emphasis mt-1">States without a verified state-level record: <?= e(implode(', ', array_slice($rec['states_missing_records'], 0, 12))) ?><?= count($rec['states_missing_records']) > 12 ? '…' : '' ?></div><?php endif; ?>
      <?php if (!empty($rec['gender_reconciliation']['state_mismatches'])): ?><div class="small text-danger-emphasis mt-1">State gender mismatches: <?= e(implode(', ', array_map(static fn($m) => (string)($m['state'] ?? '?'), $rec['gender_reconciliation']['state_mismatches']))) ?></div><?php endif; ?>
      <?php if (!empty($rec['duplicated_states'])): ?><div class="small text-danger-emphasis mt-1">Duplicated state records: <?= e(implode(', ', $rec['duplicated_states'])) ?></div><?php endif; ?>
    </div>
  </div></div>
  <div class="col-12"><div class="vts-card"><div class="card-header-custom"><span>2023 vs 2027 comparison (verification-aware)</span><span class="badge text-bg-secondary">2027 figures implemented; pending external primary-source confirmation</span></div>
    <div class="p-3">
      <?php $cmp = $comparison ?? []; $cn = $cmp['national'] ?? []; ?>
      <div class="row g-2 small mb-3">
        <div class="col-6 col-md-3"><div class="border rounded p-2 h-100"><div class="text-muted">2023 national (verified baseline)</div><div class="fw-semibold"><?= e($fmtVoters($cn['base_registered_voters'] ?? null)) ?></div></div></div>
        <div class="col-6 col-md-3"><div class="border rounded p-2 h-100"><div class="text-muted">2027 national (reported/pending)</div><div class="fw-semibold"><?= e($fmtVoters($cn['compare_registered_voters'] ?? null)) ?></div><div class="text-muted"><?= e((string)(($cmp['compare']['national_status'] ?? 'unknown'))) ?></div></div></div>
        <div class="col-6 col-md-3"><div class="border rounded p-2 h-100"><div class="text-muted">Difference</div><div class="fw-semibold"><?= ($cn['difference'] ?? null) === null ? 'Pending' : e(number_format((int)$cn['difference'])) ?></div></div></div>
        <div class="col-6 col-md-3"><div class="border rounded p-2 h-100"><div class="text-muted">% change</div><div class="fw-semibold"><?= ($cn['percent_change'] ?? null) === null ? 'Pending' : e((string)$cn['percent_change']) . '%' ?></div></div></div>
      </div>
      <div class="small text-muted mb-2">Age distribution is shown only when officially published/imported. Missing/unverified values remain unavailable; no figures are inferred. 2027 values are implemented working figures pending external primary-source confirmation (not marked as externally verified).</div>
      <?php $zonesData = ($zones['zones'] ?? []); if (!empty($zonesData)): ?>
      <div class="table-responsive"><table class="table table-sm align-middle mb-0"><thead><tr><th>Zone (<?= (int)($zones['election_year'] ?? $selectedYear) ?>)</th><th>Registered voters</th><th>Status</th><th>States covered</th></tr></thead><tbody>
        <?php foreach ($zonesData as $z): ?><tr><td><?= e((string)$z['zone']) ?></td><td><?= e($fmtVoters($z['registered_voters'] ?? null)) ?></td><td><span class="badge text-bg-<?= ($z['status'] ?? '') === 'complete' ? 'success' : (($z['status'] ?? '') === 'partial' ? 'warning' : 'secondary') ?>"><?= e((string)($z['status'] ?? 'pending')) ?></span></td><td><?= (int)($z['states_covered'] ?? 0) ?>/<?= (int)($z['states_expected'] ?? 0) ?></td></tr><?php endforeach; ?>
      </tbody></table></div>
      <?php else: ?><div class="small text-muted">No zone aggregation available for the selected year.</div><?php endif; ?>
    </div>
  </div></div>
  <div class="col-12"><div class="vts-card"><div class="card-header-custom"><span>State ranking & analytics (<?= (int)$selectedYear ?>)</span><span class="small text-muted">DB-backed; pending rows labeled</span></div>
    <div class="p-3">
      <div class="row g-2 mb-2">
        <div class="col-md-4"><input id="stateFilter" class="form-control form-control-sm" placeholder="Search state..."></div>
        <div class="col-md-4"><select id="zoneFilter" class="form-select form-select-sm"><option value="">All zones</option><option>North Central</option><option>North East</option><option>North West</option><option>South East</option><option>South South</option><option>South West</option></select></div>
        <div class="col-md-4 small text-muted align-self-center">Highest: <?= e((string)($stateAnalytics['highest']['state'] ?? '-')) ?> (<?= e($fmtVoters($stateAnalytics['highest']['registered_voters'] ?? null)) ?>) ? Lowest: <?= e((string)($stateAnalytics['lowest']['state'] ?? '-')) ?> (<?= e($fmtVoters($stateAnalytics['lowest']['registered_voters'] ?? null)) ?>)</div>
      </div>
      <div class="table-responsive"><table class="table table-sm align-middle mb-0" id="stateRankingTable">
        <thead><tr><th>#</th><th>State</th><th>Zone</th><th>Registered voters</th><th>% national</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach (($stateAnalytics['rows'] ?? []) as $r): ?>
          <tr data-state="<?= e(strtolower((string)$r['state'])) ?>" data-zone="<?= e((string)$r['zone']) ?>">
            <td><?= e((string)($r['rank'] ?? '-')) ?></td>
            <td><?= e((string)$r['state']) ?></td>
            <td><?= e((string)($r['zone'] ?? '')) ?></td>
            <td><?= e($fmtVoters($r['registered_voters'] ?? null)) ?></td>
            <td><?= $r['percent_of_national'] === null ? 'Pending' : e((string)$r['percent_of_national']) . '%' ?></td>
            <td><span class="badge text-bg-<?= ($r['verification_status'] ?? '') === 'verified' ? 'success' : (($r['verification_status'] ?? '') === 'pending' ? 'warning' : 'secondary') ?>"><?= e((string)($r['verification_status'] ?? 'missing')) ?></span></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>
  </div></div>

  <div class="col-lg-6"><div class="vts-card h-100"><div class="card-header-custom"><span>Demographics (<?= (int)$selectedYear ?> national)</span></div>
    <div class="p-3 small">
      <?php $d = $demographics ?? []; $g = $d['gender'] ?? []; ?>
      <div class="mb-2"><strong>Gender</strong> <span class="text-muted">(<?= e((string)($d['national_status'] ?? 'unknown')) ?>)</span></div>
      <div class="mb-1">Male: <?= e($fmtVoters($g['male'] ?? null)) ?> <?= $g['male_percent']===null?'':'('.e((string)$g['male_percent']).'%)' ?></div>
      <div class="mb-2">Female: <?= e($fmtVoters($g['female'] ?? null)) ?> <?= $g['female_percent']===null?'':'('.e((string)$g['female_percent']).'%)' ?></div>
      <div class="mb-2"><strong>Age groups</strong></div>
      <?php foreach (($d['age_groups'] ?? []) as $ag): ?>
        <div class="mb-1"><?= e((string)$ag['label']) ?>: <?= e($fmtVoters($ag['count'] ?? null)) ?> <?= $ag['percent']===null?'':'('.e((string)$ag['percent']).'%)' ?></div>
      <?php endforeach; ?>
      <div class="text-muted mt-2"><?= e((string)($d['note'] ?? '')) ?></div>
    </div>
  </div></div>

  <div class="col-12"><div class="vts-card"><div class="card-header-custom"><span>Interactive Nigeria voter statistics map</span><span class="small text-muted">Boundary: geoBoundaries/GRID3 CC BY 4.0 (simplified)</span></div>
    <div class="p-3">
      <div class="row g-2 mb-2 align-items-end">
        <div class="col-md-3"><label class="form-label small mb-1">Election year</label><select id="mapYear" class="form-select form-select-sm"><?php foreach (($years ?? [2023,2027]) as $y): ?><option value="<?= (int)$y ?>" <?= (int)$y===(int)$selectedYear?'selected':'' ?>><?= (int)$y ?></option><?php endforeach; ?></select></div>
        <div class="col-md-3"><label class="form-label small mb-1">Metric</label><select id="mapMetric" class="form-select form-select-sm"><option value="registered_voters">Total registered voters</option><option value="percent_of_national">% national contribution</option><option value="rank">State ranking</option><option value="comparison">2023 vs 2027 difference</option><option value="pct_change">2023 vs 2027 % change</option></select></div>
        <div class="col-md-3"><label class="form-label small mb-1">Zone filter</label><select id="mapZone" class="form-select form-select-sm"><option value="">All zones</option><option>North Central</option><option>North East</option><option>North West</option><option>South East</option><option>South South</option><option>South West</option></select></div>
        <div class="col-md-3"><div id="mapStatus" class="small text-muted">Loading map?</div></div>
      </div>
      <div id="inecMap" style="height:520px;border:1px solid #dee2e6;border-radius:8px;"></div>
      <div class="d-flex flex-wrap gap-3 mt-2 small" id="mapLegend"></div>
      <div id="mapDetails" class="small mt-2 text-muted">Select a state to view details. 2027 figures are implemented working figures pending external primary-source confirmation.</div>
      <div class="small text-muted mt-2">Attribution: Boundary data ? geoBoundaries / GRID3 Nigeria State Boundaries (CC BY 4.0). Voter statistics are DB-backed VTS records.</div>
    </div>
  </div></div>

  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
  <script>
  (function(){
    const mapEl = document.getElementById('inecMap');
    if(!mapEl || typeof L === 'undefined') return;
    const statusEl = document.getElementById('mapStatus');
    const detailsEl = document.getElementById('mapDetails');
    const legendEl = document.getElementById('mapLegend');
    const yearEl = document.getElementById('mapYear');
    const metricEl = document.getElementById('mapMetric');
    const zoneEl = document.getElementById('mapZone');
    const map = L.map('inecMap', {scrollWheelZoom:true}).setView([9.08, 8.68], 6);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {maxZoom: 18, attribution: '&copy; OpenStreetMap contributors'}).addTo(map);
    let geoLayer = null, geojson = null, statsByCode = {}, comparisonByCode = {}, nationalTotal = 0;

    function codeFromProps(p){
      const iso = (p.shapeISO||'').toUpperCase();
      const m = iso.match(/NG-([A-Z]{2})/); if(m) return m[1];
      const name = (p.shapeName||'').toLowerCase();
      if(name.includes('federal capital')) return 'FC';
      return '';
    }
    function zoneFor(code, name){
      const zones = {FC:'North Central',BE:'North Central',KO:'North Central',KW:'North Central',NA:'North Central',NI:'North Central',PL:'North Central',AD:'North East',BA:'North East',BO:'North East',GO:'North East',TA:'North East',YO:'North East',JI:'North West',KD:'North West',KN:'North West',KT:'North West',KE:'North West',SO:'North West',ZA:'North West',AB:'South East',AN:'South East',EB:'South East',EN:'South East',IM:'South East',AK:'South South',BY:'South South',CR:'South South',DE:'South South',ED:'South South',RI:'South South',EK:'South West',LA:'South West',OG:'South West',ON:'South West',OS:'South West',OY:'South West'};
      return zones[code] || '';
    }
    function fmt(n){ return n===null||n===undefined ? 'Pending' : Number(n).toLocaleString(); }
    function getMetricValue(code){
      const r = statsByCode[code]; if(!r) return null;
      const metric = metricEl.value;
      if(metric==='registered_voters') return r.registered_voters;
      if(metric==='percent_of_national') return r.percent_of_national;
      if(metric==='rank') return r.rank;
      if(metric==='comparison') { const c=comparisonByCode[code]; return c ? c.difference : null; }
      if(metric==='pct_change') { const c=comparisonByCode[code]; return c ? c.percent_change : null; }
      return null;
    }
    function colorFor(value, metric){
      if(value===null||value===undefined) return '#d9d9d9';
      if(metric==='rank'){ // lower rank = darker
        const v = Number(value); if(v<=5) return '#084081'; if(v<=10) return '#0868ac'; if(v<=20) return '#2b8cbe'; if(v<=30) return '#7bccc4'; return '#ccebc5';
      }
      if(metric==='comparison' || metric==='pct_change'){
        const v = Number(value); if(v < 0) return '#d73027'; if(v===0) return '#ffffbf'; if(v < 500000 || (metric==='pct_change' && v < 10)) return '#a6d96a'; return '#1a9850';
      }
      // voters / percent
      const v = Number(value);
      const pct = metric==='percent_of_national' ? v : (nationalTotal>0 ? (v/nationalTotal*100) : 0);
      if(pct >= 6) return '#800026'; if(pct >= 4) return '#BD0026'; if(pct >= 3) return '#E31A1C'; if(pct >= 2) return '#FC4E2A'; if(pct >= 1.5) return '#FD8D3C'; if(pct >= 1) return '#FEB24C'; return '#FED976';
    }
    function legend(){
      const metric = metricEl.value;
      let items = [];
      if(metric==='rank') items = [['#084081','1-5'],['#0868ac','6-10'],['#2b8cbe','11-20'],['#7bccc4','21-30'],['#ccebc5','31-37'],['#d9d9d9','Unavailable']];
      else if(metric==='comparison' || metric==='pct_change') items = [['#d73027','Negative'],['#ffffbf','No change'],['#a6d96a','Increase'],['#1a9850','Large increase'],['#d9d9d9','Unavailable']];
      else items = [['#800026','>=6%'],['#BD0026','4-6%'],['#E31A1C','3-4%'],['#FC4E2A','2-3%'],['#FD8D3C','1.5-2%'],['#FEB24C','1-1.5%'],['#FED976','<1%'],['#d9d9d9','Unavailable']];
      legendEl.innerHTML = items.map(i=>`<span><span style="display:inline-block;width:14px;height:14px;background:${i[0]};border:1px solid #999;margin-right:4px;vertical-align:middle"></span>${i[1]}</span>`).join('');
    }
    function style(feature){
      const code = codeFromProps(feature.properties||{});
      const z = zoneFor(code, feature.properties.shapeName);
      const selectedZone = zoneEl.value;
      const dim = selectedZone && z !== selectedZone;
      return {color:'#555', weight:1, fillOpacity: dim?0.15:0.75, fillColor: colorFor(getMetricValue(code), metricEl.value)};
    }
    function detailHtml(code, props){
      const r = statsByCode[code] || {};
      const c = comparisonByCode[code] || {};
      return `<strong>${props.shapeName||r.name||code}</strong><br>Code: ${code}<br>Zone: ${zoneFor(code, props.shapeName)||'Unknown'}<br>Registered voters (${yearEl.value}): ${fmt(r.registered_voters)}<br>% national: ${r.percent_of_national??'Pending'}${r.percent_of_national!=null?'%':''}<br>Rank: ${r.rank??'Pending'}<br>Status: ${r.verification_status||'unknown'}<br>2023 vs 2027 diff: ${fmt(c.difference)}<br>% change: ${c.percent_change??'Pending'}${c.percent_change!=null?'%':''}`;
    }
    function render(){
      if(geoLayer) map.removeLayer(geoLayer);
      legend();
      geoLayer = L.geoJSON(geojson, {
        style,
        onEachFeature: function(feature, layer){
          const code = codeFromProps(feature.properties||{});
          layer.on('mouseover', function(){ layer.setStyle({weight:2, color:'#111'}); });
          layer.on('mouseout', function(){ geoLayer.resetStyle(layer); });
          layer.on('click', function(){
            detailsEl.innerHTML = detailHtml(code, feature.properties||{});
            layer.bindPopup(detailHtml(code, feature.properties||{})).openPopup();
          });
          layer.bindTooltip((feature.properties.shapeName||code) + ': ' + fmt(getMetricValue(code)));
        }
      }).addTo(map);
      statusEl.textContent = 'Loaded ' + Object.keys(statsByCode).length + ' state records for ' + yearEl.value + '.';
    }
    async function load(){
      statusEl.textContent = 'Loading map data?';
      const year = yearEl.value;
      const [mapRes, cmpRes, geoRes] = await Promise.all([
        fetch('<?= e(url('api/geography/inec/map-data')) ?>?election_year=' + encodeURIComponent(year), {credentials:'same-origin'}),
        fetch('<?= e(url('api/geography/inec/comparison')) ?>?years=2023,2027', {credentials:'same-origin'}),
        geojson ? Promise.resolve({ok:true, json: async()=>geojson}) : fetch('<?= e(rtrim((string)config('app.url',''), '/')) ?>/geo/nigeria-states.geojson')
      ]);
      const mapJson = await mapRes.json();
      const cmpJson = await cmpRes.json();
      if(!geojson) geojson = await geoRes.json();
      const md = mapJson.data || {};
      statsByCode = {};
      (md.states||[]).forEach(s=>{ statsByCode[(s.code||'').toUpperCase()] = s; });
      nationalTotal = md.total_registered_voters || 0;
      comparisonByCode = {};
      ((cmpJson.data||{}).states||[]).forEach(s=>{ const code=(s.state_code||'').toUpperCase() || (s.state==='FCT Abuja'?'FC':''); const byName = {'FCT Abuja':'FC'}; const c = code || byName[s.state] || ''; if(c) comparisonByCode[c]=s; });
      // fallback by name matching
      if(Object.keys(comparisonByCode).length < 30){
        const nameToCode = {}; (md.states||[]).forEach(s=>{ nameToCode[(s.name||'').toLowerCase()] = (s.code||'').toUpperCase(); });
        ((cmpJson.data||{}).states||[]).forEach(s=>{ const c=nameToCode[(s.state||'').toLowerCase()]; if(c) comparisonByCode[c]=s; });
      }
      render();
    }
    yearEl.addEventListener('change', load);
    metricEl.addEventListener('change', render);
    zoneEl.addEventListener('change', render);
    load().catch(e=>{ statusEl.textContent='Map load failed: '+e.message; });
  })();
  </script>
  <div class="col-lg-6"><div class="vts-card h-100"><div class="card-header-custom"><span>Geographic visualization (table alternative)</span></div>
    <div class="p-3 small">
      <div class="text-muted mb-2">Interactive state table/map-data view (DB-backed). No fabricated boundaries/coordinates bundled. Use zone filter and ranking table for geographic exploration.</div>
      <div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>State</th><th>Zone</th><th>Voters</th><th>%</th></tr></thead><tbody>
      <?php foreach (array_slice(($mapData['states'] ?? []), 0, 12) as $m): ?>
        <tr><td><?= e((string)$m['name']) ?></td><td><?= e((string)($m['zone'] ?? '')) ?></td><td><?= e($fmtVoters($m['registered_voters'] ?? null)) ?></td><td><?= $m['percent_of_national']===null?'Pending':e((string)$m['percent_of_national']).'%' ?></td></tr>
      <?php endforeach; ?>
      </tbody></table></div>
      <div class="text-muted mt-2">Showing top rows by default; full list in ranking table above and API `/api/geography/inec/map-data`.</div>
    </div>
  </div></div>
  <div class="col-12"><div class="vts-card"><div class="card-header-custom"><span>State ranking & analytics (<?= (int)$selectedYear ?>)</span><span class="small text-muted">DB-backed; pending rows labeled</span></div>
    <div class="p-3">
      <div class="row g-2 mb-2">
        <div class="col-md-4"><input id="stateFilter" class="form-control form-control-sm" placeholder="Search state..."></div>
        <div class="col-md-4"><select id="zoneFilter" class="form-select form-select-sm"><option value="">All zones</option><option>North Central</option><option>North East</option><option>North West</option><option>South East</option><option>South South</option><option>South West</option></select></div>
        <div class="col-md-4 small text-muted align-self-center">Highest: <?= e((string)($stateAnalytics['highest']['state'] ?? '-')) ?> (<?= e($fmtVoters($stateAnalytics['highest']['registered_voters'] ?? null)) ?>) Â· Lowest: <?= e((string)($stateAnalytics['lowest']['state'] ?? '-')) ?> (<?= e($fmtVoters($stateAnalytics['lowest']['registered_voters'] ?? null)) ?>)</div>
      </div>
      <div class="table-responsive"><table class="table table-sm align-middle mb-0" id="stateRankingTable">
        <thead><tr><th>#</th><th>State</th><th>Zone</th><th>Registered voters</th><th>% national</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach (($stateAnalytics['rows'] ?? []) as $r): ?>
          <tr data-state="<?= e(strtolower((string)$r['state'])) ?>" data-zone="<?= e((string)($r['zone'] ?? '')) ?>">
            <td><?= e((string)($r['rank'] ?? '-')) ?></td>
            <td><?= e((string)$r['state']) ?></td>
            <td><?= e((string)($r['zone'] ?? '')) ?></td>
            <td><?= e($fmtVoters($r['registered_voters'] ?? null)) ?></td>
            <td><?= $r['percent_of_national'] === null ? 'Pending' : e((string)$r['percent_of_national']) . '%' ?></td>
            <td><span class="badge text-bg-<?= ($r['verification_status'] ?? '') === 'verified' ? 'success' : (($r['verification_status'] ?? '') === 'pending' ? 'warning' : 'secondary') ?>"><?= e((string)($r['verification_status'] ?? 'missing')) ?></span></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
      <div class="small text-muted mt-2">Use API <code>/api/geography/inec/state-analytics?election_year=<?= (int)$selectedYear ?>&compare_year=2023</code> for comparisons.</div>
    </div>
  </div></div>

  <div class="col-lg-6"><div class="vts-card h-100"><div class="card-header-custom"><span>Demographics (<?= (int)$selectedYear ?> national)</span></div>
    <div class="p-3 small">
      <?php $d = $demographics ?? []; $g = $d['gender'] ?? []; ?>
      <div class="mb-2"><strong>Gender</strong> <span class="text-muted">(<?= e((string)($d['national_status'] ?? 'unknown')) ?>)</span></div>
      <div class="mb-1">Male: <?= e($fmtVoters($g['male'] ?? null)) ?> <?= $g['male_percent']===null?'':'('.e((string)$g['male_percent']).'%)' ?></div>
      <div class="mb-2">Female: <?= e($fmtVoters($g['female'] ?? null)) ?> <?= $g['female_percent']===null?'':'('.e((string)$g['female_percent']).'%)' ?></div>
      <div class="mb-2"><strong>Age groups</strong></div>
      <?php foreach (($d['age_groups'] ?? []) as $ag): ?>
        <div class="mb-1"><?= e((string)$ag['label']) ?>: <?= e($fmtVoters($ag['count'] ?? null)) ?> <?= $ag['percent']===null?'':'('.e((string)$ag['percent']).'%)' ?></div>
      <?php endforeach; ?>
      <div class="text-muted mt-2"><?= e((string)($d['note'] ?? '')) ?></div>
    </div>
  </div></div>

  <div class="col-12"><div class="vts-card"><div class="card-header-custom"><span>Interactive Nigeria voter statistics map</span><span class="small text-muted">Boundary: geoBoundaries/GRID3 CC BY 4.0 (simplified)</span></div>
    <div class="p-3">
      <div class="row g-2 mb-2 align-items-end">
        <div class="col-md-3"><label class="form-label small mb-1">Election year</label><select id="mapYear" class="form-select form-select-sm"><?php foreach (($years ?? [2023,2027]) as $y): ?><option value="<?= (int)$y ?>" <?= (int)$y===(int)$selectedYear?'selected':'' ?>><?= (int)$y ?></option><?php endforeach; ?></select></div>
        <div class="col-md-3"><label class="form-label small mb-1">Metric</label><select id="mapMetric" class="form-select form-select-sm"><option value="registered_voters">Total registered voters</option><option value="percent_of_national">% national contribution</option><option value="rank">State ranking</option><option value="comparison">2023 vs 2027 difference</option><option value="pct_change">2023 vs 2027 % change</option></select></div>
        <div class="col-md-3"><label class="form-label small mb-1">Zone filter</label><select id="mapZone" class="form-select form-select-sm"><option value="">All zones</option><option>North Central</option><option>North East</option><option>North West</option><option>South East</option><option>South South</option><option>South West</option></select></div>
        <div class="col-md-3"><div id="mapStatus" class="small text-muted">Loading map?</div></div>
      </div>
      <div id="inecMap" style="height:520px;border:1px solid #dee2e6;border-radius:8px;"></div>
      <div class="d-flex flex-wrap gap-3 mt-2 small" id="mapLegend"></div>
      <div id="mapDetails" class="small mt-2 text-muted">Select a state to view details. 2027 figures are implemented working figures pending external primary-source confirmation.</div>
      <div class="small text-muted mt-2">Attribution: Boundary data ? geoBoundaries / GRID3 Nigeria State Boundaries (CC BY 4.0). Voter statistics are DB-backed VTS records.</div>
    </div>
  </div></div>

  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
  <script>
  (function(){
    const mapEl = document.getElementById('inecMap');
    if(!mapEl || typeof L === 'undefined') return;
    const statusEl = document.getElementById('mapStatus');
    const detailsEl = document.getElementById('mapDetails');
    const legendEl = document.getElementById('mapLegend');
    const yearEl = document.getElementById('mapYear');
    const metricEl = document.getElementById('mapMetric');
    const zoneEl = document.getElementById('mapZone');
    const map = L.map('inecMap', {scrollWheelZoom:true}).setView([9.08, 8.68], 6);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {maxZoom: 18, attribution: '&copy; OpenStreetMap contributors'}).addTo(map);
    let geoLayer = null, geojson = null, statsByCode = {}, comparisonByCode = {}, nationalTotal = 0;

    function codeFromProps(p){
      const iso = (p.shapeISO||'').toUpperCase();
      const m = iso.match(/NG-([A-Z]{2})/); if(m) return m[1];
      const name = (p.shapeName||'').toLowerCase();
      if(name.includes('federal capital')) return 'FC';
      return '';
    }
    function zoneFor(code, name){
      const zones = {FC:'North Central',BE:'North Central',KO:'North Central',KW:'North Central',NA:'North Central',NI:'North Central',PL:'North Central',AD:'North East',BA:'North East',BO:'North East',GO:'North East',TA:'North East',YO:'North East',JI:'North West',KD:'North West',KN:'North West',KT:'North West',KE:'North West',SO:'North West',ZA:'North West',AB:'South East',AN:'South East',EB:'South East',EN:'South East',IM:'South East',AK:'South South',BY:'South South',CR:'South South',DE:'South South',ED:'South South',RI:'South South',EK:'South West',LA:'South West',OG:'South West',ON:'South West',OS:'South West',OY:'South West'};
      return zones[code] || '';
    }
    function fmt(n){ return n===null||n===undefined ? 'Pending' : Number(n).toLocaleString(); }
    function getMetricValue(code){
      const r = statsByCode[code]; if(!r) return null;
      const metric = metricEl.value;
      if(metric==='registered_voters') return r.registered_voters;
      if(metric==='percent_of_national') return r.percent_of_national;
      if(metric==='rank') return r.rank;
      if(metric==='comparison') { const c=comparisonByCode[code]; return c ? c.difference : null; }
      if(metric==='pct_change') { const c=comparisonByCode[code]; return c ? c.percent_change : null; }
      return null;
    }
    function colorFor(value, metric){
      if(value===null||value===undefined) return '#d9d9d9';
      if(metric==='rank'){ // lower rank = darker
        const v = Number(value); if(v<=5) return '#084081'; if(v<=10) return '#0868ac'; if(v<=20) return '#2b8cbe'; if(v<=30) return '#7bccc4'; return '#ccebc5';
      }
      if(metric==='comparison' || metric==='pct_change'){
        const v = Number(value); if(v < 0) return '#d73027'; if(v===0) return '#ffffbf'; if(v < 500000 || (metric==='pct_change' && v < 10)) return '#a6d96a'; return '#1a9850';
      }
      // voters / percent
      const v = Number(value);
      const pct = metric==='percent_of_national' ? v : (nationalTotal>0 ? (v/nationalTotal*100) : 0);
      if(pct >= 6) return '#800026'; if(pct >= 4) return '#BD0026'; if(pct >= 3) return '#E31A1C'; if(pct >= 2) return '#FC4E2A'; if(pct >= 1.5) return '#FD8D3C'; if(pct >= 1) return '#FEB24C'; return '#FED976';
    }
    function legend(){
      const metric = metricEl.value;
      let items = [];
      if(metric==='rank') items = [['#084081','1-5'],['#0868ac','6-10'],['#2b8cbe','11-20'],['#7bccc4','21-30'],['#ccebc5','31-37'],['#d9d9d9','Unavailable']];
      else if(metric==='comparison' || metric==='pct_change') items = [['#d73027','Negative'],['#ffffbf','No change'],['#a6d96a','Increase'],['#1a9850','Large increase'],['#d9d9d9','Unavailable']];
      else items = [['#800026','>=6%'],['#BD0026','4-6%'],['#E31A1C','3-4%'],['#FC4E2A','2-3%'],['#FD8D3C','1.5-2%'],['#FEB24C','1-1.5%'],['#FED976','<1%'],['#d9d9d9','Unavailable']];
      legendEl.innerHTML = items.map(i=>`<span><span style="display:inline-block;width:14px;height:14px;background:${i[0]};border:1px solid #999;margin-right:4px;vertical-align:middle"></span>${i[1]}</span>`).join('');
    }
    function style(feature){
      const code = codeFromProps(feature.properties||{});
      const z = zoneFor(code, feature.properties.shapeName);
      const selectedZone = zoneEl.value;
      const dim = selectedZone && z !== selectedZone;
      return {color:'#555', weight:1, fillOpacity: dim?0.15:0.75, fillColor: colorFor(getMetricValue(code), metricEl.value)};
    }
    function detailHtml(code, props){
      const r = statsByCode[code] || {};
      const c = comparisonByCode[code] || {};
      return `<strong>${props.shapeName||r.name||code}</strong><br>Code: ${code}<br>Zone: ${zoneFor(code, props.shapeName)||'Unknown'}<br>Registered voters (${yearEl.value}): ${fmt(r.registered_voters)}<br>% national: ${r.percent_of_national??'Pending'}${r.percent_of_national!=null?'%':''}<br>Rank: ${r.rank??'Pending'}<br>Status: ${r.verification_status||'unknown'}<br>2023 vs 2027 diff: ${fmt(c.difference)}<br>% change: ${c.percent_change??'Pending'}${c.percent_change!=null?'%':''}`;
    }
    function render(){
      if(geoLayer) map.removeLayer(geoLayer);
      legend();
      geoLayer = L.geoJSON(geojson, {
        style,
        onEachFeature: function(feature, layer){
          const code = codeFromProps(feature.properties||{});
          layer.on('mouseover', function(){ layer.setStyle({weight:2, color:'#111'}); });
          layer.on('mouseout', function(){ geoLayer.resetStyle(layer); });
          layer.on('click', function(){
            detailsEl.innerHTML = detailHtml(code, feature.properties||{});
            layer.bindPopup(detailHtml(code, feature.properties||{})).openPopup();
          });
          layer.bindTooltip((feature.properties.shapeName||code) + ': ' + fmt(getMetricValue(code)));
        }
      }).addTo(map);
      statusEl.textContent = 'Loaded ' + Object.keys(statsByCode).length + ' state records for ' + yearEl.value + '.';
    }
    async function load(){
      statusEl.textContent = 'Loading map data?';
      const year = yearEl.value;
      const [mapRes, cmpRes, geoRes] = await Promise.all([
        fetch('<?= e(url('api/geography/inec/map-data')) ?>?election_year=' + encodeURIComponent(year), {credentials:'same-origin'}),
        fetch('<?= e(url('api/geography/inec/comparison')) ?>?years=2023,2027', {credentials:'same-origin'}),
        geojson ? Promise.resolve({ok:true, json: async()=>geojson}) : fetch('<?= e(rtrim((string)config('app.url',''), '/')) ?>/geo/nigeria-states.geojson')
      ]);
      const mapJson = await mapRes.json();
      const cmpJson = await cmpRes.json();
      if(!geojson) geojson = await geoRes.json();
      const md = mapJson.data || {};
      statsByCode = {};
      (md.states||[]).forEach(s=>{ statsByCode[(s.code||'').toUpperCase()] = s; });
      nationalTotal = md.total_registered_voters || 0;
      comparisonByCode = {};
      ((cmpJson.data||{}).states||[]).forEach(s=>{ const code=(s.state_code||'').toUpperCase() || (s.state==='FCT Abuja'?'FC':''); const byName = {'FCT Abuja':'FC'}; const c = code || byName[s.state] || ''; if(c) comparisonByCode[c]=s; });
      // fallback by name matching
      if(Object.keys(comparisonByCode).length < 30){
        const nameToCode = {}; (md.states||[]).forEach(s=>{ nameToCode[(s.name||'').toLowerCase()] = (s.code||'').toUpperCase(); });
        ((cmpJson.data||{}).states||[]).forEach(s=>{ const c=nameToCode[(s.state||'').toLowerCase()]; if(c) comparisonByCode[c]=s; });
      }
      render();
    }
    yearEl.addEventListener('change', load);
    metricEl.addEventListener('change', render);
    zoneEl.addEventListener('change', render);
    load().catch(e=>{ statusEl.textContent='Map load failed: '+e.message; });
  })();
  </script>
  <div class="col-lg-6"><div class="vts-card h-100"><div class="card-header-custom"><span>Geographic visualization (table alternative)</span></div>
    <div class="p-3 small">
      <div class="text-muted mb-2">DB-backed state totals. No fabricated boundaries/coordinates bundled. Accessible table alternative below; full map-data API available.</div>
      <div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>State</th><th>Zone</th><th>Voters</th><th>%</th></tr></thead><tbody>
      <?php foreach (array_slice(($mapData['states'] ?? []), 0, 12) as $m): ?>
        <tr><td><?= e((string)$m['name']) ?></td><td><?= e((string)($m['zone'] ?? '')) ?></td><td><?= e($fmtVoters($m['registered_voters'] ?? null)) ?></td><td><?= $m['percent_of_national']===null?'Pending':e((string)$m['percent_of_national']).'%' ?></td></tr>
      <?php endforeach; ?>
      </tbody></table></div>
      <div class="text-muted mt-2">Full data: <code>/api/geography/inec/map-data?election_year=<?= (int)$selectedYear ?></code></div>
    </div>
  </div></div>
  <div class="col-lg-5"><div class="vts-card h-100"><div class="card-header-custom"><span>Official data sources</span></div>
    <div class="p-3 border-bottom"><?php if ($canManage): ?>
      <form method="post" action="<?= e(url('geography/inec-sources/save')) ?>" class="row g-2"><?= Csrf::field() ?>
        <div class="col-12"><label class="form-label small mb-1">Source name (official document)</label><input name="source_name" class="form-control form-control-sm" required></div>
        <div class="col-6"><label class="form-label small mb-1">Election year</label><input name="election_year" type="number" min="1999" max="2100" class="form-control form-control-sm" required></div>
        <div class="col-6"><label class="form-label small mb-1">Election type</label><input name="election_type" class="form-control form-control-sm" placeholder="general / off-cycle"></div>
        <div class="col-12"><label class="form-label small mb-1">Source URL/reference</label><input name="source_url" class="form-control form-control-sm"></div>
        <div class="col-6"><label class="form-label small mb-1">Source ref no.</label><input name="source_ref" class="form-control form-control-sm"></div>
        <div class="col-6"><label class="form-label small mb-1">Publication date</label><input name="publication_date" type="date" class="form-control form-control-sm"></div>
        <div class="col-6"><label class="form-label small mb-1">Version label</label><input name="version_label" class="form-control form-control-sm"></div>
        <div class="col-6"><label class="form-label small mb-1">Type</label><select name="source_type" class="form-select form-select-sm"><option value="inec_publication">INEC publication</option><option value="inec_csv">INEC CSV</option><option value="inec_xlsx">INEC XLSX</option><option value="inec_json">INEC JSON</option><option value="other_official">Other official</option></select></div>
        <div class="col-12"><label class="form-label small mb-1">Notes</label><textarea name="notes" class="form-control form-control-sm" rows="2"></textarea></div>
        <div class="col-12"><button class="btn btn-primary btn-sm">Add source (pending verification)</button></div>
      </form><?php else: ?><div class="text-muted small">Read-only access.</div><?php endif; ?></div>
    <div class="table-responsive"><table class="table table-sm align-middle mb-0"><thead><tr><th>Source</th><th>Year</th><th>Status</th><th>Rows</th><th></th></tr></thead><tbody>
      <?php if (empty($sources)): ?><tr><td colspan="5" class="text-muted p-3">No INEC data sources registered yet.</td></tr><?php endif; ?>
      <?php foreach ($sources as $s): ?><tr>
        <td class="small"><div class="fw-semibold"><?= e($s['source_name']) ?></div><div class="text-muted"><?= e($s['source_ref'] ?: ($s['source_url'] ?: 'No reference')) ?></div></td>
        <td><?= e((string)$s['election_year']) ?></td>
        <td><span class="badge text-bg-<?= $s['verification_status']==='verified'?'success':($s['verification_status']==='rejected'?'danger':'secondary') ?>"><?= e($s['verification_status']) ?></span></td>
        <td><?= number_format((int)$s['stat_rows']) ?></td>
        <td class="text-nowrap"><?php if ($canManage): ?>
          <?php if ($s['verification_status'] !== 'verified'): ?><form method="post" action="<?= e(url('geography/inec-sources/' . (int)$s['id'] . '/verify')) ?>" class="d-inline"><?= Csrf::field() ?><input type="hidden" name="verification_status" value="verified"><button class="btn btn-outline-success btn-sm">Verify</button></form><?php endif; ?>
          <?php if ($s['verification_status'] !== 'rejected'): ?><form method="post" action="<?= e(url('geography/inec-sources/' . (int)$s['id'] . '/verify')) ?>" class="d-inline"><?= Csrf::field() ?><input type="hidden" name="verification_status" value="rejected"><button class="btn btn-outline-danger btn-sm">Reject</button></form><?php endif; ?>
        <?php endif; ?></td>
      </tr><?php endforeach; ?>
    </tbody></table></div>
  </div></div>
  <div class="col-lg-7">
    <div class="vts-card mb-3"><div class="card-header-custom"><span>Import registered-voter statistics (preview before commit)</span></div><div class="p-3">
      <?php if ($canManage): ?>
      <form id="inecImportForm" enctype="multipart/form-data"><?= Csrf::field() ?><div class="row g-2">
        <div class="col-md-4"><label class="form-label small mb-1">Official source</label><select name="source_id" class="form-select form-select-sm" id="sourceIdSelect"><option value="">Select source (recommended)</option><?php foreach ($sources as $s): ?><option value="<?= (int)$s['id'] ?>" data-year="<?= e((string)$s['election_year']) ?>"><?= e($s['source_name']) ?> (<?= e((string)$s['election_year']) ?>)</option><?php endforeach; ?></select></div>
        <div class="col-md-2"><label class="form-label small mb-1">Election year</label><input name="election_year" id="importYear" type="number" min="1999" max="2100" class="form-control form-control-sm" required></div>
        <div class="col-md-3"><label class="form-label small mb-1">Geography level</label><select name="geo_level" class="form-select form-select-sm"><option value="polling_unit">Polling unit (recommended)</option><option value="ward">Ward</option><option value="lga">LGA</option><option value="state">State</option><option value="national">National (published total only)</option></select></div>
        <div class="col-md-3"><label class="form-label small mb-1">File (CSV/XLSX/JSON)</label><input type="file" name="file" class="form-control form-control-sm" accept=".csv,.xlsx,.json,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/json"></div>
        <div class="col-12"><label class="form-label small mb-1">Or JSON payload (optional)</label><textarea name="json_payload" class="form-control form-control-sm" rows="2" placeholder='[{"polling_unit_code":"...","registered_voters":1234}]'></textarea></div>
        <div class="col-12 small text-muted">Required key: <code>polling_unit_code</code> for PU imports. Optional hierarchy: <code>state</code>, <code>lga</code>, <code>ward</code>. Value: <code>registered_voters</code> (blank = missing/pending; <code>0</code> = official zero). Official-code aliases: <code>source_identifier</code>, <code>official_id</code>, <code>official_code</code>. Rename/split/merge: <code>mapping_status</code>, <code>mapped_ids_json</code>, <code>confidence_note</code>. National-only metadata: <code>registered_voters_male</code>, <code>registered_voters_female</code>, <code>average_registered_voters_per_polling_unit</code>, <code>published_polling_units</code> (coverage indicator, never a voter count). No figures are fabricated or distributed to lower levels.</div>
        <div class="col-12 d-flex gap-2"><button type="button" class="btn btn-outline-primary btn-sm" id="btnPreview">Preview import</button><button type="button" class="btn btn-primary btn-sm" id="btnCommit" disabled>Commit reviewed import</button></div>
      </div></form><div id="importResult" class="mt-3"></div>
      <?php else: ?><div class="text-muted small">Only data managers can import INEC statistics.</div><?php endif; ?>
    </div></div>
    <div class="vts-card"><div class="card-header-custom"><span>Recent INEC stat imports</span></div>
      <div class="table-responsive"><table class="table table-sm align-middle mb-0"><thead><tr><th>When</th><th>Source</th><th>Status</th><th>Total</th><th>Imported</th><th>Dup</th><th>Failed</th><th>By</th><th>Report</th><th></th></tr></thead><tbody>
      <?php if (empty($recentImports)): ?><tr><td colspan="10" class="text-muted p-3">No INEC voter-stat imports yet.</td></tr><?php endif; ?>
      <?php foreach ($recentImports as $im): ?><tr><td class="small"><?= e($im['created_at']) ?></td><td class="small"><?= e($im['source_file'] ?: ($im['data_source'] ?: '-')) ?></td><td><span class="badge text-bg-<?= $im['status']==='completed'?'success':($im['status']==='failed'?'danger':($im['status']==='rolled_back'?'warning':'secondary')) ?>"><?= e($im['status']) ?></span></td><td><?= (int)$im['total_records'] ?></td><td><?= (int)$im['successful'] ?></td><td><?= (int)$im['duplicates'] ?></td><td><?= (int)$im['failed'] ?></td><td class="small"><?= e(trim(($im['first_name'] ?? '').' '.($im['last_name'] ?? '')) ?: 'System') ?></td><td class="small"><a href="<?= e(url('api/geography/inec/imports/' . (int)$im['id'])) ?>">View</a></td><td class="small text-nowrap"><?php if ($canManage && $im['status'] === 'completed'): ?><form method="post" action="<?= e(url('geography/inec/import/' . (int)$im['id'] . '/rollback')) ?>" class="d-inline" onsubmit="return confirm('Roll back this import? Its statistics rows will be removed and the records it superseded will be restored.');"><?= Csrf::field() ?><button class="btn btn-outline-danger btn-sm">Rollback</button></form><?php endif; ?></td></tr><?php endforeach; ?>
      </tbody></table></div>
    </div>
  </div>
</div>
<script>
(function(){
  var sourceSel=document.getElementById('sourceIdSelect'); var yearInput=document.getElementById('importYear');
  if(sourceSel&&yearInput){sourceSel.addEventListener('change',function(){var o=sourceSel.options[sourceSel.selectedIndex]; if(o&&o.dataset.year) yearInput.value=o.dataset.year;});}
  var form=document.getElementById('inecImportForm'); var previewBtn=document.getElementById('btnPreview'); var commitBtn=document.getElementById('btnCommit'); var result=document.getElementById('importResult');
  function show(html,cls){ if(!result) return; result.className='mt-3 alert '+(cls||'alert-info'); result.innerHTML=html; }
  function esc(s){ return String(s==null?'':s).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];}); }
  async function post(url){ var fd=new FormData(form); var res=await fetch(url,{method:'POST',body:fd,credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN': <?= json_encode(Csrf::token()) ?>}}); return await res.json(); }
  if(previewBtn) previewBtn.addEventListener('click', async function(){ previewBtn.disabled=true; commitBtn.disabled=true; show('Building preview...','alert-info'); try{ var data=await post(<?= json_encode(url('geography/inec/import/preview')) ?>); if(!data.success){ show(esc(data.message||'Preview failed.'),'alert-danger'); previewBtn.disabled=false; return; } var s=data.data.summary||{}; var rows=data.data.rows||[]; var rec=data.data.reconciliation||{}; var html='<div class="fw-semibold mb-2">Preview (no data committed)</div><div class="small mb-2">Received: '+(s.received||0)+' | Matched: '+(s.matched||0)+' | Missing: '+(s.missing||0)+' | Duplicates: '+(s.duplicates||0)+' | Invalid: '+(s.invalid||0)+' | Unmatched: '+(s.unmatched||0)+'</div>'; html+='<div class="small mb-2">Reconciliation: <strong>'+esc(rec.status||'n/a')+'</strong> | Preview total: '+esc(rec.preview_state_total==null?'-':Number(rec.preview_state_total).toLocaleString())+' | States compared: '+(rec.states_with_preview_values||0)+' / published '+(rec.states_with_published_totals||0)+'</div>'; if(rec.conflicts&&rec.conflicts.length){ html+='<div class="small text-danger mb-2">'+rec.conflicts.map(function(c){return esc(c.state)+': published '+Number(c.published_state_total).toLocaleString()+' vs preview '+Number(c.preview_total).toLocaleString();}).join('<br>')+'</div>'; } html+='<div class="table-responsive"><table class="table table-sm small mb-0"><thead><tr><th>Status</th><th>Level</th><th>Year</th><th>Geo</th><th>Registered voters</th><th>Reason</th></tr></thead><tbody>'; rows.slice(0,100).forEach(function(r){ var geo=r.geo_level==='national'?'Nigeria':(r.polling_unit_id?('PU#'+r.polling_unit_id):(r.ward_id?('Ward#'+r.ward_id):(r.lga_id?('LGA#'+r.lga_id):(r.state_id?('State#'+r.state_id):'-')))); var cls=(r._status==='matched'||r._status==='missing')?'text-success':(r._status==='duplicate'?'text-warning':'text-danger'); html+='<tr><td class="'+cls+'">'+esc(r._status)+'</td><td>'+esc(r.geo_level)+'</td><td>'+esc(r.election_year)+'</td><td>'+esc(geo)+'</td><td>'+esc(r.registered_voters===null?'(missing)':r.registered_voters)+'</td><td>'+esc(r._reason||'')+'</td></tr>'; }); html+='</tbody></table></div>'; if(data.data.truncated) html+='<div class="small text-muted mt-2">Preview table truncated; all rows will be processed on commit.</div>'; show(html,'alert-warning'); commitBtn.disabled=false; } catch(e){ show('Preview request failed.','alert-danger'); } previewBtn.disabled=false; });
  if(commitBtn) commitBtn.addEventListener('click', async function(){ if(!confirm('Commit this reviewed import? History is preserved (no silent overwrite).')) return; commitBtn.disabled=true; previewBtn.disabled=true; show('Committing import...','alert-info'); try{ var data=await post(<?= json_encode(url('geography/inec/import/commit')) ?>); if(!data.success){ show(esc(data.message||'Commit failed.'),'alert-danger'); previewBtn.disabled=false; return; } var s=data.data.summary||{}; var rec=data.data.reconciliation||{}; show('<div class="fw-semibold">Import committed (rows pending verification).</div><div class="small">Received: '+(s.received||0)+' | Imported: '+(s.imported||0)+' | Missing: '+(s.missing||0)+' | Duplicates: '+(s.duplicates||0)+' | Invalid: '+(s.invalid||0)+' | Unmatched: '+(s.unmatched||0)+'</div><div class="small">Reconciliation: <strong>'+esc(rec.status||'n/a')+'</strong> | PU rollup: '+esc(rec.national_polling_unit_rollup==null?'-':Number(rec.national_polling_unit_rollup).toLocaleString())+' | Conflicts: '+((rec.conflicts||[]).length)+'</div>','alert-success'); setTimeout(function(){ window.location.reload(); }, 1200);} catch(e){ show('Commit request failed.','alert-danger'); commitBtn.disabled=false; previewBtn.disabled=false; } });
})();
</script>

<script>(function(){
  function applyStateFilters(){ var q=(document.getElementById('stateFilter')?.value||'').toLowerCase(); var z=(document.getElementById('zoneFilter')?.value||''); document.querySelectorAll('#stateRankingTable tbody tr').forEach(function(tr){ var okQ=!q || (tr.dataset.state||'').indexOf(q)!==-1; var okZ=!z || (tr.dataset.zone||'')===z; tr.style.display=(okQ&&okZ)?'':'none'; }); }
  document.getElementById('stateFilter')?.addEventListener('input', applyStateFilters);
  document.getElementById('zoneFilter')?.addEventListener('change', applyStateFilters);
})();</script>
