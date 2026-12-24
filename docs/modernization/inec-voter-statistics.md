# Geography & INEC Registered Voters Statistics

This module adds official, traceable registered-voter aggregates to the existing VTS
geography hierarchy (`state → LGA → ward → polling unit`) without storing any
individual voter-register personal data.

## Data integrity rules

- Only official INEC-published registered-voter statistics may be registered and imported.
- The UI never invents a figure. A blank/missing value remains `NULL` and is displayed as
  **Pending verification** or **No data**; `0` is preserved only when the source says zero.
- A source and its records start as `pending`. Imports never verify rows automatically;
  aggregates include records only after an authorized admin verifies the source/record.
  Verification requires a source URL or reference number.
- Original uploaded bytes are archived privately under `storage/inec-archive/`, keyed by
  SHA-256, before parsing. Existing archive files are verified, never overwritten. The
  directory is private runtime storage and is Git-ignored.
- VTS supporter records are stored separately from INEC figures. `coverage_percent` is
  explicitly **VTS record coverage vs official INEC registered voters** — record coverage
  only, never turnout, support, votes or participation.
- Re-imports preserve history: the previous current row is superseded
  (`is_current=0`, `current_key=NULL`, `superseded_by_id=<new id>`). The unique
  `uq_ivs_current_geo(current_key)` constraint prevents duplicate current records.

## Schema

Added by `database/17_inec_voter_statistics.sql` (fresh installs) and
`database/migrations/0004_inec_voter_statistics.sql` (existing installs):

| Table | Purpose |
| --- | --- |
| `inec_data_sources` | Source name, URL/reference, publisher, election year/type, publication date, version/checksum, verification status/actor/time, notes/metadata. |
| `inec_voter_statistics` | One aggregate row per geography/election year/source, with provenance, `verification_status`, `is_current`, supersede chain, `geo_key`/`current_key`, and nullable `registered_voters`. `national` is a supported level; optional male/female/average/published-polling-unit columns are separate official indicators, never added to the voter total. |
| `inec_geo_mappings` | Official-code aliases and rename/merge/split mappings to current VTS geography IDs (`mapped_ids_json` carries multiple targets). |

Foreign keys link statistics to states, LGAs, wards, polling units, sources, imports and
audit users. Indexes support filtering by election year, geography level, verification
status and current-record lookups.

The legacy `polling_units.registered_voters` column is only a compatibility mirror. It is
resynced from the current verified polling-unit row (or set to `NULL`) whenever a record is
superseded, a source is verified/rejected, or an import is rolled back. Unverified or
superseded figures never leak through it.

## Admin workflow

1. Open **INEC Voter Stats** from the Geography navigation.
2. Register an official source with its URL/reference, election year, publication date and
   version. It is saved as `pending`.
3. Upload CSV, XLSX or JSON, or paste a JSON payload. Choose the election year and level.
   Polling-unit imports are preferred because they are the authoritative rollup source.
4. Review the preview (matched / missing / duplicate / invalid / unmatched) plus the
   advisory reconciliation summary before commit. Nothing is written before
   **Commit reviewed import**. Committed rows remain `pending`.
5. Verify the source and its rows only after checking the official publication. Only
   verified current records contribute to aggregates.
6. Use the import report link to inspect per-row outcomes and reasons.
7. If a completed import must be undone, use **Rollback** on the import row. It removes
   that import's rows and restores the records it superseded. It refuses when a later
   import has already superseded it.

### Accepted input keys

- `polling_unit_code` (preferred official key; aliases: `pu_code`, `source_identifier`,
  `official_id`, `official_code`, `inec_code`).
- Hierarchy confirmation: `state`, `state_name`, `lga`, `lga_name`, `ward`, `ward_name`.
- Value: `registered_voters` (aliases: `registered_voter`, `voters`,
  `total_registered_voters`). Blank = missing/pending; `0` = official zero; commas and
  spaces are accepted for whole numbers.
- Mapping metadata: `mapping_status`, `mapped_ids_json`, `confidence_note`,
  `normalized_name`, `source_name`.
- For ward/LGA/state imports, use `ward_id`/`lga_id`/`state_id` or the corresponding names.

XLSX parsing reads the first worksheet via PHP `ZipArchive` + `DOMDocument` and supports
shared strings, inline strings and cached formula values. Legacy binary `.xls` is rejected
with instructions to export XLSX/CSV/JSON. Uploads are capped at 20 MB / 10,000 rows.

## Aggregation semantics

`aggregateForScope()` combines the verified current polling-unit rollup with a verified
record stored at the requested level:

