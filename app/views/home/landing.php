<?php $active = 'home'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex,nofollow">
  <meta name="description" content="VTS brings supporter records, field agents, canvassing, follow-ups and campaign reporting into one secure command centre.">
  <title><?= e(config('app.name')) ?></title>
  <?php include __DIR__ . '/../partials/head_assets.php'; ?>
</head>
<body class="lp-body">

<?php include __DIR__ . '/../partials/auth_nav.php'; ?>

<section class="lp-hero-wrap">
  <div class="container">
    <div class="lp-hero">
      <div class="lp-hero-left">
        <div class="lp-hero-logo">
          <div class="lp-hero-logo-icon">
            <svg viewBox="0 0 36 36" fill="none" aria-hidden="true">
              <circle cx="18" cy="14" r="6" fill="#fff" opacity=".9"/>
              <path d="M8 30c0-5.5 4.5-10 10-10s10 4.5 10 10" fill="#fff" opacity=".7"/>
              <circle cx="12" cy="12" r="4" fill="#fff"/>
              <path d="M4 26c0-4.4 3.6-8 8-8s8 3.6 8 8" fill="#fff" opacity=".6"/>
              <path d="M24 8l3 3-3 3" stroke="#22c55e" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" transform="translate(4,-2) scale(.7)"/>
            </svg>
          </div>
          <div>
            <div class="lp-hero-logo-text">VTS</div>
            <div class="lp-hero-logo-sub">Voters / Supporters<br>Tracking System</div>
          </div>
        </div>

        <span class="lp-eyebrow"><span class="status-dot" aria-hidden="true"></span> Built for field-first campaigns</span>

        <h1 class="lp-hero-title">Know your supporters. <span class="grad">Move your campaign forward.</span></h1>
        <p class="lp-hero-desc">VTS brings supporter records, agent assignments, canvassing, follow-ups and reporting into one command centre — so every field decision is backed by current, organized data.</p>

        <div class="lp-hero-features">
          <span class="lp-hero-feat">
            <span class="lp-hero-feat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></span>
            <span>Supporter database</span>
          </span>
          <span class="lp-hero-feat">
            <span class="lp-hero-feat-icon green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 21s-7-5.1-7-11a7 7 0 0 1 14 0c0 5.9-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg></span>
            <span>Field agents</span>
          </span>
          <span class="lp-hero-feat">
            <span class="lp-hero-feat-icon purple"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 3v18h18"/><path d="M7 13l3-3 3 3 5-5"/><path d="M18 8h3v3"/></svg></span>
            <span>Live insights</span>
          </span>
          <span class="lp-hero-feat">
            <span class="lp-hero-feat-icon green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/></svg></span>
            <span>Secure access</span>
          </span>
        </div>

        <div class="lp-hero-actions">
          <a class="lp-hero-cta" href="<?= e(url('login')) ?>">
            Get started
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
          </a>
          <a class="lp-hero-secondary" href="#platform">Explore the platform</a>
        </div>

        <div class="lp-hero-trust">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/></svg>
          <div><strong>Secure. Organized. Intelligent.</strong><br>Role-based access, consent tracking and a full audit trail on every action.</div>
        </div>
      </div>

      <div class="lp-hero-right">
        <div class="lp-hero-media">
          <img src="<?= e(asset('img/vts1.jpg')) ?>" alt="A voter casts her ballot at a polling unit in Nigeria." width="1280" height="720" fetchpriority="high" decoding="async">
          <div class="lp-hero-caption">
            <div class="caption-eyebrow">Election day, in focus</div>
            <blockquote>Every contact, every visit, every result — accounted for.</blockquote>
            <div class="caption-meta">
              <span>Supporter tracking</span>
              <span>Field operations</span>
              <span>Live reporting</span>
            </div>
          </div>
        </div>

        <div class="lp-float-card top">
          <div class="float-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
          </div>
          <div>
            <div class="float-label">Supporters</div>
            <div class="float-value">Organized by ward</div>
          </div>
        </div>

        <div class="lp-float-card bottom">
          <div class="float-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 3v18h18"/><path d="M7 13l3-3 3 3 5-5"/><path d="M18 8h3v3"/></svg>
          </div>
          <div>
            <div class="float-label">Field insight</div>
            <div class="float-value">Live canvassing totals</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="lp-section lp-section-alt" id="platform">
  <div class="container">
    <div class="lp-section-head">
      <div class="lp-kicker">Platform</div>
      <h2>One system for every stage of the field operation</h2>
      <p>Replace scattered spreadsheets and chat threads with a single, accountable source of campaign truth.</p>
    </div>
    <div class="row g-3 g-lg-4">
      <div class="col-md-6 col-xl-3">
        <div class="lp-feat-card">
          <div class="ic">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
          </div>
          <h3>Supporter database</h3>
          <p>Supporters grouped by state, LGA, ward and polling unit, with CSV import and export when you need it.</p>
        </div>
      </div>
      <div class="col-md-6 col-xl-3">
        <div class="lp-feat-card">
          <div class="ic green">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/><path d="M12 11v6M9 14h6"/></svg>
          </div>
          <h3>Field agents</h3>
          <p>Assign agents to areas, verify identity and keep a clear view of who is active in the field.</p>
        </div>
      </div>
      <div class="col-md-6 col-xl-3">
        <div class="lp-feat-card">
          <div class="ic amber">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M9 13l2 2 4-4"/></svg>
          </div>
          <h3>Canvassing &amp; follow-ups</h3>
          <p>Record door-to-door outcomes, schedule follow-ups and close the loop on every supporter lead.</p>
        </div>
      </div>
      <div class="col-md-6 col-xl-3">
        <div class="lp-feat-card">
          <div class="ic cyan">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 3v18h18"/><path d="M7 13l3-3 3 3 5-5"/><path d="M18 8h3v3"/></svg>
          </div>
          <h3>Reports &amp; audit</h3>
          <p>Live dashboards, CSV exports and a complete audit trail on every action taken in the system.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="lp-section">
  <div class="container">
    <div class="lp-split">
      <div class="lp-split-media">
        <img src="<?= e(asset('img/vts2.jpg')) ?>" alt="Election officials processing ballots under a canopy at a polling unit." width="1440" height="803" loading="lazy" decoding="async">
        <span class="media-tag">Command centre &middot; live</span>
      </div>
      <div class="lp-split-copy">
        <span class="lp-badge">Field operations</span>
        <h2 class="mt-3">From the doorstep to the command centre.</h2>
        <p>Agents log visits and outcomes as they happen. Coordinators see coverage by ward and polling unit, while directors get a live read on momentum — without waiting for end-of-day reports.</p>
        <ul class="lp-checklist">
          <li><span class="check-bullet" aria-hidden="true">&#10003;</span> Role-based access for directors, coordinators and field agents</li>
          <li><span class="check-bullet" aria-hidden="true">&#10003;</span> Cascading geography: state, LGA, ward and polling unit</li>
          <li><span class="check-bullet" aria-hidden="true">&#10003;</span> Follow-ups that surface before they go stale</li>
          <li><span class="check-bullet" aria-hidden="true">&#10003;</span> Export-ready reports and a complete audit record</li>
        </ul>
        <a class="btn btn-primary" href="<?= e(url('login')) ?>">Sign in to explore</a>
      </div>
    </div>
  </div>
