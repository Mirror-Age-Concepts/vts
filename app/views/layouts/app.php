<?php
/** @var array $content */
use Vts\Core\Auth;
use Vts\Core\Csrf;

$user = Auth::user();
$path = \Vts\Core\Request::path();
$isActive = function (string $prefix) use ($path): bool {
    return $path === $prefix || str_starts_with($path, $prefix . '/') || str_starts_with($path, '/' . $prefix);
};
$can = fn(string $prefix) => $isActive($prefix);
$flash = flash_consume();

// Determine user context
$roleNames = $user ? Auth::roleNames((int)$user['id']) : [];
$isAdmin = $user && Auth::hasRole('super_admin', 'campaign_director');
$fullName = $user ? trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) : '';
if ($fullName === '') { $fullName = 'User'; }
$initials = $user
    ? mb_strtoupper(mb_substr($user['first_name'] ?? 'U', 0, 1) . mb_substr($user['last_name'] ?? '', 0, 1))
    : 'U';
if ($initials === '') { $initials = 'U'; }
$primaryRole = $roleNames[0] ?? 'Team member';

$canQuickSupporter = $user && Auth::hasRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator', 'field_agent');
$canQuickAgent = $user && Auth::hasRole('super_admin', 'campaign_director', 'data_manager', 'lga_coordinator', 'ward_coordinator', 'election_officer', 'event_manager');
$canQuickCampaign = $user && Auth::hasRole('super_admin', 'campaign_director');
$showQuickAdd = $canQuickSupporter || $canQuickAgent || $canQuickCampaign;

$crumbs = $breadcrumbs ?? null;
if ($crumbs === null && !empty($pageTitle) && strcasecmp((string)$pageTitle, 'Dashboard') !== 0) {
    $crumbs = [
        ['label' => 'Dashboard', 'url' => url('dashboard')],
        ['label' => $pageTitle],
    ];
}
$lastCrumb = is_array($crumbs) ? count($crumbs) - 1 : -1;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex,nofollow">
  <title><?= e($pageTitle ?? 'Dashboard') ?> — <?= e(config('app.name')) ?></title>
  <?php include __DIR__ . '/../partials/head_assets.php'; ?>
