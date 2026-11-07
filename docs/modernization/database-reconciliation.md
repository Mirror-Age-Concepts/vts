# Database Reconciliation — Baseline & Legacy SQL Audit (Module 03)

**Date:** 2026-10-23 · Scope: `database/*.sql` (18 legacy scripts + `inec/` import tool), live `vts_app` schema.

## 1. Establishing the baseline

The legacy scripts are **not** migrations — they are the one-shot *baseline* run by
`install.php`. Their execution order matters and is now documented as fact:

| # | Script | Role | Notes |
|---|---|---|---|
| 01–10 | `01_access` … `10_campaign_team` | Ordered CREATE TABLE DDL, `IF NOT EXISTS` idempotent | the canonical schema definition |
| 11 | `11_ref_geography_seed` | ref_countries/states/lgas → `lgas` mapping | **DEAD script** — source dumps never committed, ref tables absent from live schema; excluded from load order |
| 12a | `12_consolidate_dup_lgas` | Deleting 4 duplicated LGA rows (778→774) | unreachable without 11; excluded from load order |
| 12b | `12_module_gaps` | Schema for Workflow modules 12–21 (sync, events, comms, imports, incidents, audit, privacy…) | name collision with 12a is harmless (both idempotent), renamed intentionally in migrations going forward |
| 13 | `13_constituencies` | constituencies table + first seed | superseded by 15 |
| 15 | `15_constituencies_inec` | Rebuild constituencies from INEC 2023 delimitation (1459 rows) | **contains the 3 copy-paste defects fixed by migration M0001** |
| 16 | `16_parties_positions` | parties (18) + positions (9) reference seed | |
| seed_01–04 | roles/permissions/role_permissions, states, message_templates | access + reference seeds executed last | |

**Gap found:** no `14_*` script ever existed (numbering jumps). No orphan data depends on it.

**Final decision:** the baseline scripts stay untouched and are executed only by
`install.php` (fresh deployments) in the canonical order defined by
`database/load-order.php` — the single manifest also consumed by
`tests/bootstrap.php`. Forward evolution happens only via
`database/migrations/*.sql` tracked by the `migrations` ledger through
`scripts/migrate.php` (Module 03). Editing applied migrations is forbidden; the
ledger stores a content hash and `migrate.php --list` marks drift. New seeds:
`seed_05_lgas.sql` (data dump of live `lgas`, upholds reproducibility without the
missing ref dump files).

## 2. Conflicts / defects found and their dispositions

| Finding | Evidence | Disposition |
|---|---|---|
| Constituencies state mapping corrupted in 3 clusters (9 rows) | live queries: Adamawa senatorial rows under `Akwa Ibom`; Benue senatorial under `Bayelsa`; Nasarawa senatorial under `Lagos` | **reversible migration `M0001`** (re-parent by the file's own code-suffix convention; post-condition SIGNALs on failure) |
| `notifications`/`audit_logs` "foreign" columns suspicion | first diagnostic ran unscoped and matched *different databases on this MySQL instance* (the box hosts many projects) | **false alarm** — live vts_app tables are exactly as declared; corrected diagnostic shows clean schema |
| Polymorphic `*_id` columns cannot have FKs (by design): `audit_logs.entity_id`, `sync_entries.entity_id`, `sync_batches.device_id` | review | documented; no FK (correct as-is) |
| `communications.template_id` → `message_templates` FK missing | live check: column 100% NULL | **reversible `M0002`** (FK `ON DELETE SET NULL`); `supporters.email` index added |
| `11_ref_geography_seed.sql` is a **dead script** | its documented source dumps (`ref_countries.sql`, `ref_states.sql`, `ref_lgas.sql`) were never committed and the `ref_*` tables do not exist in the live schema (verified via `information_schema.tables`) | **removed from the load order**; the reproducible `lgas` data ships as `seed_05_lgas.sql` (dumped from live, `INSERT IGNORE`, data-only). Rebuild of ref-table import flows is deferred to a later module (Data Import feature maturation) |
| `12_consolidate_dup_lgas.sql` unreachable | depends on 11's ref-table mapping having run first | excluded from load order (live `lgas` data already consolidated; 777 rows dumped as-is) |
| **Load-order defect**: seeds ran *after* dependent data scripts — both `install.php` (glob order: `0*.sql` then `seed_0*.sql`) and `tests/bootstrap.php` (hard-coded list) executed `15_constituencies_inec.sql` before `seed_03_states.sql`, so its `INSERT ... SELECT FROM states` produced **0 rows** on every fresh install / test rebuild | reproduced on vts_test rebuild: constituencies was 0 rows pre-fix | **fixed**: `database/load-order.php` is now the single canonical manifest consumed by both entry points; vts_test rebuild verified with states 37, lgas 777, constituencies 1459, parties 18, positions 9 |
| Constituencies seed numbering gap (`14_*`) | inventory | cosmetic gap only, documented |
| Timestamps/status conventions | `created_at/updated_at` are consistent across tables; status columns are declared VARCHAR with COMMENT enums | standardized already; no destructive rewrite attempted (kept intentional reality — Module 07 will revisit as app-layer enums) |

## 3. Migration ledger design (single source of truth)

```sql
CREATE TABLE IF NOT EXISTS migrations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(190) NOT NULL UNIQUE,      -- e.g. 0001_repair_constituencies_state_mapping
    content_hash CHAR(32) NOT NULL,         -- md5 of the file at apply time (drift detection)
    batch INT UNSIGNED NOT NULL,            -- grouped runs
    applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
```

Runner contract (`scripts/migrate.php`):
- Lexical order of `database/migrations/*.sql`; each file applied **exactly once**.
- Execution through the mysql CLI (multi-statement + DELIMITER safe), **without** `--force`:
  a failed statement aborts the file and the ledger row is *not* written — a correction
  of the file can be re-run.
- `--list` shows ledger state + DRIFT warnings when an applied file's hash changes.
- `--database=<schema>` targets any disposable copy for validation before live.

## 4. Relationship review (campaigns/users/teams/agents/supporters/geography)

Verified live through `information_schema`:
- 106 FKs across 46 tables; adjacency `supporters→(campaign, geography, agent, area)`,
  `agents→users/wards/assignments`, `campaign_team→campaign/users` — all enforced.
- Cascade discipline is coherent: `SET NULL` for audit/user-created survivors,
  `CASCADE` for strictly-owned children (team members, assignments, roles).
- Geographic hierarchy chains are fully FK-ed (PU→ward→LGA→state→constituency via `state_id`).
- `user_geographies` rows cascade-deleted from `users` (verified in `01_access` schema) —
  enforcement semantics still pending in application code (Module 07 scope, F-01).

## 5. Backup & restore procedures

- `scripts/db-backup.ps1`: mysqldump `--single-transaction --quick --routines --triggers --events`
  → `database/backups/vts_app_<thumb>.sql`, sanity size check, retention pruning (default keep 10).
- `scripts/db-restore.ps1`: refuses `vts_app` targets without `-AllowLive`; supports
  `--DropExisting`; verifies restored table count. **Both procedures executed and tested
  during Module 03** (restore into scratch `vts_restore_check`).

- Reference data files (`database/inec/inec_polling_units.csv`, 30 MB) stay CHECKED-OUT of
  git history per VCS policy (they are `.csv` — tracked by default? content kept because it
  is the authoritative delimitation source; exclusions apply only to runtime outputs).
