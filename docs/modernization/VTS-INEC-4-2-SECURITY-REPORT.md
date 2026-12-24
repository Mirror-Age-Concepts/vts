# VTS-INEC.4.2 — Security Report (Source Monitoring)

**Date:** 2026-12-22

## Scope
Backend-only INEC source registry/monitoring/download staging. No public endpoint exposure of internal paths. No automatic stats publication.

## Controls implemented
- **HTTPS-only**: `validateUrl()` rejects non-HTTPS (except not enabled). Port restricted to 443.
- **Official domain allowlist**: only `inecnigeria.org`, `www.inecnigeria.org` accepted.
- **Credentialed URL rejection**: URLs with user/pass rejected.
- **DNS/IP validation**: resolved A/AAAA records must all pass public-IP checks; private/loopback/link-local/reserved ranges blocked (`FILTER_FLAG_NO_PRIV_RANGE|NO_RES_RANGE` + explicit IPv6 local checks). Local/internal hostnames blocked.
- **Redirect validation per hop**: redirects are not followed automatically by curl; each `Location` is revalidated (scheme/host/allowlist/DNS/IP/port) before next request; max 5 redirects.
- **Request limits**: connect timeout 10s, total timeout 25s, max response/download size 15 MB (`MAX_BYTES`), size checked by content-length and actual body length.
- **MIME/type validation**: download requires allowed extension/kind (pdf/csv/xlsx/json); bytes classified by signature (`%PDF-`, ZIP/XLSX, JSON shape) before staging.
- **PII guard (aggregate-only)**: basic heuristic rejects obvious individual-voter CSV/JSON fields (VIN/DOB/phone/NIN/fingerprint/passport/surname/firstname combinations). PDF content is not auto-imported; admin review required.
- **Private staging/archive**: downloads written to `storage/inec-staging` (private) and archived via `InecSourceArchive` (`storage/inec-archive`, SHA-256 named, immutable sidecar metadata). No overwrite of existing archive by content hash.
- **No internal path exposure**: download API response removes `staging_path` and masks archive paths as `[private]`.
- **No auto-import/verify/approve/publish**: check/download endpoints only record runs and stage files.
- **AuthZ**: registry management endpoints require admin roles (`super_admin/campaign_director/data_manager`; auditor read where appropriate). State-changing routes use POST + CSRF.
- **CLI lock**: `scripts/inec-sync.php` uses exclusive file lock (`storage/inec-sync.lock`) to prevent concurrent runs.

## Tests executed
- `tests/InecSourceMonitorServiceTest.php` (included in full suite run): URL allowlist/HTTPS/host rejection, private IP blocking, credentials/port rejection, candidate classification, byte/PII guard, link extraction allowlist filtering.
- Full suite: `php tests/run.php` => **OK (102 tests, 441 assertions)**.

## Residual risks / limitations
- DNS rebinding TOCTOU is reduced but not fully eliminated (validation happens before request; PHP/curl resolves again internally). Mitigation: strict allowlist to INEC hosts only + HTTPS + no redirect to non-allowlist.
- PDF text inspection for PII is limited; PDFs are staged for admin review only, never auto-imported.
- No automatic scheduler registration in OS; CLI command provided (`php scripts/inec-sync.php --check-sources`) for cron/Task Scheduler.
- No real 2027 aggregate file downloaded (no official endpoint found). Download path validated by code/tests/static review; live download can be exercised only against an approved official file URL.
- Domain allowlist is code-defined (minimal). Adding domains requires code change/review.