# VTS-INEC.4.2 — Official INEC Source Registry and Automated Monitoring

**Date:** 2026-12-22  
**DB:** `vts_app` (MySQL connected)  
**Status:** PARTIALLY COMPLETE — source monitoring operational; no public official 2027 aggregate download endpoint found.

## Objective
Implement a secure INEC source registry and backend-only source-monitoring infrastructure. No auto-verification/approval/publication of voter statistics.

## Existing data preserved (verified before implementation)
- Migrations 0001–0007 applied.
- Dataset ID 7: 2027, pending/pending/national_only, publication_date NULL, source_id 8, import_id 7, national_total 100,679,324.
- Source ID 8: pending, checksum NULL, URL NULL, publication_date NULL.
- Import ID 7: `inec_voter_stats`, completed, 1 record.
- Stat ID 40: 2027, 100,679,324, pending, current=1, dataset_id 7, source_id 8, import_id 7.
- 2023 records: 38 rows / 38 current; national baseline 93,469,008 verified.

## Existing components reused (no duplicates)
- `app/services/InecSourceArchive.php` (immutable SHA-256 archive; private storage)
- `app/services/CsvService.php` (existing parse/preview/import path)
- `app/services/InecVoterStatsService.php` (existing stats service)
- `app/controllers/InecStatsController.php` (extended)
- `app/routes.php` (extended)
- Tables reused: `inec_data_sources`, `inec_source_registry`, `inec_sync_runs`, `imports`, `import_records`, `inec_election_datasets`, `inec_voter_statistics`

## New code
- `app/services/InecSourceMonitorService.php` — allowlisted HTTPS validation, DNS/IP SSRF checks, redirect validation per hop, safe fetch, connection test, link discovery/classification, download-to-private-staging, archive via `InecSourceArchive`, sync-run logging.
- `app/controllers/InecStatsController.php` — registry list/save/toggle/test/check/download/history/seed endpoints.
- `app/routes.php` — registry/monitoring routes.
- `app/views/geography/inec_source_registry.php` — admin UI.
- `scripts/inec-sync.php` — CLI scheduler command with lock (no concurrent duplicate runs), no auto-publish.
- `tests/InecSourceMonitorServiceTest.php` — security/validation/classification tests.

## Migrations
- None added. Migration 0007 schema inspected and reused (`inec_source_registry`, `inec_sync_runs` already present).

## Official URLs registered (seeded, publication-monitoring only)
| Name | URL | Kind | Notes |
|---|---|---|---|
| INEC Homepage (official publication monitor) | https://www.inecnigeria.org/ | official_page | Monitoring only; not a confirmed 2027 register download endpoint |
| INEC PVC Statistics Page (official monitor) | https://inecnigeria.org/statistics/pvc | official_page | PVC stats are not registered-voter totals; monitoring only |
| INEC 2027 General Elections Update (official publication monitor) | https://www.inecnigeria.org/elections/2027-general-elections-update | official_page | Monitoring only; no confirmed aggregate download endpoint |

No guessed PDF/API URL was activated.

## Actual URLs checked (2026-12-22)
| URL | Result | HTTP | Content-Type | Notes |
|---|---|---:|---|---|
| https://www.inecnigeria.org/ | OK | 200 | text/html;charset=utf-8 | Reachable |
| https://inecnigeria.org/statistics/pvc | OK | 200 | text/html;charset=utf-8 | Reachable; PVC stats page (not register totals) |
| https://www.inecnigeria.org/elections/2027-general-elections-update | OK | 200 | text/html;charset=utf-8 | Reachable |
| https://www.inecnigeria.org/wp-content/uploads/2026/04/Press-Release-Final-Register-of-Voters.pdf | Failed | 404 | text/html;charset=utf-8 | Guessed PDF not found; not configured |

## Candidate dataset discovery
- Monitored official pages can be checked and HTML links extracted/classified (PDF/CSV/XLSX/JSON; 2027/register keywords flagged for admin review).
- PVC pages are classified as PVC stats (not voter-register totals).
- No official 2027 aggregate registered-voter download endpoint was found during this phase.

## Automated retrieval
- **Operational for monitoring/connection tests/history/logging/private staging+archive** when a real allowlisted official file URL is supplied by an admin.
- **Not operational for automatic 2027 register acquisition** because no official 2027 aggregate download endpoint exists.
- Scheduler command: `php scripts/inec-sync.php --check-sources` (lock prevents concurrent runs). No statistics imported/verified/approved/published.

## Safety controls
- No auto-verify/approve/publish. Downloaded candidates go to private staging + archive only; admin review/preview required.
- Dataset ID 7 unchanged (pending, reported_pending_primary_source, null publication/checksum/URL).
- 2023 records unchanged.