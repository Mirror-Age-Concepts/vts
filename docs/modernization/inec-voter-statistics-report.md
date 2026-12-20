# Implementation Report — Geography & INEC Registered Voters Statistics

**Date:** 2026-12-20  
**Stack:** Existing PHP 8 / MySQL MVC (no Node/Express rewrite)  
**Status:** Implemented, validated in the guarded test database, and migrated to the live `vts_app` schema after backup. VTS-INEC.2 adds national reconciliation, exports, source archiving and import rollback; official 2023 data remains **blocked**.

## 1. Objective

Add official, traceable INEC registered-voter aggregates to VTS Geography, with State →
LGA → Ward → Polling Unit navigation, admin import/verification, supporter-coverage
integration, mobile read-only access, tests and documentation. No individual voter-register
personal data is stored.

## 2. Delivered

### Schema

- `database/17_inec_voter_statistics.sql` added to the canonical fresh-install manifest
  (`database/load-order.php`).
- `database/migrations/0004_inec_voter_statistics.sql` added for existing databases.
- Tables: `inec_data_sources`, `inec_voter_statistics`, `inec_geo_mappings`.
- Provenance fields: source name/URL/reference, publisher, election year/type,
  publication/retrieval dates, version/checksum, verification status/actor/time.
- History fields: `geo_key`, `current_key`, `is_current`, `superseded_by_id`,
  `superseded_at`; unique current constraint `uq_ivs_current_geo(current_key)`.
- Indexes on year, level, each geography FK, source, verification/current state.

### Service/controller

- `app/services/InecVoterStatsService.php`: parsing, official-code/hierarchy resolution,
  mapping fallback for rename/split/merge, rollback-safe history, verified-only aggregation,
  level-aware fallback (state/LGA/ward records when PU data is unavailable), national
  totals, reconciliation, dashboard summary, coverage, source summaries, mirror
  synchronization, import rollback and election-year helpers.
- `app/services/CsvService.php`: XLSX read/write (first sheet, shared/inline strings,
  cached formula values; 20 MB / 10,000 row read caps; 100,000 row export cap) plus
  CSV/JSON; legacy binary `.xls` rejected clearly.
- `app/services/InecSourceArchive.php`: immutable SHA-256-keyed archive for original
  source bytes under `storage/inec-archive/` (non-public).
- `app/controllers/InecStatsController.php`: source registration/verification (including
  reject and traceability checks), preview/commit import with session-held preview,
  advisory preview reconciliation, import reports, national/state/LGA/ward/PU stats,
  coverage, reconciliation, CSV/XLSX export, mobile bootstrap, admin summary and guarded
  import rollback.
- `app/controllers/GeographyController.php`: read roles extended to `field_agent`;
  read-only geography lists use private cached JSON.

### Web UI

- `app/views/geography/index.php`: election-year selector; summary tiles (national total,
  states/FCT, LGA/ward/PU coverage, verified/pending/rejected, PU data coverage,
  reconciliation); INEC columns on state cards and LGA/ward/PU drill-down tables;
  verification badges; explicit record-coverage label; CSV/XLSX export links following the
  year and drill-down scope.
- `app/views/geography/inec_stats.php`: source registry, year summary/reconciliation panel,
  preview/commit workflow with advisory reconciliation, XLSX/JSON guidance, official-code
  aliases, mapping fields, verify/reject actions, per-row report links and guarded
  rollback.
- Navigation link added in `app/views/layouts/app.php`.

### APIs

- Routes added for years, sources, summary, reconciliation, CSV/XLSX export, import report,
  national/state/LGA/ward/PU stats, coverage, PU detail, mobile bootstrap and import
  rollback.
- `Response::jsonCached()` / `Controller::successCachedJson()` add private `Cache-Control`
  plus ETag/304 revalidation; `Response::download()` serves generated exports privately.
- Mutating import/source/rollback endpoints remain restricted to `super_admin`,
  `campaign_director`, `data_manager`; read endpoints allow field roles and auditor where
  appropriate. Field roles see only verified current PU history.

### Mobile

- `src/api/vts.ts`: read-only client with bearer token, TTL cache, `If-None-Match`,
  national/reconciliation reads and a stale-cache flag on network failure.
- `app/geography.tsx`: read-only year/state/LGA/ward/PU navigator with national total,
  verification status, source, loading/empty/error states and an offline banner.
