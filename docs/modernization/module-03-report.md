# Module 03 Report — Database Integrity and Migration System

**Date:** 2026-10-23 · Status: **complete** · Tests: 59 passing (124 assertions) · Lint: clean (356 checks)

## What was delivered (mapped to prompt tasks)

1. **Reconcile all existing SQL scripts.** Full inventory (18 scripts + `inec/`
   tooling) in `docs/modernization/database-reconciliation.md`. Findings: a dead
   script (`11_ref_geography_seed`) whose source dumps were never committed, an
   unreachable companion (`12_consolidate_dup_lgas`), a numbering gap (`14_*`,
   harmless), and **three genuine copy-paste data corruptions** inside
   `15_constituencies_inec.sql` (Adamawa→Akwa Ibom, Benue→Bayelsa, Nasarawa→Lagos;
   9 rows total — proven by a code-suffix diagnostic using the project's own
   abbreviation convention `BN=Benue, BO=Borno`). A suspected "foreign column"
   contamination (actor_id/organization_id…) was disproven — the first diagnostic
   was unscoped and picked up columns from *other databases on this MySQL
   instance*; a re-scoped query showed `vts_app` clean.

2. **Single documented schema version history.** `database/load-order.php` is
   now the canonical baseline manifest (consumed by both install paths), and
   forward changes are versioned in `database/migrations/` with a ledger.
   Dispositions of every legacy script are documented in the reconciliation doc.

3. **Migration runner with applied-migration tracking.** `scripts/migrate.php`:
   - `migrations` ledger table (`name` UNIQUE, `content_hash`, `batch`, `applied_at`);
   - lexical order, apply-once semantics, SQLite-proof multi-statement execution
     via stdin-piped mysql CLI (DELIMITER-safe);
   - **no `--force`** — a failing statement (including a migration's own
     post-condition `SIGNAL`s) aborts the file and leaves the ledger unwritten so
     it can be corrected and re-run;
   - `--list` reports ledger state and flags `DRIFTED` when an applied file's
     hash changes; `--database=<schema>` targets any disposable copy;
   - mapping of recovery history made the runner non-interactive and silent on
     success (`applied` per file).

4. **Safe FK/index additions (migration `0002`).** Verified data-audit first:
   the only FK-able gap was `communications.template_id` (column verified all
   NULL) → added `fk_com_template … ON DELETE SET NULL`; the only hot-path index
   gap was `supporters(email)` (campaign dedupe matches `phone OR email`) → added
   `idx_sup_email`. Polymorphic columns (`audit_logs.entity_id`,
   `sync_entries.entity_id`, `sync_batches.device_id`) documented as FK-free by
   design. Both additions carry post-condition SIGNAL verification.

5. **Relationship review.** 106 FKs verified live across 46 tables;
   cascade discipline coherent (SET NULL for audit survivors, CASCADE for owned
   children); geography chain FK-ed end to end; `user_geographies` rows cascade
   but **enforcement remains app-side** (pre-existing finding F-01, scheduled
   Module 07 — unchanged this module).

6. **Timestamp/status/nullable standardization.** Audited: `created_at` /
   `updated_at` and status-comment conventions are consistent; no destructive
   rewrites attempted (app-layer enum revisit deferred to Module 07).

7. **Transaction / concurrency safety.** Query wrapper already offers
   `transaction(callable)` (Module 02); backup path now uses
   `--single-transaction`; no other concurrency-sensitive writes were introduced.

8. **Seed data for reference/test environments.** New `seed_05_lgas.sql`
   (reproducible `lgas` dump from live data), and the **representative test rebuild** now
   produces states 37 / lgas 777 / constituencies 1459 / parties 18 / positions 9
   (previously constituencies was **0 rows** — the load-order defect meant seeds
   ran before the tables they read from, in BOTH `install.php` and the test
   bootstrap).

9. **Backup & restore procedures.** `scripts/db-backup.ps1` (single-transaction
   dump, size sanity check, retention) and `scripts/db-restore.ps1`
   (scratch-first, refuses live targets without `-AllowLive`). **Restore was
   executed**: backup `vts_app_20261023_203513.sql` → `vts_restore_check` →
   47 tables verified → scratch dropped.

10. **Validation against a disposable copy.** Migrations were applied to
    `vts_test` (representative build) *before* the live DB, then to a
    restore-verified scratch, then to `vts_app`. Live deltas verified exactly:
    Adamawa 33→36, Benue 40→43, Nasarawa 29→32, Akwa Ibom 42→39, Bayelsa 35→32,
    Lagos 70→67; constituencies total unchanged at 1459 — **existing data intact**.

## Deliverable artifacts

| Artifact | Purpose |
|---|---|
| `database/load-order.php` | canonical baseline manifest (single source of truth) |
| `database/seed_05_lgas.sql` | reproducible lgas reference data |
| `database/migrations/0001_repair_constituencies_state_mapping.sql` | reversible repair of the 9 corrupted rows (SIGNAL-verified) |
| `database/migrations/0002_fk_and_index_completion.sql` | `fk_com_template` + `idx_sup_email` (SIGNAL-verified) |
| `scripts/migrate.php` | ledger-tracked migration runner (`--list`, `--database=`) |
| `scripts/db-backup.ps1` / `scripts/db-restore.ps1` | backup/restore procedure (tested) |
| `tests/MigrationTest.php` | runner regression tests (repair effect, ledger, idempotence) |
| `docs/modernization/database-reconciliation.md` | full reconciliation findings & decisions |
| `database/backups/vts_app_*.sql` | pre-change (203513) and post-change (204923) backups |

## Acceptance criteria

- **Migrations can be applied consistently** — runner applied identically on
  vts_test, scratch copy, and live vts_app; idempotence test proves no re-runs.
- **Existing data remains intact** — constituency total 1459 unchanged; only the
  9 mis-parented rows moved (verified ±3 per state); no rows added/removed.
- **Duplicate/orphaned records handled through documented, reversible
  procedures** — reconciliation doc records every defect + its reversible fix
  (mirror-UPDATE inverse documented in the migration comment).
- **Restore procedures are tested** — full backup restored into scratch
  `vts_restore_check` (47 tables) then dropped.

## Known notes / follow-ups

- Geographies import via ref_* tables never existed live; Data Import
  maturation stays scheduled (later module, w/ Workflow API).
- Legacy `--force`-swallowed errors remain only in `install.php` (kept for
  idempotent re-install; load-order manifest makes every file load cleanly now).
- vts_test no longer auto-runs migrations (bootstrap gives pre-migration
  baseline; MigrationTest exercises the runner explicitly).
- Backups folder currently holds both Module-03 backups plus retention rules.