- The PU rollup sums verified, current polling-unit records joined through the hierarchy.
- `registered_voters` is `NULL` until at least one verified current record with a non-NULL
  value exists. A verified row with `NULL` is missing data, not zero; verified zero is
  preserved.
- Pending records are counted in `pending_records` but excluded from the total. Blank
  values are counted in `missing_records`; polling units with no current record are
  counted in `unreported_polling_units`.
- If no verified PU figure exists, a verified current state/LGA/ward record is used as
  the official aggregate (`basis = <level>_level_record`). Lower levels remain
  unavailable; no figure is divided or redistributed.
- National uses a verified national-level record first; otherwise the PU rollup; otherwise
  the sum of verified state-level records. It stays `pending_verification` until all 37
  states (36 + FCT) have records. A national figure is never distributed to lower levels.
- `published_polling_units` is a geographical coverage indicator and is never summed into
  `registered_voters`. Male/female figures are validated against the total when supplied.
- `basis` identifies `polling_unit_rollup`, `<level>_level_record` or
  `state_level_records`.
- Reconciliation compares state-level totals with PU rollups and reports differences,
  missing states, conflicts and duplicate current records without changing any figure.

Election-year selection is shared across the Geography web UI and APIs. `electionYears()`
returns distinct years that have statistics rows; with no selection the UI uses the newest
year (or the current year when none exist).

## Web UI

- `geography` shows an election-year selector, a summary panel (national total, states
  covered, FCT, LGA/ward/PU coverage, verified/pending/rejected, PU data coverage,
  reconciliation status), INEC columns on state cards and LGA/ward/PU drill-down tables,
  and CSV/XLSX export links that follow the selected year and drill-down scope.
- Each cell shows the official figure, verification badge, and record-coverage percentage
  with the explicit coverage label.
- `geography/inec-stats` provides source registration/verification, preview/commit import,
  advisory preview reconciliation, a year summary/reconciliation panel, import history
  with per-row report links, and guarded import rollback.

## APIs

All endpoints require an authenticated session or bearer token. Read-only geography/INEC
endpoints allow `super_admin`, `campaign_director`, `data_manager`, `lga_coordinator`,
`ward_coordinator`, `election_officer`, `field_agent` and `auditor` where appropriate.
Import/source mutating endpoints remain limited to data managers and above.

| Endpoint | Purpose |
| --- | --- |
| `GET /api/geography/inec/years` | Available election years. |
| `GET /api/geography/inec/sources` | Registered sources and verification state. |
| `GET /api/geography/inec/summary?election_year=YYYY` | Dashboard tiles, reconciliation, sources, years and imports. |
| `GET /api/geography/inec/reconciliation?election_year=YYYY[&benchmark=N]` | National/state reconciliation; a benchmark is labelled caller-supplied until officially verified. |
| `GET /api/geography/inec/export?format=csv\|xlsx&election_year=YYYY[&state_id=][&lga_id=][&ward_id=][&polling_unit_id=]` | CSV/XLSX export of verified current records. |
| `GET /api/geography/inec/imports/{id}` | Paged per-row import report. |
| `GET /api/geography/stats/national?election_year=YYYY` | National aggregate + coverage payload. |
| `GET /api/geography/stats/{state\|lga\|ward\|polling-unit}/{id}?election_year=YYYY` | Official aggregate + coverage payload. |
| `GET /api/geography/coverage/{scope}/{id}?election_year=YYYY` | Coverage-only payload. |
| `GET /api/geography/polling-units/{id}?election_year=YYYY` | PU detail with provenance/history (field roles see verified current rows only). |
| `POST /geography/inec/import/{id}/rollback` | Roll back one completed import (data managers and above). |
| `GET /api/mobile/geography/bootstrap` | Years + states + coverage label for mobile. |

Responses use the standard `{success, message, data}` envelope. Read-only endpoints use
`Cache-Control: private, max-age=<ttl>` and ETag/304 revalidation so authenticated data is
never stored in a shared proxy cache.

## Mobile (Expo) integration

Files:

- `src/api/vts.ts` — read-only API client with bearer token, in-memory TTL cache,
  `If-None-Match` ETag revalidation, national/reconciliation reads, and a stale-cache flag
  when the network fails.
- `app/geography.tsx` — read-only navigator: year chips → states → LGAs → wards →
  polling units, with national total, official figure, verification status, source,
  loading/empty/error states, and an explicit offline banner when cached data is shown.
- `app/_layout.tsx`, `tsconfig.json` — Expo Router shell and TypeScript config.

Set `EXPO_PUBLIC_VTS_API_URL` to the deployed public base URL (default
`http://10.0.2.2/vts/public` for the Android emulator). Call `setVtsToken(token)` after the
app obtains a VTS API token. The mobile client never exposes individual supporter records.