</head>
<body>
<a class="visually-hidden-focusable vts-skip-link" href="#mainContent">Skip to main content</a>
<div class="vts-backdrop" id="sidebarBackdrop"></div>
<aside class="vts-sidebar" id="appSidebar">
  <a class="vts-brand" href="<?= e(url('dashboard')) ?>">
    <span class="logo-box">VTS</span>
    <span>
      <span class="brand-name">VTS</span><br>
      <span class="brand-tagline">Voter/Supporter Tracking</span>
    </span>
  </a>
  <nav class="vts-nav" aria-label="Primary navigation">
    <div class="nav-section">Command Centre</div>
    <a class="nav-link <?= $can('dashboard') || $path === '/' ? 'active' : '' ?>" href="<?= e(url('dashboard')) ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9"/><rect x="14" y="3" width="7" height="5"/><rect x="14" y="12" width="7" height="9"/><rect x="3" y="16" width="7" height="5"/></svg>
      Dashboard
    </a>
    <div class="nav-section">Campaign</div>
    <a class="nav-link <?= $can('campaigns') ? 'active' : '' ?>" href="<?= e(url('campaigns')) ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3v18h18"/><path d="M7 14l4-4 3 3 5-6"/></svg>
      Campaigns
    </a>
    <a class="nav-link <?= $can('geography') ? 'active' : '' ?>" href="<?= e(url('geography')) ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 20l-7-3V4l7 3 6-3 7 3v13l-7-3-6 3z"/><path d="M9 20V7M15 4v13"/></svg>
      Geography
    </a>

    <a class="nav-link <?= $can('geography/inec-stats') ? 'active' : '' ?>" href="<?= e(url('geography/inec-stats')) ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19h16"/><path d="M7 16V9"/><path d="M12 16V5"/><path d="M17 16v-7"/></svg>
      INEC Voter Stats
    </a>
    <div class="nav-section">Field Operations</div>
    <a class="nav-link <?= $can('supporters') ? 'active' : '' ?>" href="<?= e(url('supporters')) ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      Supporters
    </a>
    <a class="nav-link <?= $can('agents') ? 'active' : '' ?>" href="<?= e(url('agents')) ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/><path d="M12 11v6M9 14h6"/></svg>
      Agents
    </a>
    <a class="nav-link <?= $can('canvassing') ? 'active' : '' ?>" href="<?= e(url('canvassing')) ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M9 13l2 2 4-4"/></svg>
      Canvassing
    </a>
    <a class="nav-link <?= $can('followups') ? 'active' : '' ?>" href="<?= e(url('followups')) ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 17l6-6-6-6M12 19h8"/></svg>
      Follow-ups
    </a>
    <?php if ($user && Auth::hasRole('super_admin','campaign_director','data_manager','lga_coordinator','ward_coordinator','field_agent')): ?>
    <a class="nav-link <?= $can('field-activities') ? 'active' : '' ?>" href="<?= e(url('field-activities')) ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 21s-7-5.1-7-11a7 7 0 0 1 14 0c0 5.9-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
      Field Activity
    </a>
    <?php endif; ?>
    <?php if ($user && Auth::hasRole('super_admin','campaign_director','event_manager','ward_coordinator','lga_coordinator')): ?>
    <a class="nav-link <?= $can('events') ? 'active' : '' ?>" href="<?= e(url('events')) ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
      Events
    </a>
    <?php endif; ?>
    <?php if ($user && Auth::hasRole('super_admin','campaign_director','election_officer','lga_coordinator','ward_coordinator')): ?>
    <a class="nav-link <?= $can('incidents') ? 'active' : '' ?>" href="<?= e(url('incidents')) ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 9v4M12 17h.01M10.3 3.9L1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/></svg>
      Incidents
    </a>
    <?php endif; ?>
    <?php if ($user && Auth::hasRole('super_admin','campaign_director','communications_officer')): ?>
    <a class="nav-link <?= $can('communications') ? 'active' : '' ?>" href="<?= e(url('communications')) ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.38 8.38 0 0 1-8.5 8.5 8.5 8.5 0 0 1-3.8-.9L3 21l1.9-5.7a8.5 8.5 0 1 1 16.1-3.8z"/></svg>
      Communications
    </a>
    <?php endif; ?>
    <?php if ($user && Auth::hasRole('super_admin','campaign_director','election_officer','lga_coordinator','ward_coordinator','field_agent')): ?>
    <a class="nav-link <?= $can('elections') ? 'active' : '' ?>" href="<?= e(url('elections')) ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="10" r="3"/><path d="M12 2a7 7 0 0 0-4 12.7V17h8v-2.3A7 7 0 0 0 12 2z"/><path d="M9 21h6"/></svg>
      Election Ops
    </a>
    <a class="nav-link <?= $can('polling-units') ? 'active' : '' ?>" href="<?= e(url('polling-units')) ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2 2 9l10 7 10-7-10-7z"/><path d="M6 11v6a6 6 0 0 0 12 0v-6"/></svg>
      Polling Units
    </a>
    <?php endif; ?>
    <div class="nav-section">Intelligence</div>
    <a class="nav-link <?= $can('reports') ? 'active' : '' ?>" href="<?= e(url('reports')) ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3v18h18"/><path d="M7 13l3-3 3 3 5-5"/><path d="M18 8h3v3"/></svg>
      Reports
    </a>
    <div class="nav-section">Administration</div>
    <?php if ($isAdmin): ?>
    <a class="nav-link <?= $can('users') ? 'active' : '' ?>" href="<?= e(url('users')) ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      Users &amp; Roles
    </a>
    <?php endif; ?>
    <?php if ($user && Auth::hasRole('super_admin','campaign_director','data_manager')): ?>
    <a class="nav-link <?= $can('imports') ? 'active' : '' ?>" href="<?= e(url('imports')) ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M7 10l5 5 5-5"/><path d="M12 15V3"/></svg>
      Data Imports
    </a>
    <?php endif; ?>
    <?php if ($user && Auth::hasRole('super_admin','campaign_director','auditor','election_officer','data_manager')): ?>
    <a class="nav-link <?= $can('audit') ? 'active' : '' ?>" href="<?= e(url('audit')) ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
      Audit Log
    </a>
    <a class="nav-link <?= $can('privacy') ? 'active' : '' ?>" href="<?= e(url('privacy')) ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
      Privacy &amp; Consent
    </a>
    <?php endif; ?>
    <div class="nav-section">Account</div>
    <a class="nav-link <?= $can('profile') ? 'active' : '' ?>" href="<?= e(url('profile')) ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="10" r="3"/><path d="M7 20.7V19a4 4 0 0 1 4-4h2a4 4 0 0 1 4 4v1.7"/></svg>
      My Profile
    </a>
  </nav>
  <div class="vts-sidebar-footer">
    <span class="status-dot" aria-hidden="true"></span>
    <span><strong>All systems operational</strong><br>Local-first &middot; <?= date('Y') ?></span>
  </div>
</aside>

