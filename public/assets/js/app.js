/* VTS front-end helpers */
(function () {
  'use strict';

  var SIDEBAR_BREAKPOINT = 992;

  /* ---------- utilities ---------- */
  function $(sel, ctx) { return (ctx || document).querySelector(sel); }
  function $$(sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); }

  function toastContainer() {
    var c = document.getElementById('vts-toasts');
    if (!c) {
      c = document.createElement('div');
      c.id = 'vts-toasts';
      c.setAttribute('aria-live', 'polite');
      document.body.appendChild(c);
    }
    return c;
  }

  function closeToast(el) {
    if (!el || !el.parentNode) { return; }
    el.classList.add('out');
    setTimeout(function () { el.remove(); }, 250);
  }

  function showToast(type, message) {
    var wrap = toastContainer();
    var el = document.createElement('div');
    el.className = 'vts-toast ' + (type || 'info');
    var text = document.createElement('div');
    text.textContent = message;
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'vts-toast-close';
    btn.setAttribute('aria-label', 'Dismiss');
    btn.innerHTML = '&times;';
    btn.addEventListener('click', function () { closeToast(el); });
    el.appendChild(text);
    el.appendChild(btn);
    wrap.appendChild(el);
    setTimeout(function () { closeToast(el); }, 6000);
  }

  document.addEventListener('DOMContentLoaded', function () {
    // ----- Sidebar: toggle / backdrop / persistence -----
    var toggler = document.getElementById('sidebarToggle');
    var sidebar = document.getElementById('appSidebar');
    var backdrop = document.getElementById('sidebarBackdrop');

    function openSidebar() {
      sidebar.classList.add('show');
      if (backdrop) { backdrop.classList.add('show'); document.body.style.overflow = 'hidden'; }
      if (toggler) {
        toggler.setAttribute('aria-expanded', 'true');
        toggler.setAttribute('aria-label', 'Close navigation');
      }
    }
    function closeSidebar() {
      sidebar.classList.remove('show');
      if (backdrop) { backdrop.classList.remove('show'); document.body.style.overflow = ''; }
      if (toggler) {
        toggler.setAttribute('aria-expanded', 'false');
        toggler.setAttribute('aria-label', 'Open navigation');
      }
    }
    if (toggler && sidebar) {
      toggler.setAttribute('aria-controls', 'appSidebar');
      toggler.setAttribute('aria-expanded', 'false');
      toggler.addEventListener('click', function () {
        if (sidebar.classList.contains('show')) { closeSidebar(); } else { openSidebar(); }
      });
      if (backdrop) { backdrop.addEventListener('click', closeSidebar); }
      // Close sidebar on mobile after navigating
      sidebar.addEventListener('click', function (ev) {
        var link = ev.target.closest('a.nav-link');
        if (link && window.innerWidth < SIDEBAR_BREAKPOINT) { closeSidebar(); }
      });
      // Escape closes mobile sidebar
      document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape' && sidebar.classList.contains('show') && window.innerWidth < SIDEBAR_BREAKPOINT) {
          closeSidebar();
        }
      });
    }

    // Remember sidebar scroll position across pages
    if (sidebar) {
      var savedScroll = null;
      try { savedScroll = sessionStorage.getItem('vts_sidebar_scroll'); } catch (e) { /* storage unavailable */ }
      if (savedScroll) { sidebar.scrollTop = parseInt(savedScroll, 10) || 0; }
      window.addEventListener('beforeunload', function () {
        try { sessionStorage.setItem('vts_sidebar_scroll', String(sidebar.scrollTop)); } catch (e) { /* noop */ }
      });
    }

    // Keep the active nav link in view when the sidebar overflows
    var activeNav = sidebar ? sidebar.querySelector('.nav-link.active') : null;
    if (activeNav) {
      try { activeNav.scrollIntoView({ block: 'nearest' }); } catch (e) { /* older browsers */ }
    }

    // Topbar elevation once the page scrolls
    var topbar = document.getElementById('vtsTopbar');
    if (topbar) {
      var syncTopbar = function () {
        topbar.classList.toggle('is-scrolled', window.scrollY > 4);
      };
      window.addEventListener('scroll', syncTopbar, { passive: true });
      syncTopbar();
    }

    // Auto-dismiss alerts
    $$('.alert[data-autohide]').forEach(function (el) {
      setTimeout(function () {
        el.classList.add('fade');
        setTimeout(function () { el.remove(); }, 400);
      }, 5000);
    });

    // Confirm dialogs
    $$('form[data-confirm]').forEach(function (form) {
      form.addEventListener('submit', function (ev) {
        var msg = form.getAttribute('data-confirm');
        if (!window.confirm(msg)) {
          ev.preventDefault();
        }
      });
    });

    // Double-submit protection for plain (non-JSON) forms
    $$('form:not([data-json]):not([data-confirm]) button[type=submit]').forEach(function (btn) {
      btn.closest('form').addEventListener('submit', function () {
        if (btn.dataset.submitted === '1') { return; }
        btn.dataset.submitted = '1';
        setTimeout(function () { if (btn && btn.parentNode) { btn.disabled = true; } }, 0);
        // safety: re-enable if submission was blocked by validation
        setTimeout(function () {
          if (btn && btn.form && !btn.form.checkValidity()) { btn.disabled = false; btn.dataset.submitted = ''; }
        }, 50);
      });
    });

    // JSON-submit forms: POST via fetch, toast result, reload on success
    $$('form[data-json]').forEach(function (form) {
      form.addEventListener('submit', function (ev) {
        ev.preventDefault();
        var msg = form.getAttribute('data-confirm');
        if (msg && !window.confirm(msg)) { return; }
        var btn = form.querySelector('button[type=submit]');
        if (btn) { btn.disabled = true; }
        window.vts.post(form.action, new FormData(form))
          .then(function (res) {
            if (res.success) {
              showToast('success', res.message || 'Saved.');
              setTimeout(function () { window.location.reload(); }, 700);
            } else {
              showToast('danger', res.message || 'Something went wrong.');
              if (btn) { btn.disabled = false; }
            }
          })
          .catch(function () {
            showToast('danger', 'Request failed. Please try again.');
            if (btn) { btn.disabled = false; }
          });
      });
    });

    // Tables: optional row-link pattern (tr[data-href]) + Ctrl/Cmd-click friendly
    $$('tr[data-href]').forEach(function (row) {
      row.classList.add('cursor-pointer');
      row.addEventListener('click', function (ev) {
        if (ev.target.closest('a, button, form, input, select, .dropdown')) { return; }
        if (ev.metaKey || ev.ctrlKey) {
          window.open(row.getAttribute('data-href'), '_blank');
        } else {
          window.location.href = row.getAttribute('data-href');
        }
      });
    });

    // Fetch-based JSON helper
    window.vts = {
      post: function (url, data) {
        var body = (data instanceof FormData) ? data : new URLSearchParams(data || {});
        return fetch(url, {
          method: 'POST',
          body: body,
          credentials: 'same-origin',
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (r) { return r.json(); });
      },
      get: function (url) {
        return fetch(url, {
          credentials: 'same-origin',
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (r) { return r.json(); });
      }
    };

    // Toast helper (legacy API)
    window.vtsToast = showToast;
  });
})();
