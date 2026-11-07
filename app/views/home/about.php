<?php /** @var string $active  */ $active = 'about'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex,nofollow">
  <title>About — <?= e(config('app.name')) ?></title>
  <?php include __DIR__ . '/../partials/head_assets.php'; ?>
</head>
<body>
<?php include __DIR__ . '/../partials/auth_nav.php'; ?>

<main class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-8">
      <div class="vts-card p-4 p-md-5">
        <span class="lp-badge mb-3">About the platform</span>
        <h1 class="h3 fw-bold mb-3">Voter / Supporter Tracking System</h1>
        <p class="text-muted">
          VTS is a campaign field-management command centre built for grassroots political
          organisations. It brings every voter record, field agent, canvassing run and
          election-day operation into one structured, audited system.
        </p>
        <h2 class="h5 fw-bold mt-4 mb-3">What it does</h2>
        <ul class="list-unstyled d-flex flex-column gap-2">
          <li class="d-flex gap-2"><span class="check-bullet">✓</span> Maintain a supporter database grouped by state, LGA, ward and polling unit, with CSV import &amp; export.</li>
          <li class="d-flex gap-2"><span class="check-bullet">✓</span> Register field agents, assign areas and verify identity before they hit the field.</li>
          <li class="d-flex gap-2"><span class="check-bullet">✓</span> Log canvassing outcomes, schedule follow-ups and track every contact history.</li>
          <li class="d-flex gap-2"><span class="check-bullet">✓</span> Run events, record attendance and capture field incidents with evidence.</li>
          <li class="d-flex gap-2"><span class="check-bullet">✓</span> Broadcast SMS/email communications with an approval workflow.</li>
          <li class="d-flex gap-2"><span class="check-bullet">✓</span> Manage election-day situation reports and polling-unit check-ins.</li>
          <li class="d-flex gap-2"><span class="check-bullet">✓</span> Protect supporter privacy with consent controls and data-subject requests.</li>
        </ul>
        <h2 class="h5 fw-bold mt-4 mb-3">Built on a solid foundation</h2>
        <p class="text-muted mb-0">
          A relational database, role-based access control, a complete audit trail and
          offline-sync for field devices — engineered by Mirror Age Concepts.
        </p>
      </div>
      <div class="text-center mt-4">
        <a class="btn btn-primary px-4" href="<?= e(url('login')) ?>">Sign in to VTS</a>
        <a class="btn btn-outline-secondary ms-2" href="<?= e(url('/')) ?>">Back to home</a>
      </div>
    </div>
  </div>
</main>

<footer class="vts-auth-footer">
  <div class="container d-flex flex-wrap justify-content-between gap-2 align-items-center py-3">
    <span class="small"><?= e(config('app.name')) ?> &middot; Mirror Age Concepts</span>
    <span class="small">Authorized personnel only.</span>
  </div>
</footer>

</body>
</html>