<div class="vts-main">
  <div class="vts-topbar" id="vtsTopbar">
    <div class="topbar-leading">
      <button class="topbar-toggle d-lg-none" type="button" id="sidebarToggle" aria-label="Open navigation">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
      </button>
      <div class="topbar-title-wrap">
        <?php if (!empty($crumbs)): ?>
        <nav class="d-none d-sm-block" aria-label="Breadcrumb">
          <ol class="vts-breadcrumb">
            <?php foreach ($crumbs as $i => $crumb): ?>
              <li>
                <?php if (!empty($crumb['url']) && $i < $lastCrumb): ?>
                  <a href="<?= e($crumb['url']) ?>"><?= e($crumb['label']) ?></a>
                <?php else: ?>
                  <span<?= $i === $lastCrumb ? ' aria-current="page"' : '' ?>><?= e($crumb['label']) ?></span>
                <?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ol>
        </nav>
        <?php endif; ?>
        <h1 class="page-title mb-0"><?= e($pageTitle ?? 'Dashboard') ?></h1>
        <?php if (!empty($pageSubtitle)): ?><div class="page-subtitle"><?= e($pageSubtitle) ?></div><?php endif; ?>
      </div>
    </div>

    <div class="topbar-actions">
      <?php if ($showQuickAdd): ?>
      <div class="dropdown">
        <button class="btn btn-primary btn-sm quick-add-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Quick add">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
          <span class="d-none d-xl-inline">Quick add</span>
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
          <li><h6 class="dropdown-header">Create new</h6></li>
          <?php if ($canQuickSupporter): ?>
          <li><a class="dropdown-item" href="<?= e(url('supporters/create')) ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/></svg>
            Supporter
          </a></li>
          <li><a class="dropdown-item" href="<?= e(url('canvassing/create')) ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M9 15l2 2 4-4"/></svg>
            Canvassing record
          </a></li>
          <?php endif; ?>
          <?php if ($canQuickAgent): ?>
          <li><a class="dropdown-item" href="<?= e(url('agents/create')) ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/><path d="M12 11v6M9 14h6"/></svg>
            Field agent
          </a></li>
          <?php endif; ?>
          <?php if ($canQuickCampaign): ?>
          <li><hr class="dropdown-divider"></li>
          <li><a class="dropdown-item" href="<?= e(url('campaigns/create')) ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 21V4"/><path d="M4 4h13l-2 3 2 3H4"/></svg>
            Campaign
          </a></li>
          <?php endif; ?>
        </ul>
      </div>
      <?php endif; ?>

      <button class="topbar-icon-btn" type="button" data-theme-toggle aria-pressed="false" aria-label="Switch to dark theme">
        <svg class="theme-icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3 7 7 0 0 0 21 12.8z"/></svg>
        <svg class="theme-icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
      </button>

      <div class="dropdown">
        <button class="user-menu" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Account menu">
          <span class="avatar" aria-hidden="true"><?= e($initials) ?></span>
          <span class="user-meta d-none d-sm-block">
            <span class="user-name d-block"><?= e($fullName) ?></span>
            <span class="user-role d-block"><?= e($primaryRole) ?></span>
          </span>
          <svg class="user-caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
          <li class="px-3 pt-2 pb-1">
            <div class="fw-semibold small"><?= e($fullName) ?></div>
            <div class="text-muted" style="font-size:.72rem"><?= e($user['email'] ?? '') ?></div>
            <div class="mt-2">
              <?php foreach (array_slice($roleNames, 0, 2) as $rn): ?>
                <span class="role-chip"><?= e($rn) ?></span>
              <?php endforeach; ?>
              <?php if (count($roleNames) > 2): ?><span class="role-chip">+<?= count($roleNames) - 2 ?></span><?php endif; ?>
            </div>
          </li>
          <li><hr class="dropdown-divider"></li>
          <li><a class="dropdown-item" href="<?= e(url('profile')) ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="10" r="3"/><path d="M7 20.7V19a4 4 0 0 1 4-4h2a4 4 0 0 1 4 4v1.7"/></svg>
            My profile
          </a></li>
          <li><a class="dropdown-item" href="<?= e(url('dashboard')) ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="7" height="9"/><rect x="14" y="3" width="7" height="5"/><rect x="14" y="12" width="7" height="9"/><rect x="3" y="16" width="7" height="5"/></svg>
            Command centre
          </a></li>
          <li><hr class="dropdown-divider"></li>
          <li>
            <form method="post" action="<?= e(url('logout')) ?>" class="m-0"><?= Csrf::field() ?>
              <button class="dropdown-item text-danger" type="submit">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/></svg>
                Log out
              </button>
            </form>
          </li>
        </ul>
      </div>
    </div>
  </div>

  <main class="p-3 p-md-4" id="mainContent">
    <?php if (!empty($flash)): ?>
      <div class="alert alert-<?= e($flash['type'] === 'error' ? 'danger' : $flash['type']) ?> alert-dismissible fade show" data-autohide="1">
        <?= e($flash['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <?= $content ?>
  </main>

  <footer class="vts-footer">
    <?= e(config('app.name')) ?> &middot; Mirror Age Concepts &middot; <span id="vts-year"><?= date('Y') ?></span>
  </footer>
</div>

<script src="<?= e(asset('vendor/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(asset('vendor/chart.umd.min.js')) ?>"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
