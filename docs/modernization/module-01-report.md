# Module 01 Report — Baseline Tests & Stable Development Environment

**Status:** ✅ complete · **Date:** 2026-10-23 · **Committed:** `a9786ac` (git initialized)

## Delivered

| Task (prompt spec) | Implementation | Verification |
|---|---|---|
| 1. Record runtime requirements | `docs/modernization/dev-setup.md` requirements table | versions probed live (PHP 8.2.12, MariaDB 10.4.32, Apache 2.4.58) |
| 2. Verify .env.example + loader | Loader audit: real-env precedence → parse/quote/bool-literal handling; all 11 keys consumed by config.php | HelpersTest::testEnvLoaderGivesRealEnvironmentPrecedence |
| 3. Safe local dev configuration | Documented (dev-setup.md); evaluator enforced via tests; git policy: no `.env` in VCS | git ls-files proves .env absent |
| 4. Automated tests | **PHPUnit 10.5.62** via Composer (audit-clean; advisory-free upgrade from 10.5.0), 47 tests / 85 assertions; dual-mode fallback `php tests/run.php` runs structural smoke checks if vendor missing | `vendor\bin\phpunit.bat` → **OK** (3:05 runtime) |
| 5. Repeatable test DB setup/teardown | `tests/bootstrap.php`: rebuilds `vts_test` from the 20 ordered `database/*.sql` files on every run | "[bootstrap] vts_test rebuilt: 46 tables" |
| 6. Syntax checks + static analysis | Full-tree `php -l` (345 ops, clean) + hygiene analyzer: debug leftovers, raw request access in views, interpolated SQL — `scripts/lint.php` | exit 0, no findings |
| 7. Formatting/lint conventions | Documented in dev-setup.md; enforced by `scripts/lint.php` rules | same run |
| 8. Safe error-reporting/logging strategy | Verified the existing debug-gated handler (behavioral contract pinned by tests); single-file log noted for Module 11 | code review in audit + tests |
| 9. Regression checklist | `tests/RegressionChecklist.md`: automated mapping + 12-item manual checklist + known-defect ledger | written |
| 10. Version control policy | **git initialized**, `.gitignore` (env/secrets, node_modules, /vendor/ anchored so vendored app assets stay tracked, logs, uploads data, cache) | 167 files tracked in baseline commit |

## Safeguards ("test execution cannot accidentally erase production data")

1. Test schema name hard-coded as `vts_test`; drop/recreate touches **only** that name.
2. Bootstrap aborts if the effective DB target is anything else.
3. The app connection is minted **after** `DB_DATABASE=vts_test` is forced via `putenv`
   (real-env precedence makes .production `.env` impossible to leak into tests).
4. Tests are plain-PDO against the rebuilt schema; no HTTP-layer destructive calls.

## Existing defects recorded (accurately, per acceptance criteria)

| ID | Description | Evidence |
|---|---|---|
| **D-01** | `Database::insert()/update()/delete` build SQL with **unquoted identifiers** — reserved-word columns (e.g. `settings`.`key`) produce errors. Runtime code currently avoids such writes, so this is latent, not production-breaking. | permanent skipped sentinel in `DatabaseTest` with repro rationale; fix scheduled Module 02 |
| D-02 (info) | `Value`/`key`-crash aside, all 47 tests otherwise pass — no other core defect surfaced at this layer. | test run |
| F-01/F-04/F-06 | Unchanged from audit report (geography enforcement, scoping, CSP) | `docs/modernization/*` (Module 00) |

## Notes

- The 3-minute suite time is dominated by the per-run `vts_test` rebuild (46 tables + 175k PUs
  seed) — acceptable for this machine; can move to schema-copy restore (instant) in a later
  module if needed.
- `.phpunit.result.cache` untracked from now on; `prompt.txt` intentionally left under
  version control as project documentation of record.

**STOP: requesting approval for Module 02 — Application Architecture and Core Refactoring.**
