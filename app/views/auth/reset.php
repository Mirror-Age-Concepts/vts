<?php /** @var string $csrf @var string $token */ ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex,nofollow">
  <title>Set new password — <?= e(config('app.name')) ?></title>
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
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/></svg>
          </div>
          <h1 class="auth-card-title">Set a New Password</h1>
          <p class="auth-card-sub">Minimum <?= (int)config('auth.password_min_length') ?> characters required.</p>

          <form id="resetForm" method="post" action="<?= e(url('reset-password')) ?>">
            <input type="hidden" name="_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="token" value="<?= e($token) ?>">

            <div class="auth-field">
              <label for="password">New Password</label>
              <input type="password" class="form-control" id="password" name="password" placeholder="Enter new password" required minlength="<?= (int)config('auth.password_min_length') ?>" autocomplete="new-password">
              <svg class="auth-field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            </div>

            <div class="auth-field">
              <label for="password_confirmation">Confirm Password</label>
              <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" placeholder="Re-enter password" required autocomplete="new-password">
              <svg class="auth-field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            </div>

            <div id="msg" class="alert d-none" role="status" aria-live="polite"></div>

            <button class="auth-btn-login" type="submit" id="resetBtn">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/></svg>
              Update Password
            </button>
          </form>

          <p class="auth-register-link mt-3"><a href="<?= e(url('login')) ?>">Back to Sign in</a></p>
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
  document.getElementById('resetForm').addEventListener('submit', function (ev) {
    ev.preventDefault();
    var msg = document.getElementById('msg');
    var btn = document.getElementById('resetBtn');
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
        msg.textContent = 'Password updated. Redirecting to login…';
        setTimeout(function () { window.location.href = <?= json_encode(url('login')) ?>; }, 1200);
      } else {
        msg.classList.add('alert-danger');
        msg.textContent = res.message || 'Request failed.';
        btn.disabled = false;
      }
    });
  });
</script>
</body>
</html>