- `app/_layout.tsx` and `tsconfig.json`: Expo Router shell and TypeScript config.

## 3. Official data status

No official INEC dataset, URL, reference or publication file was supplied during this
implementation. No voter-count figure was fabricated.

| Item | Status |
| --- | --- |
| Official sources registered in live DB (`vts_app`) | **0** — tables are present and empty. |
| Official statistic records imported into live DB | **0**. |
| Official-code mappings in live DB | **0**. |
| Pending verification (live) | No official source/record is awaiting verification because none has been registered. The module is ready to accept official files and will mark them `pending` until verified. |
| Test fixtures | Synthetic records only, created and removed inside `vts_test`; they are not official INEC data. |

A full backup was created before migration:
`C:\Users\mirro\AppData\Local\Temp\opencode\vts_app_backup_20261220_163304.sql` (17,036,654 bytes).
Migration `0004_inec_voter_statistics` was then applied to `vts_app` as batch 3 at
2026-12-20 16:33:33. A second run reported **Nothing to migrate**.

## 4. Validation performed

- PHP syntax: all changed PHP files passed `php -l`.
- Full suite: `php tests/run.php` → **OK (85 tests, 303 assertions)**.
- Guarded test schema rebuilt with **49 tables**.
- Migration runner executed by `MigrationTest` against `vts_test`; ledger includes
  `0001`–`0004`, including `0004_inec_voter_statistics`. A second run reports
  **Nothing to migrate.** A direct follow-up `php scripts/migrate.php --database=vts_test`
  also reported **Nothing to migrate.**
- Live `vts_app` migration: `0004_inec_voter_statistics` applied in batch 3; table count
  increased from 47 to 50; unique constraint `uq_ivs_current_geo` verified; source/stat/mapping
  tables all contain 0 rows; second run reported **Nothing to migrate.**
- Live and canonical test schemas now contain the same table set (no missing/extra tables).
- New coverage: schema/constraints, blank-vs-zero parsing, official PU-code matching,
  hierarchy mismatch rejection, official-code mapping fallback, history supersede,
  verified-only aggregation, coverage labelling, import preview classification, XLSX
  export/JSON parsing round-trips, checksum-keyed archive immutability, source verification
  guards, national/state fallback with FCT reconciliation, conflict reporting without
  altering figures, import rollback restoration, polling-unit mirror consistency,
  migration ledger, and read-only route/role contracts.
- Mobile TypeScript: `npx -p typescript@5.9.3 tsc --noEmit -p tsconfig.json` → exit 0.
- Live read-only smoke against `vts_app`: summary returned 0 records,
  `states_covered=0/37`, FCT not covered, reconciliation `not_available`, XLSX round-trip OK.
  No live write was performed.
- Non-blocking harness warning only: `session_regenerate_id()` after PHPUnit output in
  existing auth tests. Production header behavior is unaffected.

## 5. Operational notes

- Prefer polling-unit-level official files; ward/LGA/state figures are rollups of verified
  current PU records.
- Blank value = missing/pending; `0` = official zero. Never overwrite silently — re-imports
  supersede prior current rows.
- Coverage is **VTS record coverage vs official INEC registered voters**. It is not turnout,
  support, votes or participation.
- Read-only APIs use private caching and ETags; set `EXPO_PUBLIC_VTS_API_URL` and provide a
  bearer token via `setVtsToken()` in the mobile app.

## 6. Remaining gate

1. Register the official INEC source(s) with URL/reference and election year.
2. Import official files, review the preview, then verify the source/rows.
3. Confirm aggregate and coverage output in Geography and the mobile read-only navigator.

## 7. VTS-INEC.2 official data acquisition

**Classification: BLOCKED — OFFICIAL DATA SOURCE OR VERIFICATION REQUIREMENT NOT SATISFIED.**

No official INEC 2023 registered-voter dataset was acquired. The INEC portal, Resources
Hub, PVC statistics page, voter-education page and INEC newspaper searches were checked;
the PVC page is collection data (excluded), and the newspaper had no result for
93,469,008. Web search was unavailable (HTTP 402), and the INEC catalogue is
client-rendered. No file was downloaded, no checksum exists, and no figure was imported.
The commonly reported 93,469,008 total remains unverified and is never treated as
official.

Full evidence, limitations, migration/import/rollback instructions and the machine-readable
report are in `docs/modernization/inec-2023-registered-voters.md`.
