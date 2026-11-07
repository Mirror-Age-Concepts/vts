<?php /** @var string $csrf */ ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex,nofollow">
  <title>Sign in — <?= e(config('app.name')) ?></title>
  <?php include __DIR__ . '/../partials/head_assets.php'; ?>
</head>
<body>
<?php include __DIR__ . '/../partials/auth_nav.php'; ?>
<div class="vts-auth-split">
  <?php include __DIR__ . '/../partials/auth_brand_panel.php'; ?>
  <section class="auth-form-panel">
    <span class="auth-secure-badge">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/></svg>
      Secure Login
    </span>
    <div class="auth-form-panel-inner">
      <div class="vts-auth-card">
        <div class="vts-card">
          <div class="auth-avatar">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 12 0v1"/><path d="M20 21v-1a6 6 0 0 0-4-5.66"/></svg>
          </div>
          <h1 class="auth-card-title">Welcome Back!</h1>
          <p class="auth-card-sub">Sign in to your VTS account to continue</p>

          <form id="loginForm" method="post" action="<?= e(url('login')) ?>">
            <input type="hidden" name="_token" value="<?= e($csrf) ?>">

            <div class="auth-field">
              <label for="email">Email Address</label>
              <input type="email" class="form-control" id="email" name="email" placeholder="Enter your email address" required autofocus autocomplete="username" inputmode="email">
              <svg class="auth-field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="M22 4L12 13 2 4"/></svg>
            </div>

            <div class="auth-field">
              <label for="password">Password</label>
              <input type="password" class="form-control" id="password" name="password" placeholder="Enter your password" required autocomplete="current-password">
              <svg class="auth-field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
              <button class="auth-field-toggle" type="button" id="togglePw" aria-label="Show password" aria-controls="password" aria-pressed="false">
                <svg id="eyeOpen" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:18px;height:18px"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg id="eyeClosed" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:18px;height:18px;display:none"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
              </button>
            </div>

            <div class="auth-remember-row">
              <label><input type="checkbox" name="remember" value="1"> Remember me</label>
              <a href="<?= e(url('forgot-password')) ?>">Forgot Password?</a>
            </div>

            <div id="loginError" class="alert alert-danger d-none" role="alert" aria-live="assertive"></div>

            <button class="auth-btn-login" type="submit" id="loginBtn">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
              Login
            </button>
          </form>

          <div class="auth-or-divider">OR</div>

          <a class="auth-btn-otp" href="<?= e(url('forgot-password')) ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            Login with OTP
          </a>

          <p class="auth-register-link">Don't have an account? <a href="<?= e(url('register')) ?>">Contact Administrator</a></p>
        </div>
      </div>
      <div class="auth-footer">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
        &copy; <?= date('Y') ?> <?= e(config('app.name')) ?>. All rights reserved.
      </div>
    </div>
  </section>
</div>
<script>
  document.getElementById('togglePw').addEventListener('click', function () {
    var pw = document.getElementById('password');
    var open = document.getElementById('eyeOpen');
    var closed = document.getElementById('eyeClosed');
    var show = pw.type === 'password';
    pw.type = show ? 'text' : 'password';
    open.style.display = show ? 'none' : '';
    closed.style.display = show ? '' : 'none';
    this.setAttribute('aria-pressed', show ? 'true' : 'false');
    this.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
  });
  document.getElementById('loginForm').addEventListener('submit', function (ev) {
    ev.preventDefault();
    var btn = document.getElementById('loginBtn');
    var errBox = document.getElementById('loginError');
    errBox.classList.add('d-none');
    btn.disabled = true; btn.textContent = 'Signing in…';
    fetch(this.action, {
      method: 'POST',
      body: new URLSearchParams(new FormData(this)),
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    }).then(function (r) { return r.json(); }).then(function (res) {
      if (res.success && res.data && res.data.needs_2fa) {
        window.location.href = <?= json_encode(url('2fa')) ?>;
        return;
      }
      if (res.success) {
        window.location.href = <?= json_encode(url('dashboard')) ?>;
        return;
      }
      errBox.textContent = res.message || 'Login failed.';
      errBox.classList.remove('d-none');
    }).catch(function () {
      errBox.textContent = 'An error occurred. Please try again.';
      errBox.classList.remove('d-none');
    }).finally(function () {
      btn.disabled = false;
      btn.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:18px;height:18px"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg> Login';
    });
  });
</script>
</body>
</html>
