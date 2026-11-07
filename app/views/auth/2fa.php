<?php /** @var string $csrf @var int $user_id */ ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex,nofollow">
  <title>Two-factor verification — <?= e(config('app.name')) ?></title>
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
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><circle cx="12" cy="12" r="3"/><path d="M12 9V7m0 8v-2"/></svg>
          </div>
          <h1 class="auth-card-title">Two-Factor Verification</h1>
          <p class="auth-card-sub">Enter the one-time code provided by your administrator.</p>

          <form id="twofaForm" method="post" action="<?= e(url('2fa')) ?>">
            <input type="hidden" name="_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="user_id" value="<?= (int)$user_id ?>">

            <div class="auth-field">
              <label for="code">Verification Code</label>
              <input type="text" class="form-control auth-code-input" id="code" name="code" placeholder="Enter your verification code" required autofocus maxlength="10" inputmode="numeric" autocomplete="one-time-code">
              <svg class="auth-field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            </div>

            <div id="msg" class="alert d-none" role="alert" aria-live="assertive"></div>

            <button class="auth-btn-login" type="submit" id="twofaBtn">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/></svg>
              Verify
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
  document.getElementById('twofaForm').addEventListener('submit', function (ev) {
    ev.preventDefault();
    var msg = document.getElementById('msg');
    var btn = document.getElementById('twofaBtn');
    btn.disabled = true;
    fetch(this.action, {
      method: 'POST',
      body: new URLSearchParams(new FormData(this)),
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    }).then(function (r) { return r.json(); }).then(function (res) {
      if (res.success) { window.location.href = <?= json_encode(url('dashboard')) ?>; return; }
      msg.classList.remove('d-none');
      msg.classList.add('alert-danger');
      msg.textContent = res.message || 'Verification failed.';
      btn.disabled = false;
    });
  });
</script>
</body>
</html>