## Official data status

Live `vts_app` contains the verified 2023 INEC aggregates imported from the official
*Report of the 2023 General Election* (INEC, February 2024), Table 8.8 and Table 8.9, with
Table 3.2 polling-unit counts/averages stored only as coverage indicators:

- 1 verified source (`inec_data_sources.id = 1`) and 1 completed import (`imports.id = 1`).
- 38 verified current records: 1 national + 36 states + FCT.
- National 93,469,008 (male 49,054,162; female 44,414,846); state/FCT sum equals national
  with difference 0; all 37 state/FCT gender rows reconcile; reconciliation status
  `reconciled`.
- Published polling units 176,846 vs 175,673 VTS polling units (difference 1,173), tracked
  as a coverage indicator only.
- LGA, ward and polling-unit registered-voter records: **0** — no official 2023 lower-level
  dataset has been located or verified; lower levels display unavailable/pending and are
  never derived from state totals.
- Table 8.13 PVC collection figures were not imported.

The original PDF and import payload are archived under `storage/inec-archive/` with
provenance metadata (primary `wp1` URL was NXDOMAIN; the unmodified official PDF was
recovered from the Wayback archived copy of the exact INEC path). See
`inec-2023-registered-voters.md` for the full VTS-INEC.2.2 evidence log, all 37 state rows,
Phase 6 lower-level investigation and machine-readable report. Classification:
**PARTIALLY COMPLETE — OFFICIAL NATIONAL AND STATE DATA VERIFIED; LOWER GEOGRAPHICAL LEVELS
PENDING.**

## Deployment

- Fresh installs: `database/load-order.php` includes `17_inec_voter_statistics.sql`.
- Existing installs: back up the database, then run `php scripts/migrate.php`. Migration
  `0004_inec_voter_statistics` is idempotent and recorded in the `migrations` ledger.
- Applied to the local live schema `vts_app` on 2026-12-20 after a full `mysqldump` backup.
  The migration was recorded as batch 3; a second run reports nothing to migrate.
- Migration `0005_inec_national_metadata` adds the national gender/average/polling-unit
  indicator columns. It was applied to `vts_app` as batch 4 on 2026-12-21 after backup
  `C:\Users\mirro\AppData\Local\Temp\opencode\vts_app_backup_pre_0005_20261221_123743.sql`
  (17,047,703 bytes); a second run reports nothing to migrate.

## Tests

`tests/InecVoterStatsTest.php` covers schema/constraints, blank-vs-zero parsing, official
PU-code matching, hierarchy mismatch rejection, official-code mapping fallback, history
supersede, verified-only aggregation, coverage labelling, import preview classification,
XLSX export/JSON parsing round-trips, checksum-keyed archive immutability, source
verification guards, national/state-level fallback with FCT reconciliation, conflict
reporting without figure changes, import rollback restoration and polling-unit mirror
consistency, and read-only route/role contracts. `tests/MigrationTest.php` asserts
migrations `0004` and `0005` are applied by the real migration runner, that the national
metadata columns exist, and that a second run is idempotent.

## VTS-INEC.3 update (2023 historical geography)

**Classification (geography): C - PARTIALLY COMPLETE (geographical structure verified; lower-level voter statistics unavailable).**

- Official 2023 geography register reconstructed from `database/inec/inec_polling_units.csv` (SHA-256 `02dc816349ad3d0f8aa8d66e6db3b444640f7fab9494aa65544e194056a72ef6`, 30,922,210 bytes): 176,846 PUs / 8,809 wards / 774 LGAs / 37 states+FCT. Per-state PU counts match INEC 2023 report Table 3.2 exactly (coverage indicator only).
- Historical geography is stored separately (`inec_geo_versions/inec_geo_units/inec_geo_unit_mappings`, migration `0006_inec_historical_geography.sql`). Live VTS geography was not changed (175,673 PUs remain).
- Mapping outcome: 175,673 official PU codes match live VTS exactly; 1,173 official codes missing from live VTS (Plateau 1,032; Zamfara 126; Yobe 5; Bauchi 4; Kebbi 4; Sokoto 2); 0 VTS-only PU codes. 3 VTS-only empty LGAs identified (Oyo/Iwo id 16, Kano/Nassarawa id 18, Rivers/Obio-Akpor id 22). Ambiguous mappings require manual approval.
- No official 2023 LGA/ward/polling-unit registered-voter totals were located. No lower-level voter figures were fabricated or derived. See `docs/modernization/inec-2023-historical-geography.md` and `docs/modernization/inec-2023-historical-geography-report.json`.
