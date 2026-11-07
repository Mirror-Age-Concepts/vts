# VTS — Security Findings (Module 00)

**Date:** 2026-10-23 · Method: static code review + live HTTP probing. No exploit testing;
no destructive actions. Class status: `strategy-class present` vs `vulnerable/unimplemented`.

## Verified controls (present AND effective)

| Control | Implementation | Verified how |
|---|---|---|
| Password storage | bcrypt via PHP `password_hash` + app-level pepper (`PEPPER`), timing-safe compare | code review |
| Session hygiene | HttpOnly + SameSite=Lax + Secure-on-HTTPS cookie, renamed session, `session_regenerate_id(true)` on login | code review, cookie flags over HTTP |
| CSRF | synchronizer token, enforced at front controller for POST/PUT/DELETE, `hash_equals` compare | code review + route behavior |
| SQL injection | parameterized queries only; `ATTR_EMULATE_PREPARES=false`; no string-built SQL with variables (LIMIT/OFFSET ints typed) | grep sweep whole `app/` |
| XSS | output escaped via `e()` (htmlspecialchars ENT_QUOTES); raw-echo usage not found in views sweep | code review |
| Rate limiting | login limiter persisted in `rate_limits` DB table | code + table data |
| AuthZ per route | every controller method calls `Auth::requireRole(...)` or the constructor guard runs; SyncController uses token validation | 95 guard call-sites counted |
| Upload safety | `finfo` MIME sniff + extension remapped from validated MIME + random names + `move_uploaded_file`; incident uploads add pdf/gif/bmp to allowlist | code review |
| Info disclosure (general) | debug exceptions gated behind `app.debug`; generic 500 page in production | code review |
| Installer | `install.php` CLI-guarded → HTTP returns 403 | live probe |
| Security headers | X-Content-Type-Options, X-Frame-Options SAMEORIGIN, Referrer-Policy, no-store cache | live probe |
| Audit trail | writes actor/action/entity/IP/UA; failures swallowed safely | code review |

## Findings

### S-01 · Unused restriction data = no record-level scoping (High)
`user_geographies` (assignments per user to states/LGAs/wards/PUs) is maintained in admin
screens, but zero queries consult it. A `ward_coordinator` can read every supporter of the
campaign, not just their geography. Single-campaign data makes this currently theoretical,
but it is the biggest security-relevant gap.
**Fix direction:** enforce geo filters in the shared query builders and validate `find*()` lookups
against the user's scope or role exemption (later module).

### S-02 · Fine-grained permissions dormant (Medium)
`permissions` + `role_permissions` seeded but never queried. Controllers use explicit role-name
lists in code (95 sites). Not directly exploitable, but a future-proofing/maintenance risk:
renaming a role or adding a role needs code edits everywhere.

### S-03 · Lookups not campaign-scoped (Medium)
Shared `find*()` helpers fetch strictly by id + `deleted_at IS NULL`. With multi-campaign data
these become classic IDOR. **Fix direction:** extend `find*()` with caller-context scope.

### S-04 · HTTP banner exposure (Low) — ✅ fixed 2026-10-27
`X-Powered-By` is removed per request (`SecurityHeaders::emit()`), and the XAMPP configs are set
to `expose_php=Off`, `ServerTokens Prod`, `ServerSignature Off` (backups: `*.bak-vts`).
Residual: the `Server:` header still names Apache/the OS family by necessity.

### S-05 · Stale production CSP (Low) — ✅ fixed 2026-10-27
CSP is built in `Vts\Core\SecurityHeaders::policy()`: local-only sources (no CDN), plus
`object-src 'none'`, `base-uri 'self'`, `frame-ancestors 'self'`, `form-action 'self'`.
It is **enforced** in production and sent as `Content-Security-Policy-Report-Only` elsewhere
(dev is browsable via 127.0.0.1/LAN while `asset()` emits absolute `APP_URL` URLs).
Residual: `'unsafe-inline'` remains for scripts/styles until the nonce migration replaces the
inline blocks/handlers in views.

### S-06 · `public/uploads/` lacks its own `.htaccess` (Low) — ✅ fixed 2026-10-27
`public/uploads/.htaccess` denies execution (`Require all denied` + `SetHandler none` +
`php_flag engine off` for script extensions/HTML) and adds `nosniff`. `IncidentController` now
derives the stored extension from the validated MIME type, never the client filename.

### S-07 · API tokens: opaque + hashed at rest ✅ — but no expiry/refresh semantics beyond
the sync use (Low). Document expiry policy when the mobile module lands.

### S-08 · CSRF token is per-session, not per-form rotation (Info)
Single token reuse is acceptable synchronizer practice; fine as-is.

### S-09 · Login/registration endpoints publicly detailed above are the only anonymous
surface ✅ — geography public read endpoints (`/geo/states`, `/geo/lgas/{state}`) are
intentional for registration UX (Low-risk: reference data only).

### S-10 · No security automation (High, process)
No dependency audit, no CI, no static analysis, no automated smoke/regression tests.
Adds confidence only when run regularly (Module 01).

## Module 04 hardening follow-ups (2026-10-27)

- **Env parsing:** `vts_load_env()` now ignores inline `# comments` outside quotes and parses
  quoted values to their closing quote. Previously a copied `.env.example` produced values like
  `development   # development | production` (which also silently disabled the production CSP).
- **Log rotation:** `app.log` rotates at 5 MB, keeping 5 copies (`vts_log_rotate()`), and rotation
  failures never drop the entry.
- **Login throttle:** a successful login now clears the failure bucket (previously every attempt,
  including successful logins, accumulated until a normal user hit the 5-per-5-minutes limit).
  Attempts are counted before the strictly-greater comparison, so the 6th attempt after 5 failures
  is refused; a blocked client's retries bump the counter but never move the window end, so they
  cannot extend the lockout. The login endpoint answers 429 with `Retry-After` (the AJAX form still
  shows the message inline).
- **Session review:** strict mode, cookie-only ids, `secure` on HTTPS, `HttpOnly` + `SameSite=Lax`,
  `session_regenerate_id(true)` on login and 2FA establish, 8-hour lifetime. Residual: no idle
  timeout or per-device session registry (not required for the single-campaign deployment).
- **Open:** nonce-based CSP (needs the inline script/handler cleanup in views); permission-table
  activation (currently role-only authorization via `Auth::hasRole()`).

## Conclusion
The **base security posture is sound** for a single-campaign, role-gated CRM: injection,
XSS, CSRF, session, upload, and auth surfaces are consistently handled. The priority next
steps are record-level scoping (S-01/S-03), production hardening flags (S-04/S-05), and
the baseline tooling to keep regressions visible (S-10).
