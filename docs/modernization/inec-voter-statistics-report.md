# Implementation Report — Geography & INEC Registered Voters Statistics

**Date:** 2026-12-21<br>
**Stack:** Existing PHP 8 / MySQL MVC (no Node/Express rewrite)  
**Status:** Implemented, validated in the guarded test database, and migrated to the live `vts_app` schema after backup. VTS-INEC.2.2 imported and verified the official 2023 national and state/FCT aggregates from INEC's *Report of the 2023 General Election*; lower geographical levels remain pending. Classification: **PARTIALLY COMPLETE — OFFICIAL NATIONAL AND STATE DATA VERIFIED; LOWER GEOGRAPHICAL LEVELS PENDING.**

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

Live `vts_app` now contains the verified official 2023 INEC national and state/FCT
registered-voter aggregates from the *Report of the 2023 General Election* (INEC, February
2024), Tables 8.8 and 8.9, with Table 3.2 polling-unit indicators stored separately.

| Item | Status |
| --- | --- |
| Official sources registered in live DB (`vts_app`) | **1 verified** — `inec_data_sources.id = 1`, *Report of the 2023 General Election*, 2023; PDF archived under `storage/inec-archive/` (SHA-256 `a1cd4a5538861faa73427836bf82df4a6cd9c5ea326c88d4136a4e6c3d10cdb1`, 17,422,886 bytes). |
| Official statistic records imported into live DB | **38 verified current records** — 1 national (93,469,008) + 36 states + FCT (FCT 1,570,307); import ID 1 completed with 38 successful, 0 failed, 0 duplicates. |
| Official-code mappings in live DB | **2** explicit rename mappings: `Akwa-Ibom → Akwa Ibom` (state 3) and `FCT → FCT Abuja` (state 37). |
| Pending verification (live) | **0** — after preview/commit the source and 38 rows remained pending until explicit reviewer verification promoted them to `verified`. Reconciliation status is `reconciled` (state/FCT sum = national, gender totals reconcile, difference 0). |
| Lower geographical levels (live) | **0 LGA / 0 ward / 0 polling-unit** registered-voter records; no official 2023 lower-level dataset located. Published polling units 176,846 vs VTS 175,673 (difference 1,173) remains a coverage indicator only. |
| Test fixtures | Synthetic records only, created and removed inside `vts_test`; they are not official INEC data. |

The primary `wp1.inecnigeria.org` source URL was NXDOMAIN on 2026-12-21; the unmodified
official PDF was recovered from the Wayback Machine archived copy of the exact official INEC
path (`20240327052019`) and its provenance documented. Table 8.13 PVC collection figures
were excluded and no lower-level figures were inferred. Full evidence, all 37 state rows,
Phase 6 investigation and machine-readable report are in
`docs/modernization/inec-2023-registered-voters.md`.

A full backup was created before migration:
`C:\Users\mirro\AppData\Local\Temp\opencode\vts_app_backup_20261220_163304.sql` (17,036,654 bytes).
Migration `0004_inec_voter_statistics` was then applied to `vts_app` as batch 3 at
2026-12-20 16:33:33. A second run reported **Nothing to migrate**.

## 4. Validation performed

- PHP syntax: all changed PHP files passed `php -l`.
- Full suite: `php tests/run.php` → **OK (90 tests, 356 assertions)**.
- Guarded test schema rebuilt with **49 tables**.
- Migration runner executed by `MigrationTest` against `vts_test`; ledger includes
  `0001`–`0005`, including `0004_inec_voter_statistics` and
  `0005_inec_national_metadata`. A second run reports **Nothing to migrate.** A direct
  `php scripts/migrate.php --database=vts_test --dry-run` also reported **Nothing to
  migrate.**
- Live `vts_app` migration: `0004_inec_voter_statistics` applied in batch 3; table count
  increased from 47 to 50; unique constraint `uq_ivs_current_geo` verified; source/stat/mapping
  tables initially contained 0 rows; second run reported **Nothing to migrate.**
- Live `vts_app` migration: `0005_inec_national_metadata` applied in batch 4 on 2026-12-21
  12:37:54 after backup `vts_app_backup_pre_0005_20261221_123743.sql` (17,047,703 bytes); the
  four national indicator columns verified; `php scripts/migrate.php --dry-run` reported
  **Nothing to migrate.**
- Live and canonical test schemas now contain the same table set (no missing/extra tables).
- New coverage: schema/constraints, blank-vs-zero parsing, official PU-code matching,
  hierarchy mismatch rejection, official-code mapping fallback, history supersede,
  verified-only aggregation, coverage labelling, import preview classification, XLSX
  export/JSON parsing round-trips, checksum-keyed archive immutability, source verification
  guards, national/state fallback with FCT reconciliation, conflict reporting without
  altering figures, import rollback restoration, polling-unit mirror consistency,
  national-level aggregate precedence, gender-breakdown reconciliation, polling-unit
  coverage indicators, preview notes/discrepancy checks, all-state reconciled behavior,
  migration ledger, and read-only route/role contracts.
