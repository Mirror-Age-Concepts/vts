<?php /** Shared navbar for public/auth pages. @var string|null $active  */ ?>
<nav class="vts-auth-nav">
  <div class="container d-flex align-items-center justify-content-between py-2">
    <a class="d-flex align-items-center gap-2 text-decoration-none" href="<?= e(url('/')) ?>">
      <span class="logo-box-sm">VTS</span>
      <span class="auth-nav-brand">VTS</span>
    </a>
    <div class="d-flex align-items-center gap-1 gap-sm-2">
      <a class="auth-nav-link <?= ($active ?? '') === 'home' ? 'active' : '' ?>" href="<?= e(url('/')) ?>">Home</a>
      <a class="auth-nav-link <?= ($active ?? '') === 'about' ? 'active' : '' ?>" href="<?= e(url('about')) ?>">About</a>
      <button class="auth-nav-icon-btn" type="button" data-theme-toggle aria-pressed="false" aria-label="Switch to dark theme">
        <svg class="theme-icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3 7 7 0 0 0 21 12.8z"/></svg>
        <svg class="theme-icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
      </button>
      <a class="btn btn-primary btn-sm ms-2" href="<?= e(url('login')) ?>">Sign in</a>
    </div>
  </div>
</nav>
