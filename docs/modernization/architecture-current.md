# VTS — Current Architecture (Module 00)

**Date:** 2026-10-23 · Describes the system exactly as found (post DB recovery).

## 1. High-level flow

```
Browser / Mobile client
        │  HTTP (Apache 2.4.58, mod_rewrite → /vts/public/)
        ▼
public/index.php  (front controller)
   ├─ security headers (nosniff, X-Frame-Options, Referrer-Policy; CSP in prod)
   ├─ Csrf::protect()            → rejects state-changing requests w/o token
   ├─ app/routes.php             → 132 static route definitions
        ▼
Vts\Core\Router (regex {param} matcher) → Vts\Controllers\* (21)
   ├─ Auth::requireRole(...)     → session (web) or bearer token (API/mobile)
   ├─ Database (PDO singleton)   → prepared statements only
   ├─ Audit::record(...)         → audit_logs
   └─ View::render()             → app/views/** (55 files) + layouts/partials
```

No framework. No Composer. No DI container. Everything first-party except
`public/assets/vendor/*` (Bootstrap, Chart.js, Inter — all local copies).

## 2. Layers and files

| Layer | Location | Notes |
|---|---|---|
| Entry point | `public/index.php` (29 lines) | All web + API traffic; `.htaccess` rewrites everything except existing files/dirs to it |
| Routing | `app/core/Router.php`, `app/routes.php` | `$router->get/post('path/{param}', C::class, 'method')`; 132 routes; path matching on `Request::path()` with base-path stripping |
| Controllers | `app/controllers/*.php` (21) | Thin, one public method per route; auth guard per method (or constructor) |
| Core | `app/core/*.php` (10) | Auth, Audit, Controller, Database, Request, Response, Router, Validator, View + `Csrf`, `RateLimit` |
| Middleware | `app/middleware/VerifyCsrfToken.php` | Registered conceptually; enforcement is front-controller (`Csrf::protect()`) |
| Services | `app/services/CsvService.php` | CSV parse + `toCsv` export; no XLSX parsing (despite "Excel" in Workflow — CSV only) |
| Views | `app/views/**` (55 PHP files, 21 modules + `layouts/`, `partials/`) | Server-rendered, `View::render()` with `$layout` wrap; shared `head_assets.php` partial |
| Config | `app/config.php` + `.env` | `config('dot.key')` helper; env loader skips real environment-var precedence |
| Bootstrap | `app/bootstrap.php` | env loader, config, PSR-4 autoloader (`Vts\` → `app/`), global handlers, helpers (`e()`, `url()`, `asset()`, `flash_*`, `normalize_phone()`) |
| Static/assets | `public/assets/` | vendored vendor libs, app.css design system, app.js helpers, uploads/ |
| CLI tools | `install.php` | CLI-only guarded installer (creates DB, migrations, seed, first super-admin) |
| Migrations | `database/*.sql` | ordered schema + seed files (01_access.sql…) |
| Mobile | `app.json`, `package.json` | Expo manifest + dependency lockfile **only** — no JS/TS source |

## 3. Authentication and authorization model

- **Web:** session cookie `vts_session` (HttpOnly, SameSite=Lax, Secure over HTTPS).
  `Auth::attempt()` (email + password + pepper + bcrypt/argon) → `session_regenerate_id(true)` →
  optional 2FA step (`2fa` route pair) → role checks per controller method.
- **API/mobile:** opaque bearer tokens, stored hashed in `api_tokens` (SyncController only).
- **Roles:** 10 seeded roles (`roles` table): super_admin, campaign_director, election_officer,
  data_manager, lga_coordinator, ward_coordinator, field_agent, etc.
  `role_permissions` (241 rows) + `permissions` (59) exist but controllers authorize by
  **role names**, not permission checks — fine-grained permissions are dormant.
- **Audit:** `Audit::record()` writes user, action, module, entity, IP, UA to `audit_logs`.

## 4. Data access patterns

- Single `Database` facade: `fetch / fetchAll / fetchColumn / insert / update / delete`,
  all parameterized (`:name`); `ATTR_EMULATE_PREPARES=false` (real prepares).
- Transactions: explicit `beginTransaction/commit` used in import and sync paths; most single-row
  writes are implicit autocommit.
- Pagination helper interpolates `LIMIT/OFFSET` but **only** with typed ints (safe).
- Every list endpoint filters by `campaign_id` (implicitly the "primary campaign")

## 5. Front-end architecture

- One design system: `public/assets/css/app.css` (CSS custom properties `--vts-*`, layered on
  vendored Bootstrap 5.3.3) consumed by all views via `partials/head_assets.php`.
- `public/assets/js/app.js`: toasts, confirm-on-submit, `form[data-json]` fetch submits,
  `tr[data-href]` row links, mobile sidebar toggle/backdrop/persistence, double-submit guards.
- Charts: Chart.js UMD loaded from local vendor directory; dashboards initialize from data
  attributes/JSON.
- Fully offline-capable: no CDN dependency remains.

## 6. Deployment assumptions (as found)

- XAMPP on Windows, project at `C:\xampp\htdocs\vts`, base path `/vts/public/`.
- Apache serves `public/` directly; uploads are web-readable static files.
- Database credentials and app secrets in root `.env` (not web-reachable).
- `.env.example` documents keys: APP_ENV, APP_DEBUG, APP_URL, APP_BASE_PATH, APP_KEY,
  PEPPER, DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD. *(No values recorded here.)*
- No HTTPS in the current local deployment (cookie flag `Secure` engages automatically when
  `$_SERVER['HTTPS']` is on).

## 7. Known architectural constraints (for later modules)

1. Single "primary campaign" assumption is baked into `primaryCampaign()` — no explicit
   multi-campaign context switching.
2. Role-name lists duplicated as string literals in controllers — a permission matrix
   refactor candidate.
3. The dormant `permissions`/`role_permissions` tables vs. hardcoded role checks is a
   deliberate future-point; do not remove in later modules.
4. `user_geographies` assignment data is written but never read for access decisions (F-01).
5. Sync endpoints are the only `/api` surface; the Workflow.md REST API is unbuilt (F-03).