- Mobile TypeScript: `npx --yes -p typescript@5.9.3 tsc --noEmit -p tsconfig.json` → exit 0.
- Live validation against `vts_app` (`validate_live_inec.py`): login OK; source 1 PDF archive
  OK; DB counts national 1 verified + state 37 verified; 2 rename mappings; source
  totals 93,469,008 / male 49,054,162 / female 44,414,846 / published PUs 176,846;
  reconciliation status `reconciled` with zero total and gender difference; LGA API returns
  no data; mobile bootstrap has 37 states; import report 38 rows; CSV export 39 lines; web
  pages render verified data — **LIVE VALIDATION OK**.
- Pre-import backup:
  `C:\Users\mirro\AppData\Local\Temp\opencode\vts_app_backup_pre_2023_import_20261221.sql`
  (34,100,036 bytes).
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

1. Acquire and verify official INEC 2023 LGA, ward and polling-unit registered-voter
   datasets through the same archive → source registration → preview → commit → explicit
   reviewer verification workflow. No lower-level figures may be derived from the verified
   national/state totals.
2. Investigate the 1,173 polling-unit coverage difference between the 176,846 published in
   Table 3.2 and the 175,673 polling units in VTS as a separate geography maintenance task.
3. Re-check the archived PDF checksum if the primary `wp1.inecnigeria.org` host is restored.

## 7. VTS-INEC.2.2 official 2023 national and state data

**Classification: PARTIALLY COMPLETE — OFFICIAL NATIONAL AND STATE DATA VERIFIED; LOWER
GEOGRAPHICAL LEVELS PENDING.**

The earlier VTS-INEC.2.1 block was resolved by recovering the official *Report of the 2023
General Election* (INEC, February 2024), not the previously attempted Activity Report. The
primary `wp1` URL was NXDOMAIN on 2026-12-21; the unmodified PDF (17,422,886 bytes, 526
pages, SHA-256 `a1cd4a5538861faa73427836bf82df4a6cd9c5ea326c88d4136a4e6c3d10cdb1`) was
recovered from the Wayback archived copy of the exact official INEC path and archived with
provenance under `storage/inec-archive/`.

- Tables 8.8 (printed pp. 112–113) and 8.9 (printed pp. 114–115) were extracted and
  reconciled: national 93,469,008; male 49,054,162; female 44,414,846; all 37 state/FCT
  gender rows match their totals; state/FCT sum equals national with difference 0.
- Table 3.2 (printed pp. 29–30) state/FCT polling-unit counts and averages sum to 176,846
  and 529 and are stored only as coverage indicators.
- Import ID 1 contains 38 verified rows (1 national + 37 state/FCT) and 2 explicit rename
  mappings (`Akwa-Ibom → Akwa Ibom`, `FCT → FCT Abuja`). Live reconciliation status is
  `reconciled`.
- Web dashboard, APIs, CSV export and mobile read-only navigation display the verified
  2023 data; LGA/ward/PU APIs return unavailable/no data.
- Phase 6 examination of the full 526-page report, RAC directories, the live 293-resource
  INEC catalogue, the national PU distribution document, the 2021 voter-access discussion
  paper and the CVR polling-unit locator found no official 2023 LGA/ward/PU registered-voter
  totals. Lower-level coverage remains **0 of 777 LGAs, 0 of 8,764 wards and 0 of 175,673
  polling units**.

Full evidence, all 37 state rows, Phase 6 findings, migration/rollback instructions and the
machine-readable report are in `docs/modernization/inec-2023-registered-voters.md`.

## VTS-INEC.3 update (2023 historical geography)

**Classification (geography): C - PARTIALLY COMPLETE (geographical structure verified; lower-level voter statistics unavailable).**

- Official 2023 geography register reconstructed from `database/inec/inec_polling_units.csv` (SHA-256 `02dc816349ad3d0f8aa8d66e6db3b444640f7fab9494aa65544e194056a72ef6`, 30,922,210 bytes): 176,846 PUs / 8,809 wards / 774 LGAs / 37 states+FCT. Per-state PU counts match INEC 2023 report Table 3.2 exactly (coverage indicator only).
- Historical geography is stored separately (`inec_geo_versions/inec_geo_units/inec_geo_unit_mappings`, migration `0006_inec_historical_geography.sql`). Live VTS geography was not changed (175,673 PUs remain).
- Mapping outcome: 175,673 official PU codes match live VTS exactly; 1,173 official codes missing from live VTS (Plateau 1,032; Zamfara 126; Yobe 5; Bauchi 4; Kebbi 4; Sokoto 2); 0 VTS-only PU codes. 3 VTS-only empty LGAs identified (Oyo/Iwo id 16, Kano/Nassarawa id 18, Rivers/Obio-Akpor id 22). Ambiguous mappings require manual approval.
- No official 2023 LGA/ward/polling-unit registered-voter totals were located. No lower-level voter figures were fabricated or derived. See `docs/modernization/inec-2023-historical-geography.md` and `docs/modernization/inec-2023-historical-geography-report.json`.
