# VTS-INEC.4.6 — Regression Test Report

**Date:** 2026-12-23  
**DB:** `vts_app` (confirmed)  
**Branch/HEAD:** `main` @ `18eb3ef0` (uncommitted INEC changes present)

## Automated tests (executed in this phase)
| Test | Result |
|---|---|
| PHP syntax: `app/services/InecVoterStatsService.php` | PASS (no syntax errors) |
| PHP syntax: `app/controllers/InecStatsController.php` | PASS |
| PHP syntax: `app/views/geography/inec_stats.php` | PASS |
| PHP syntax: `app/services/InecSourceMonitorService.php` | PASS |
| PHP syntax: `scripts/inec-sync.php` | PASS |
| Full PHP suite: `php tests/run.php` (after 4.6 fix) | **PASS — OK (102 tests, 441 assertions)** |

Previous run before 4.6 fix in this phase also passed (102 tests, 441 assertions); the post-fix run above is the evidence for the current implementation.

## API/service data-integrity verification (DB-backed, executed)
| Check | Result |
|---|---|
| 2023 national (verified) | 93,469,008 (verified) |
| 2023 rows | 38 |
| 2027 national (pending) | 100,679,324 (pending_verification; verification_status=pending) |
| 2027 state rows (current) | 37 |
| Map data (2027) states count | 37 |
| Map data (2027) total | 100,679,324 |
| Top 3 ranking | Lagos 7,369,636 (#1), Kano 6,426,295 (#2), Kaduna 4,576,640 (#3) |
| 2027 demographics | Male 48,576,523 / Female 52,102,801 / Age total 100,679,324 (matches) |
| 2023 vs 2027 comparison | diff +7,210,316 (+7.7141%), missing values not zeroed |
| Zone totals (2027) | NC 16,557,784; NE 13,477,125; NW 24,425,861; SE 11,567,254; SS 15,275,989; SW 19,375,311 (sum 100,679,324) |
| Zone status | complete_pending (labeled) |

## Geographic dataset validation (executed)
| Check | Result |
|---|---|
| Feature count | 37 |
| Unique NG codes | 37 (includes FC) |
| Duplicates | none |
| Missing/invalid geometry | 0 bad (all Polygon, coordinates present) |
| Names | 36 states + Abuja Federal Capital Territory |
| Checksum SHA-256 | `ce63e840c76dad76699fa9e3eb6981366119daf63cad89dac8512b32381fee0a` (matches meta) |
| License/attribution | CC BY 4.0 / geoBoundaries + GRID3 (meta present) |
| FC mapping | NG-FC -> VTS FC/FCT Abuja (code mapping in map JS) |

## JS/TS checks
- No local `tsc` binary resolved in `node_modules/.bin` and `npx tsc` resolved to unrelated package; TypeScript compile not executed. (PENDING in this environment.)

## Regression impact
- No destructive DB operations performed.
- 2023/2027 records and verification classifications preserved (2027 remains pending; not verified/approved/published).
- Existing INEC endpoints preserved; added endpoints are additive.

## Failures / fixes
- Fixed: pending 2027 national record not surfaced by dashboard/comparison/demographics (see Browser QA report). Full suite rerun after fix: PASS.