# VTS Modernization — Audit Report (Module 00)

**Date:** 2026-10-23 · **Auditor:** AI modernization pass · **Scope:** entire first-party codebase
**Rule respected:** read-only audit — no production data or source files destroyed.

## 1. Executive summary

VTS is a **well-structured, framework-less PHP 8 MVC application** in materially better
condition than a typical legacy build of its age. The codebase shows deliberate design:

- Consistent MVC layering, PSR-4-style autoloading, strict types everywhere.
- A security-first core (Csrf, RateLimit, Audit, Validator, prepared-station-only DB access).
- 132 routes / 21 controllers / 55 views with **no broken routes and no missing views**.
- 46-table MariaDB schema, fully InnoDB, with 106 foreign keys and 138 secondary indexes.
- Production data intact: 175,673 polling units, 8,764 wards, 774 LGAs, 37 states.

The gaps are concentrated in three areas:

1. **Data-scoping gaps** — the `user_geographies` assignment system exists and is
   manageable in the admin UI, but no controller or query enforces it.
2. **API/mobile half-built** — only `/api/sync/pull|push` exist; the REST API surface
   described in Workflow.md is absent; the Expo/RN project is a manifest-only skeleton.
3. **Operational hardening** — PHP version banner exposure, stale production CSP
   allowlist (CDN-based), unauthenticated uploads directory behavior, no test suite,
   no CI, no scheduled DB backup.

A pre-existing severe incident — a MySQL InnoDB data-dictionary corruption on
2026-10-23 — was **fully recovered** (per-tablespace transport) and is documented in
`database-inventory.md`; all 46 tables are healthy.

## 2. Environment snapshot

| Component | Version / config |
|---|---|
| PHP | 8.2.12 (XAMPP, Win64), extensions: pdo_mysql, mbstring, openssl, gd, fileinfo, zip, curl |
| Web server | Apache 2.4.58 (mod_rewrite enabled), served from `/vts/public/` |
| Database | MariaDB 10.4.32, utf8mb4, 46 tables in `vts_app` |
| Node.js | v22+ / npm 11.17.0 available (used for asset vendoring; no build pipeline for VTS itself) |
| Mobile | Expo manifest present (`app.json` with expo-router plugin); **no RN source code exists** |

Runtime requirements (minimums confirmed by the audit):

- PHP ≥ 8.1 (asserts `str_contains`, `str_starts_with`, typed properties, enums-free but strict types) with pdo_mysql, mbstring, openssl, fileinfo, gd.
- MariaDB/MySQL ≥ 10.4 with InnoDB (foreign keys used heavily).
- Apache with mod_rewrite (or equivalent front-controller rewrite).

## 3. What works (verified, not assumed)

- Login/logout/2FA/forgot-reset flows render and respond with HTTP 200/302 correctly.
- Session cookie: `HttpOnly; SameSite=Lax; Secure when HTTPS`. Session ID regenerated on login.
- CSRF tokens enforced on state-changing requests via `Csrf::protect()` in the front controller.
- All sampled controllers enforce authorization (per-method `Auth::requireRole({...})` or
  constructor-level guard in `CampaignController`/`UserController`).
- Uploads validated with `finfo` MIME sniffing; stored extension derived from the validated
  MIME type, random filename; `move_uploaded_file()` used.
- REST-style JSON endpoints (`form[data-json]`) respond with structured success/error envelopes.
- Vendored front-end assets (Bootstrap 5.3.3, Chart.js 4.4.3, Inter font) all served 200 locally.
- `php -l` clean on every PHP file in `app/` and `install.php`.
- `install.php` is CLI-only because of the guarded added to it (403 over HTTP; verified).

## 4. Findings (ordered by severity)

| # | Severity | Finding | Where |
|---|---|---|---|
| F-01 | **High** | `user_geographies` never enforced in data queries — coordinators/agents see all records of the campaign regardless of assignment | all list/search controllers |
| F-02 | **High** | No automated test suite of any kind; regression risk for every change | project root |
| F-03 | **High** | REST API absent except sync endpoints; mobile studio phase cannot proceed | `app/routes.php` |
| F-04 | **Medium** | Supporter lookups (`findSupporter` etc.) not campaign-scoped; current single-campaign data makes this latent, not exploitable | shared `find*()` helpers |
| F-05 | **Medium** | PHP version + banner disclosed (`X-Powered-By`, `Server` header) | index.php / Apache config |
| F-06 | **Medium** | Production CSP allowlist still references `cdn.jsdelivr.net` (assets are now fully local); `unsafe-inline` allowed for scripts | `public/index.php:19` |
| F-07 | **Medium** | `public/uploads/` served without an `.htaccess` execution guard | `public/uploads/` |
| F-08 | **Medium** | No scheduled `mysqldump` backups; corruption incident had no snapshot to restore from | ops |
| F-09 | **Low** | `.env.example` lacks `AUTH_SESSION_NAME`-style keys present in config (documentation drift) | `.env.example` |
| F-10 | **Low** | Duplicated pagination/filter scaffolding across ~10 controllers (extractable service) | controllers |
| F-11 | **Low** | Logging to a single `storage/logs/app.log` without rotation | `bootstrap.php` |
| F-12 | **Low** | ~20 remaining unique inline `style=""` attributes (design-system exceptions) | views |

## 5. Baseline test plan

Public, unauthenticated checks (performed this session, all passing):

| Check | Expected | Result |
|---|---|---|
| GET `/vts/public/login` | 200, contains form + CSRF field | ✅ 200 |
| GET `/vts/public/register`, `/forgot-password`, `/`, `/about` | 200 | ✅ 200 |
| GET `/vts/public/dashboard` unauthenticated | 302 → login | ✅ 302 |
| GET 6 local vendor/CSS/font assets | 200, byte-accurate | ✅ |
| GET `/vts/install.php` | 403 (CLI guard) | ✅ 403 |
| Session cookie flags | HttpOnly, SameSite=Lax | ✅ |
| Security headers present | nosniff, X-Frame-Options, Referrer-Policy, Cache-Control no-store | ✅ |
| `php -l` over `app/` (every file) | no syntax errors | ✅ |
| Route/view integrity probe (132 routes) | all resolve, all views exist | ✅ |
| Schema health | 46 InnoDB tables, FK constraints present | ✅ (post-recovery) |

Minimum recurring regression checklist (to be automated in Module 01):

1. Login → 2FA skip (non-privileged) → dashboard render.
2. CSRF rejection: POST without token → 4xx.
3. Unauthenticated access to every guarded route family → redirect.
4. Supporter create/show/update with valid geography identifiers.
5. CSV import of a 3-row sample with 1 duplicate.
6. Incident create with evidence upload.
7. Report export CSV byte-length sanity.

## 6. Baseline failures (pre-existing, non-regressions)

- F-01 … F-12 above are **pre-existing conditions**, not regressions from this effort.
- The 2026-10-23 database corruption was pre-existing; it is now **repaired** — data verified.
- No pre-existing broken routes, missing views, or syntax failures were found.

## 7. Recommendation

Proceed to Module 01 (baseline tests + stable environment) immediately: every later
module depends on an executable regression harness. Tackle F-01 (geography scoping)
in the data-model module, F-05/F-06 (headers/CSP) in the hardening module.
