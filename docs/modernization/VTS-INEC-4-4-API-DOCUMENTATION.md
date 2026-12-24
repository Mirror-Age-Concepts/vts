# VTS-INEC.4.4 — INEC Analytics API Documentation

All endpoints are DB-backed and reuse existing auth/routing conventions. Pending/unverified records are labeled; no PII.

## Endpoints

### National/summary
- `GET /api/geography/stats/national?election_year=YYYY` — national aggregate (status, source, basis, totals, demographics, published PUs).
- `GET /api/geography/inec/summary?election_year=YYYY` — dashboard summary + sources + years + zones.
- `GET /api/geography/inec/demographics?election_year=YYYY` — national gender/age counts + percentages.

### State analytics
- `GET /api/geography/inec/state-ranking?election_year=YYYY` — ranked states (current rows).
- `GET /api/geography/inec/state-analytics?election_year=YYYY&zone=&q=&sort=registered_voters&dir=desc&compare_year=YYYY` — state analytics with % national, highest/lowest, optional compare-year absolute/% change.
- `GET /api/geography/stats/state/{id}?election_year=YYYY` — state detail aggregate.

### Zone analytics
- `GET /api/geography/inec/zones?election_year=YYYY&verification=any_current|verified|pending` — 6 zones derived from state records; includes constituent states, totals, status, coverage.

### Comparison/historical
- `GET /api/geography/inec/comparison?years=2023,2027` — national/state/zone comparison; null diffs where baseline missing.

### Map data
- `GET /api/geography/inec/map-data?election_year=YYYY` — state map-ready rows (id/code/name/zone/total/%/status/rank) + zones. No fabricated boundaries.

### Exports/reports
- `GET /api/geography/inec/export?election_year=YYYY&format=csv|xlsx` — DB-backed export of current INEC stat rows.

### Existing preserved endpoints
- `/api/geography/inec/years`, `/api/geography/inec/sources`, `/api/geography/inec/reconciliation`, `/api/geography/inec/source-status`, state/lga/ward/pu stats and coverage endpoints.

## Notes
- `verification_status` values may include `pending`/`verified`/`rejected`; 2027 working figures are pending external primary-source confirmation.
- Percentage change is null when baseline missing/zero. Missing values are not returned as zero.