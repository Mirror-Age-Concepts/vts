<?php /** @var string $csrf */ ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex,nofollow">
  <title>Forgot password — <?= e(config('app.name')) ?></title>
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
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
          </div>
          <h1 class="auth-card-title">Reset Password</h1>
          <p class="auth-card-sub">Enter your account email and we will send a reset link.</p>

          <form id="forgotForm" method="post" action="<?= e(url('forgot-password')) ?>">
            <input type="hidden" name="_token" value="<?= e($csrf) ?>">

            <div class="auth-field">
              <label for="email">Email Address</label>
              <input type="email" class="form-control" id="email" name="email" placeholder="Enter your email address" required autofocus autocomplete="email" inputmode="email">
              <svg class="auth-field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="M22 4L12 13 2 4"/></svg>
            </div>

            <div id="msg" class="alert d-none" role="status" aria-live="polite"></div>

            <button class="auth-btn-login" type="submit" id="forgotBtn">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
              Send Reset Link
            </button>
          </form>

          <p class="auth-register-link mt-3">Remember your password? <a href="<?= e(url('login')) ?>">Back to Sign in</a></p>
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
  document.getElementById('forgotForm').addEventListener('submit', function (ev) {
    ev.preventDefault();
    var msg = document.getElementById('msg');
    var btn = document.getElementById('forgotBtn');
    btn.disabled = true;
    fetch(this.action, {
      method: 'POST',
      body: new URLSearchParams(new FormData(this)),
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    }).then(function (r) { return r.json(); }).then(function (res) {
      msg.classList.remove('d-none', 'alert-success', 'alert-danger');
      if (res.success) {
        msg.classList.add('alert-success');
        msg.textContent = res.message;
        var dev = res.data && res.data.reset_url;
        if (dev) { msg.textContent += '\n' + dev; }
      } else {
        msg.classList.add('alert-danger');
        msg.textContent = res.message || 'Request failed.';
      }
    }).finally(function () { btn.disabled = false; });
  });
</script>
</body>
</html>
