# VTS-INEC.3 �?" 2023 Historical Geographical Hierarchy (Nigeria)

## Status

**Classification: C �?" PARTIALLY COMPLETE (Geographical structure verified; lower-level voter statistics unavailable).**

- Official 2023 polling-unit register geography reconstructed and structurally verified from `database/inec/inec_polling_units.csv`.
- No official 2023 LGA/ward/polling-unit **registered-voter** dataset was located; lower-level voter statistics remain pending.
- VTS-INEC.2.2 verified national/state baseline remains unchanged (93,469,008 national; 37 states/FCT; 0 difference).
- Live VTS geography was **not** modified (states 37 / LGAs 777 / wards 8,764 / polling units 175,673 unchanged).

## Official source (geography register)

| Field | Value |
|---|---|
| File | `database/inec/inec_polling_units.csv` |
| Publisher | Independent National Electoral Commission (INEC) |
| Election | 2023 Nigerian General Election |
| Format | CSV (14 columns) |
| Size | 30,922,210 bytes |
| SHA-256 | `02dc816349ad3d0f8aa8d66e6db3b444640f7fab9494aa65544e194056a72ef6` |
| Code format | `SS/LL/WW/PPP` (official numeric codes preserved verbatim) |

Parser/validation: `fgetcsv($handle, 0, ',', '"', '')` (escape disabled) to avoid backslash/quote corruption. Full parse result: **176,846 data rows**, 0 malformed widths, 0 empty key/name fields, 0 duplicate full codes.

## Reconstructed hierarchy (official 2023 register)

| Level | Count |
|---:|---:|
| National | 1 |
| States + FCT | 37 |
| LGAs | 774 |
| Wards / Registration Areas (unique official state/LGA/ward code) | 8,809 |
| Polling Units | 176,846 |

Per-state polling-unit counts match INEC 2023 General Election Report Table 3.2 (pp. 29�?"30) exactly for all 37 states/FCT (national 176,846). Table 3.2 is a **coverage indicator** (PU counts/averages), not a registered-voter dataset.

## Mapping to current VTS geography (no live overwrite)

Historical geography is stored in separate versioned tables (`inec_geo_versions`, `inec_geo_units`, `inec_geo_unit_mappings`). Live `states/lgas/wards/polling_units` are not modified.

| Level | Exact | Renamed | Merged (review) | Unresolved | Notes |
|---|---:|---:|---:|---:|---|
| State | 36 | 1 | 0 | 0 | `fct` -> `FCT Abuja` (alias evidence). |
| LGA | 727 | 46 | 1 (review) | 0 | Aliases follow existing importer mappings; `ayedaade` -> `Aiyedaade` confirmed. Rivers `Obio/Akpor` has populated canonical VTS LGA (id 718) and empty duplicate (id 22) requiring review. |
| Ward | 8,780 | 0 | 29 (review) | 29 | 12 official duplicate-name ward-code groups across LGAs; preserved as separate official wards and mapped as `merged` requiring approval. 29 official ward-name groups absent from VTS remain unresolved. |
| Polling Unit | 175,673 | 0 | 0 | 1,173 | All 1,173 official codes missing from live VTS; 0 VTS codes outside official register. |

**Missing official PU codes from live VTS (1,173):** Plateau 1,032; Zamfara 126; Yobe 5; Bauchi 4; Kebbi 4; Sokoto 2. No live PU rows changed.

**VTS-only LGAs (not in official register mapping):** Oyo/Iwo (id 16, 0 wards), Kano/Nassarawa (id 18, 0 wards; canonical populated id 422 Nasarawa), Rivers/Obio-Akpor (id 22, 0 wards; canonical populated id 718 Obio/Akpor). Investigation only; no live cleanup applied.

## Registered-voter statistics (lower levels)

| Level | Official 2023 registered-voter stats |
|---|---|
| National | Verified (VTS-INEC.2.2) |
| State/FCT | Verified (VTS-INEC.2.2, 37 rows) |
| LGA | Not found |
| Ward / Registration Area | Not found |
| Polling Unit | Not found |

Sources reviewed: INEC 2023 General Election Report (no LGA/ward/PU registered-voter totals), INEC resources catalogue, CVR PU locator (interactive lookup only), archived/public mirrors where reachable. Web search was unavailable/blocked in session (HTTP 402 / bot challenge). No lower-level voter figures were fabricated, inferred, or derived.

## Implementation delivered

- Schema: `database/18_inec_historical_geography.sql`, `database/migrations/0006_inec_historical_geography.sql`, `database/load-order.php` registration.
- Service: `app/services/InecHistoricalGeographyService.php` (streaming parse, validation, preview/commit, checksum idempotency, mapping evidence, manual approval, verify/rollback, reconciliation, read models).
- Web: `app/controllers/InecHistoricalGeographyController.php`, routes in `app/routes.php`, `app/views/geography/inec_geography.php`.
- Mobile/API read-only: `/api/mobile/geography/historical` plus geography summary card (`src/api/vts.ts`, `app/geography.tsx`).
- Tests: `tests/InecHistoricalGeographyTest.php`; `tests/MigrationTest.php` updated for `0006`.

## Validation

- PHP syntax: pass for changed PHP files.
- PHPUnit: focused historical-geography test was iterated; final execution blocked by local MySQL unavailability (`127.0.0.1:3306` connection refused) after server restart. Full suite/migration tests not rerun in this session.
- Live import: **not executed** (requires fresh backup + explicit authorization; MySQL unavailable in session).

## Controls / safety

- Geography rows are never treated as voter counts.
- No PVC/accreditation/turnout/results used as registered voters.
- Official codes preserved; no internal ID substitution.
- Ambiguous mappings require manual approval; unresolved rows retained.
- No live VTS geography overwrite; 1,173 PU difference remains a separate investigation.
- Source archive/private data remains excluded by `.gitignore` (`/storage/inec-archive/`, `/database/inec-data/`).
