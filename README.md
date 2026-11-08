# VTS — Voter/Supporter Tracking & Campaign Field Management System

Campaign CRM + field-operations web platform for organizing contacts, coordinators
and field agents geographically — with canvassing, follow-ups, polling-unit
operations, incidents, audit and privacy modules.

**Stack:** plain PHP 8 MVC (no framework) · MariaDB 10.4 · Bootstrap 5.3 (vendored) · Chart.js (vendored)

## Project layout

```
app/            MVC application
  controllers/  21 controllers (auth, supporters, agents, canvassing, …)
  core/         framework-less core: Router, Auth, Database, Csrf, Validator, …
  middleware/   CSRF verification
  services/     CsvService (CSV/XLSX import pipeline)
  views/        21 view modules + partials + layout
  bootstrap.php env loader, autoloader, error handling, helpers
  config.php    application configuration (reads .env)
  routes.php    all HTTP routes
database/       ordered migrations + seed data (01_access.sql … seed_04)
public/         web root: index.php front controller, assets, uploads
  assets/vendor bootstrap + chart.js (local copies — offline-first)
  assets/fonts  Inter (local copies — offline-first)
storage/logs    application log
app.json, package.json  Expo/React-Native shell (future field-agent mobile app)
Workflow.md     full requirements / modules / phases document
```

## Local development (XAMPP)

1. Apache + MySQL running via the XAMPP Control Panel.
2. Environment lives in `.env` (see `.env.example`): DB name/credentials, `APP_URL`,
   `APP_KEY` (signing), `PEPPER` (password hashing salt).
3. Open `http://localhost/vts/public` (redirects to `/login`).
4. Full database rebuild: `php install.php` (CLI only; web access is blocked by design).

## Front-end conventions

- One design system: `public/assets/css/app.css` (layered on top of vendored Bootstrap).
  All third-party assets are stored locally so the app keeps working on poor field
  connectivity — no CDN is required.
- Shared `<head>` asset block lives in `app/views/partials/head_assets.php`
  (auth/public pages and the main layout all include it).
- Utility classes: `mw-*` (max-width), `text-70/72/75/85` (micro text), `scroll-pre`,
  `scroll-list`, `avatar-lg`, `profile-photo`.
- Front-end JS helpers in `public/assets/js/app.js`: toasts, confirm dialogs,
  `form[data-json]` fetch submissions, row links via `tr[data-href]`,
  mobile-sidebar backdrop/persistence, double-submit protection.

## Operational notes

- MySQL may run as a standalone process (`mysqld --standalone`) rather than via the
  XAMPP control panel — check `tasklist /FI "IMAGENAME eq mysqld.exe"` if unsure.
- Keep regular `mysqldump` backups; the production schema is `vts_app`.
- 2026-10-23: the database suffered an InnoDB dictionary/tablespace corruption which
  was fully recovered via per-tablespace transport; keep the snapshot dump somewhere
  safe when one is taken.
