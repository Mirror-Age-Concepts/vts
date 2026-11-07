<?php /** @var string $csrf */ ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex,nofollow">
  <title>Register — <?= e(config('app.name')) ?></title>
  <?php include __DIR__ . '/../partials/head_assets.php'; ?>
</head>
<body>
<?php include __DIR__ . '/../partials/auth_nav.php'; ?>
<div class="vts-auth-split">
  <?php include __DIR__ . '/../partials/auth_brand_panel.php'; ?>
  <section class="auth-form-panel">
    <span class="auth-secure-badge">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/></svg>
      Secure Registration
    </span>
    <div class="auth-form-panel-inner">
      <div class="vts-auth-card">
        <div class="vts-card">
          <div class="auth-avatar">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>
          </div>
          <h1 class="auth-card-title">Create Account</h1>
          <p class="auth-card-sub">Register as a field agent to join your campaign team.</p>

          <form id="registerForm" method="post" action="<?= e(url('register')) ?>">
            <input type="hidden" name="_token" value="<?= e($csrf) ?>">

            <div class="auth-field-row">
              <div class="auth-field">
                <label for="first_name">First Name</label>
                <input type="text" class="form-control" id="first_name" name="first_name" placeholder="First name" required autofocus autocomplete="given-name">
                <svg class="auth-field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 12 0v1"/></svg>
              </div>
              <div class="auth-field">
                <label for="last_name">Last Name</label>
                <input type="text" class="form-control" id="last_name" name="last_name" placeholder="Last name" required autocomplete="family-name">
                <svg class="auth-field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 12 0v1"/></svg>
              </div>
            </div>

            <div class="auth-field">
              <label for="email">Email Address</label>
              <input type="email" class="form-control" id="email" name="email" placeholder="Enter your email address" required autocomplete="email" inputmode="email">
              <svg class="auth-field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="M22 4L12 13 2 4"/></svg>
            </div>

            <div class="auth-field">
              <label for="phone">Phone Number</label>
              <input type="tel" class="form-control" id="phone" name="phone" placeholder="e.g. 08012345678" required autocomplete="tel" inputmode="tel">
              <svg class="auth-field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
            </div>

            <div class="auth-field-row">
              <div class="auth-field">
                <label for="state_id">State</label>
                <select class="form-select" id="state_id" name="state_id" required>
                  <option value="">— Select State —</option>
                </select>
              </div>
              <div class="auth-field">
                <label for="lga_id">LGA</label>
                <select class="form-select" id="lga_id" name="lga_id" required disabled>
                  <option value="">— Select LGA —</option>
                </select>
              </div>
            </div>

            <div class="auth-field">
              <label for="password">Password</label>
              <input type="password" class="form-control" id="password" name="password" placeholder="Create a password" required minlength="<?= (int)config('auth.password_min_length') ?>" autocomplete="new-password">
              <svg class="auth-field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            </div>

            <div class="auth-field">
              <label for="password_confirmation">Confirm Password</label>
              <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" placeholder="Re-enter password" required autocomplete="new-password">
              <svg class="auth-field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            </div>

            <div id="msg" class="alert d-none" role="status" aria-live="polite"></div>

            <button class="auth-btn-login" type="submit" id="registerBtn">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>
              Create Account
            </button>
          </form>

          <p class="auth-register-link mt-3">Already have an account? <a href="<?= e(url('login')) ?>">Sign in</a></p>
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
(function () {
  var stateSel = document.getElementById('state_id');
  var lgaSel   = document.getElementById('lga_id');
  var statesUrl = <?= json_encode(url('geo/states')) ?>;
  var lgasUrl   = <?= json_encode(url('geo/lgas')) ?>;

  // Load states
  fetch(statesUrl, { credentials:'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
    .then(function (r) { return r.json(); })
    .then(function (res) {
      var data = res.data || res;
      data.forEach(function (s) {
        var opt = document.createElement('option');
        opt.value = s.id;
        opt.textContent = s.name;
        stateSel.appendChild(opt);
      });
    });

  // Load LGAs on state change
  stateSel.addEventListener('change', function () {
    lgaSel.innerHTML = '<option value="">— Select LGA —</option>';
    lgaSel.disabled = true;
    if (!stateSel.value) return;
    fetch(lgasUrl + '/' + stateSel.value, { credentials:'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        var data = res.data || res;
        data.forEach(function (l) {
          var opt = document.createElement('option');
          opt.value = l.id;
          opt.textContent = l.name;
          lgaSel.appendChild(opt);
        });
        lgaSel.disabled = false;
      });
  });

  // Submit
  document.getElementById('registerForm').addEventListener('submit', function (ev) {
    ev.preventDefault();
    var msg = document.getElementById('msg');
    var btn = document.getElementById('registerBtn');
    msg.classList.add('d-none');
    btn.disabled = true; btn.textContent = 'Creating account…';
    fetch(this.action, {
      method: 'POST',
      body: new URLSearchParams(new FormData(this)),
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    }).then(function (r) { return r.json(); }).then(function (res) {
      msg.classList.remove('d-none', 'alert-success', 'alert-danger');
      if (res.success) {
        msg.classList.add('alert-success');
        msg.textContent = res.message || 'Registration successful!';
        setTimeout(function () { window.location.href = <?= json_encode(url('login')) ?>; }, 2500);
      } else {
        msg.classList.add('alert-danger');
        msg.textContent = res.message || 'Registration failed.';
        btn.disabled = false; btn.textContent = 'Create Account';
      }
    }).catch(function () {
      msg.classList.remove('d-none');
      msg.classList.add('alert-danger');
      msg.textContent = 'An error occurred. Please try again.';
      btn.disabled = false; btn.textContent = 'Create Account';
    });
  });
})();
</script>
</body>
</html>
