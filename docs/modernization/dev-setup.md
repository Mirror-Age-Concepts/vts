# VTS — Developer Setup & Stable Environment (Module 01)

Everything here was executed and verified on 2026-10-23.

## Requirements (verified, not assumed)

| Requirement | Verified value |
|---|---|
| PHP | 8.2+ (verified on 8.2.12 XAMPP build); strict types throughout |
| Required extensions | pdo_mysql, mbstring, openssl, gd, fileinfo, zip, curl (all present) |
| Database | MariaDB 10.4+ / MySQL 8 compatible; InnoDB mandatory (106 FKs) |
| Web server | Apache 2.4 with mod_rewrite; web root `public/`, base `/vts/public/` |
| Composer | 2.10+ (dev tooling: PHPUnit) |
| Node/npm | optional (mobile shell + asset tooling only) |

## Setup steps

1. Start Apache + MySQL (XAMPP control panel, or standalone `mysqld`).
2. Copy `.env.example` → `.env` if absent. Keys (values excluded from docs):
   `APP_ENV, APP_DEBUG, APP_URL, APP_BASE_PATH, APP_KEY, PEPPER, DB_HOST,
   DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD`.
   The `.env` loader gives **real environment variables precedence**, then parses
   quoted values, and supports boolean/null literals via `env()`.
3. `composer install` (dev only; production needs no Composer packages).
4. Run migrations + seed locally only via `php install.php` (CLI-only; HTTP 403).
5. Test suite (fresh guarded `vts_test` DB every run):
   - Preferred: `vendor\bin\phpunit.bat` (or `php tests\run.php`)
   - Zero-dependency offline fallback built into `tests/run.php`.
6. Lint/hygiene gate: `php scripts\lint.php`.

## Test database safety contract

- The test schema name is hard-coded as `vts_test` in `tests/bootstrap.php`.
- Every test run **drops and recreates only `vts_test`** from the canonical
  manifest `database/load-order.php`.
- The bootstrap aborts (exit ≥1) if anything else would be the schema target.
- The application connection used by tests is minted AFTER `DB_DATABASE=vts_test`
  is forced via `putenv`, so production `.env` values cannot leak into test runs.

## Database baseline & migrations (Module 03)

- Canonical baseline order is `database/load-order.php` — the single source of
  truth consumed by `install.php` and `tests/bootstrap.php`. Excluded legacy
  scripts and their reasons are recorded in `docs/modernization/database-reconciliation.md`.
- The test rebuild is now REPRESENTATIVE: states 37, lgas 777,
  constituencies 1459 (incl. the seed defects a fresh `install.php` would have
  produced — so migrations run for real on it), parties 18, positions 9.
- Forward schema/data evolution **only** through `database/migrations/*.sql`
  applied by `php scripts\migrate.php [--database=<schema>] [--list]`. The
  runner records `name + content_hash + batch` in the `migrations` ledger.
  Applied migrations are immutable files (never edit after apply).
- Backups: `powershell -File scripts\db-backup.ps1 -Database vts_app` writes a
  `--single-transaction` dump under `database/backups/` (retention: last 10).
  Restores: `scripts\db-restore.ps1 -Backup <file> -Target <schema>`; refuses
  to write to `vts_app` without `-AllowLive`. Both were exercised in Module 03
  (restore verified into a scratch database with 47 tables).

## Test framework

- PHPUnit 10.5.62 via Composer (`composer.json` requires-dev; autoload-dev maps
  `VtsTest\` → `tests/`). Chosen version includes the fix for the 2026 coverage
  advisory (composer audit: no advisories).
- Tests are plain-DB integration tests: helpers/phone/config, Validator, PDO
  wrapper (typing, FK enforcement, transactions), Auth (pepper-bcrypt, attempt
  flows, audits), RateLimit windows, CSRF discipline, CsvService, route/view
  integrity regression probe, and the recorded-defect sentinel (D-01).

## Formatting & lint conventions

- PHP style: tabs→4 spaces preference in newer files, `declare(strict_types=1)`
  everywhere, PSR-12-ish ordering. No framework migrations in Module 01.
- `scripts/lint.php` enforces: full-tree `php -l`, no debug leftovers
  (`var_dump|print_r|dd|dump`), no raw `$_GET/$_POST/$_FILES` in **views**,
  no interpolated SQL into `Database::*` calls.

## Error-reporting & logging strategy (as established)

- Keep the debug gating that exists: full exception details only when
  `APP_DEBUG=true`; production returns a generic 500 page (verified in code).
- Production: `display_errors` is never forced by the app (observed Apache set).
- Log sink `storage/logs/app.log` (single file — rotation scheduled for Module 11).

## Version control policy (task 10)

- Git initialized this module with everything except generated/env files.
- `.gitignore` excludes: `.env`, `node_modules/`, `vendor/`, `storage/logs/*`,
  `public/uploads/*` (runtime data), `.expo/`, `composer lock` handled normally.
- Never commit `.env` (contains DB credentials and pepper/app key values).
