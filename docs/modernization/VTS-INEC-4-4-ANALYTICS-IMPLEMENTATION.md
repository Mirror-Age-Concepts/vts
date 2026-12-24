# VTS-INEC.4.4 — Analytics Implementation

**Date:** 2026-12-23  
**Scope:** Analytics/dashboard/API/mobile extensions on existing VTS INEC architecture (no duplicate stats tables/APIs).

## Architecture (reused)
- Service: `app/services/InecVoterStatsService.php` (extended)
- Controller: `app/controllers/InecStatsController.php` (extended)
- Routes: `app/routes.php` (extended)
- Web view: `app/views/geography/inec_stats.php` (extended)
- Mobile API: `src/api/vts.ts`; screen: `app/geography.tsx`
- Existing tables reused: `inec_voter_statistics`, `inec_data_sources`, `inec_election_datasets`, `imports`, `import_records`, geography tables.

## Features added/extended
- **National analytics:** dashboard summary includes totals, M/F counts+%, age 18-34/35-49/50-69/70+ counts+%, dataset/status/coverage, reconciliation.
- **State analytics:** `stateAnalytics()` returns all 37 states/FCT with zone, registered voters, % of national, rank, highest/lowest, search/zone filter/sort support; comparison fields when `compare_year` supplied.
- **Zone analytics:** `zoneAggregation()` derives totals from state records (no independent zone voter population), returns constituent states, covered/expected counts, status (complete/complete_pending/partial/pending) and verification label.
- **Demographics:** `demographics()` returns national gender/age counts and percentages; explicit note that no state-level demographics are fabricated.
- **Historical comparison:** `comparison()` returns 2023 vs 2027 national diff/% change, per-state diffs/% changes (null when baseline missing/unavailable), zone comparisons; labels pending/unverified rows.
- **Geographic visualization:** `mapData()` API + dashboard table alternative. No fabricated coordinates/boundaries bundled; accessible table provided. (Boundary GeoJSON not bundled; documented limitation.)
- **Exports:** existing CSV/XLSX export endpoint retained (`/api/geography/inec/export?election_year=&format=csv|xlsx`) using DB-backed rows.
- **Mobile:** Expo geography screen consumes demographics/state analytics/comparison APIs (read-only).

## Data provenance / verification labels
- 2023: verified baseline (preserved).
- 2027: `supplied_final_register_figures`, implemented, pending external primary-source confirmation; not marked externally verified.
- Missing values displayed as Pending/Unavailable; zero not substituted.

## Performance/security
- Uses existing indexed current-record queries (`is_current`, geo_key/current_key, election_year/geo_level indexes).
- Read endpoints cached (existing JSON cache pattern / response cache headers).
- Auth/role checks on endpoints; no PII; no internal paths exposed.

## Known limitations
- No bundled Nigeria state boundary GeoJSON (to avoid fabricated boundaries); map is table/data-API driven with accessible table alternative.
- 2027 demographics are national-level only; no state-level demographic values.
- 2023 state-level comparable records may be unavailable for some views (shown as no comparable data).