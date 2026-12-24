# VTS-INEC.4.4 — Test Report

**Date:** 2026-12-23

## Automated tests
- INEC-focused suite: `php tests/run.php --filter=Inec` (post-4.3 changes) — **PASS: OK (102 tests, 441 assertions)**.
- Full suite: executed after 4.4 code changes (`php tests/run.php`); capture final output from `C:\Users\mirro\AppData\Local\Temp\opencode\full_test.txt` / command result.

## Manual/DB validation (production `vts_app`, read/validated)
- 2027 national: 100,679,324; M+F=100,679,324; age sum=100,679,324.
- 2027 states: 37 current rows; sum=100,679,324; no duplicates; no state gender/age fabricated.
- Zones: 6 zones, totals/percentages reconcile to national (sum 100,679,324 / 100.00%).
- 2023 preserved: 38 rows/current, national 93,469,008 verified.

## Regression/safety
- No destructive migrations.
- No 2023 data modified.
- No 2027 verification status changed to verified/approved/published.
- No PII.
- No duplicate INEC stats tables/APIs.

## Limitations
- Mobile TypeScript compile not executed locally (no local `tsc` binary resolved in PATH/node_modules).
- Boundary GeoJSON map not bundled (no fabricated boundaries); accessible table + map-data API provided.