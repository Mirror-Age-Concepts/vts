# Geography & INEC Registered Voters Statistics

This module adds official, traceable registered-voter aggregates to the existing VTS
geography hierarchy (`state → LGA → ward → polling unit`) without storing any
individual voter-register personal data.

## Data integrity rules

- Only official INEC-published registered-voter statistics may be registered and imported.
- The UI never invents a figure. A blank/missing value remains `NULL` and is displayed as
  **Pending verification** or **No data**; `0` is preserved only when the source says zero.
- A source and its records start as `pending`. Aggregates include records only after an
  authorized admin verifies the source/record.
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
| `inec_voter_statistics` | One aggregate row per geography/election year/source, with provenance, `verification_status`, `is_current`, supersede chain, `geo_key`/`current_key`, and nullable `registered_voters`. |
| `inec_geo_mappings` | Official-code aliases and rename/merge/split mappings to current VTS geography IDs (`mapped_ids_json` carries multiple targets). |

Foreign keys link statistics to states, LGAs, wards, polling units, sources, imports and
audit users. Indexes support filtering by election year, geography level, verification
status and current-record lookups.

The legacy `polling_units.registered_voters` column is only a compatibility mirror. It is
updated solely for verified, current polling-unit statistics; unverified or superseded
figures never leak through it.

## Admin workflow

1. Open **INEC Voter Stats** from the Geography navigation.
2. Register an official source with its URL/reference, election year, publication date and
   version. It is saved as `pending`.
3. Upload CSV, XLSX or JSON, or paste a JSON payload. Choose the election year and level.
   Polling-unit imports are preferred because they are the authoritative rollup source.
4. Review the preview (matched / missing / duplicate / invalid / unmatched) before commit.
   Nothing is written before **Commit reviewed import**.
5. Verify the source and its rows. Only verified current PU rows contribute to aggregates.
6. Use the import report link to inspect per-row outcomes and reasons.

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

`aggregateForScope()` sums verified, current polling-unit records joined through the
existing hierarchy:

- `registered_voters` is `NULL` until at least one verified current PU record exists.
- Verified zero is preserved (`0`), not converted to missing.
- Pending records are counted in `pending_records` but excluded from the total.
- Blank values are counted in `missing_records`.
- Polling units with no current record are counted in `unreported_polling_units`.
- Status is `verified`, `pending_verification` or `no_data`.

Election-year selection is shared across the Geography web UI and APIs. `electionYears()`
returns distinct years that have statistics rows; with no selection the UI uses the newest
year (or the current year when none exist).

## Web UI

- `geography` shows an election-year selector and INEC columns on state cards and on
  LGA/ward/PU drill-down tables.
- Each cell shows the official figure, verification badge, and record-coverage percentage
  with the explicit coverage label.
- `geography/inec-stats` provides source registration/verification, preview/commit import,
  and import history with per-row report links.

## APIs

All endpoints require an authenticated session or bearer token. Read-only geography/INEC
endpoints allow `super_admin`, `campaign_director`, `data_manager`, `lga_coordinator`,
`ward_coordinator`, `election_officer`, `field_agent` and `auditor` where appropriate.
Import/source mutating endpoints remain limited to data managers and above.

| Endpoint | Purpose |
| --- | --- |
| `GET /api/geography/inec/years` | Available election years. |
| `GET /api/geography/inec/sources` | Registered sources and verification state. |
| `GET /api/geography/inec/summary` | Source/import summary for reports/admins. |
| `GET /api/geography/inec/imports/{id}` | Paged per-row import report. |
| `GET /api/geography/stats/{state\|lga\|ward\|polling-unit}/{id}?election_year=YYYY` | Official aggregate + coverage payload. |
| `GET /api/geography/coverage/{scope}/{id}?election_year=YYYY` | Coverage-only payload. |
| `GET /api/geography/polling-units/{id}?election_year=YYYY` | PU detail with provenance/history. |
| `GET /api/mobile/geography/bootstrap` | Years + states + coverage label for mobile. |

Responses use the standard `{success, message, data}` envelope. Read-only endpoints use
`Cache-Control: private, max-age=<ttl>` and ETag/304 revalidation so authenticated data is
never stored in a shared proxy cache.

## Mobile (Expo) integration

Files:

- `src/api/vts.ts` — read-only API client with bearer token, in-memory TTL cache and
  `If-None-Match` ETag revalidation.
- `app/geography.tsx` — read-only navigator: year chips → states → LGAs → wards →
  polling units, with official figure and coverage display.
- `app/_layout.tsx`, `tsconfig.json` — Expo Router shell and TypeScript config.

Set `EXPO_PUBLIC_VTS_API_URL` to the deployed public base URL (default
`http://10.0.2.2/vts/public` for the Android emulator). Call `setVtsToken(token)` after the
app obtains a VTS API token. The mobile client never exposes individual supporter records.

## Deployment

- Fresh installs: `database/load-order.php` includes `17_inec_voter_statistics.sql`.
- Existing installs: back up the database, then run `php scripts/migrate.php`. Migration
  `0004_inec_voter_statistics` is idempotent and recorded in the `migrations` ledger.
- Applied to the local live schema `vts_app` on 2026-12-20 after a full `mysqldump` backup.
  The migration was recorded as batch 3; a second run reports nothing to migrate.

## Tests

`tests/InecVoterStatsTest.php` covers schema/constraints, blank-vs-zero parsing, official
PU-code matching, hierarchy mismatch rejection, official-code mapping fallback, history
supersede, verified-only aggregation, coverage labelling, import preview classification,
and read-only route/role contracts. `tests/MigrationTest.php` asserts migration `0004` is
applied by the real migration runner and that a second run is idempotent.
