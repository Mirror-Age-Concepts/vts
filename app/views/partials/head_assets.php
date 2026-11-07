<?php
/**
 * Shared asset head links — vendor everything locally (offline-first).
 * Inter ships locally in /public/assets/fonts/inter (declared in app.css);
 * only two woff2 weights are preloaded to keep first paint cheap.
 *
 * Usage (inside <head>): <?php include __DIR__ . '/../partials/head_assets.php'; ?>
 */
?>
<meta name="color-scheme" content="light dark">
<meta name="theme-color" content="#001c3c" data-theme-color>
<link rel="icon" type="image/svg+xml" href="<?= e(asset('img/favicon.svg')) ?>">
<link rel="preload" href="<?= e(asset('fonts/inter/inter-latin-400-normal.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= e(asset('fonts/inter/inter-latin-600-normal.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<script>
/* Apply the saved/system theme before the stylesheets paint to avoid a flash. */
(function () {
  'use strict';
  var KEY = 'vts-theme';
  var root = document.documentElement;
  var stored = null;
  try { stored = localStorage.getItem(KEY); } catch (e) { /* storage unavailable */ }
  var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
  var theme = (stored === 'light' || stored === 'dark') ? stored : (prefersDark ? 'dark' : 'light');

  function setMeta(t) {
    var meta = document.querySelector('meta[data-theme-color]');
    if (meta) { meta.setAttribute('content', t === 'dark' ? '#0a1120' : '#001c3c'); }
  }
  function syncButtons(t) {
    var pressed = t === 'dark' ? 'true' : 'false';
    var label = t === 'dark' ? 'Switch to light theme' : 'Switch to dark theme';
    document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
      btn.setAttribute('aria-pressed', pressed);
      btn.setAttribute('title', label);
      if (btn.hasAttribute('aria-label')) { btn.setAttribute('aria-label', label); }
    });
  }
  function apply(t) {
    root.setAttribute('data-bs-theme', t);
    setMeta(t);
    syncButtons(t);
    document.dispatchEvent(new CustomEvent('vts:themechange', { detail: { theme: t } }));
  }

  apply(theme);

  document.addEventListener('DOMContentLoaded', function () {
    syncButtons(root.getAttribute('data-bs-theme'));
    document.addEventListener('click', function (ev) {
      var btn = ev.target && ev.target.closest ? ev.target.closest('[data-theme-toggle]') : null;
      if (!btn) { return; }
      ev.preventDefault();
      var next = root.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
      try { localStorage.setItem(KEY, next); } catch (e) { /* noop */ }
      apply(next);
    });
    if (window.matchMedia) {
      var mq = window.matchMedia('(prefers-color-scheme: dark)');
      var onChange = function (ev) {
        var saved = null;
        try { saved = localStorage.getItem(KEY); } catch (e) { /* noop */ }
        if (saved === 'light' || saved === 'dark') { return; }
        apply(ev.matches ? 'dark' : 'light');
      };
      if (mq.addEventListener) { mq.addEventListener('change', onChange); }
      else if (mq.addListener) { mq.addListener(onChange); }
    }
  });
})();
</script>
<link rel="stylesheet" href="<?= e(asset('vendor/bootstrap.min.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