</section>

<section class="lp-section lp-section-alt">
  <div class="container">
    <div class="lp-section-head">
      <div class="lp-kicker">How it works</div>
      <h2>Three steps to a structured campaign</h2>
      <p>Get the command centre ready, map the territory, then start mobilizing with confidence.</p>
    </div>
    <div class="lp-steps">
      <div class="lp-step">
        <div class="step-no">1</div>
        <h3>Set up your campaign</h3>
        <p>Create a campaign, assign the aspirant and mark the primary campaign for your team.</p>
      </div>
      <div class="lp-step">
        <div class="step-no">2</div>
        <h3>Map your territory</h3>
        <p>Configure states, LGAs, wards, polling units and the custom areas your agents cover.</p>
      </div>
      <div class="lp-step">
        <div class="step-no">3</div>
        <h3>Mobilize and measure</h3>
        <p>Register supporters, log field activity and act on live dashboards and reports.</p>
      </div>
    </div>
  </div>
</section>

<section class="lp-section">
  <div class="container">
    <div class="lp-cta-banner">
      <h2>Ready to run your campaign the structured way?</h2>
      <p>Sign in to the command centre and take control of every contact in your constituency.</p>
      <a class="btn btn-light btn-lg" href="<?= e(url('login')) ?>">Go to sign in</a>
    </div>
  </div>
</section>

<footer class="lp-footer py-4">
  <div class="container d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div>
      <div class="footer-brand"><?= e(config('app.short_name')) ?> &middot; <?= e(config('app.name')) ?></div>
      <div class="footer-note">Campaign field management, organized end to end.</div>
    </div>
    <div class="footer-note">&copy; <?= date('Y') ?> Mirror Age Concepts &middot; Authorized personnel only.</div>
  </div>
</footer>

</body>
</html>
