# VTS-INEC.4.2 — Admin Guide (Source Registry & Monitoring)

## Access
- Admin UI: `Geography > INEC Voter Statistics` → **Source registry & monitoring** (`/geography/inec-sources/registry`).
- Roles: `super_admin`, `campaign_director`, `data_manager` (manage/test/check/download); `auditor` can view/test/history.

## Register a source
1. Use **Seed inspected official INEC pages** to add the known official pages (idempotent).
2. Or add manually: name, HTTPS URL (must be on official allowlist), kind, election year, notes/frequency.
3. Only allowlisted hosts are accepted (`inecnigeria.org`, `www.inecnigeria.org`). Non-allowlisted/HTTP/private/credentialed URLs are rejected.

## Connection test
- Click **Test** on a source. Reports DNS/allowlist, HTTP status, final URL, redirects, content type/length, ETag, Last-Modified, response time.
- A successful connection does **not** mean the page contains an official voter-statistics dataset.

## Check source now
- Click **Check now**. The server fetches the official page (backend-only), records a sync run, stores ETag/Last-Modified/checksum metadata, and extracts allowlisted candidate links.
- Results show candidate links (PDF/CSV/XLSX/JSON flagged). No import/verify/approve/publish happens.

## Download an approved candidate (manual)
- Use the download endpoint only for an admin-approved allowlisted file URL:
  - POST `/geography/inec-sources/registry/{id}/download` with `url=...` (CSRF required).
- File is downloaded to private staging and archived by SHA-256 via `InecSourceArchive`. PII-like individual-voter files are rejected. No auto-import/publish.

## Scheduled monitoring
- Run manually/cron/Task Scheduler:
  - `php scripts/inec-sync.php --check-sources`
  - Optional: `--registry-id=ID`
- Lock prevents concurrent runs. Exit code non-zero on failures.
- Monitoring does not publish statistics.

## Safety rules
- Do not register guessed PDF/API endpoints as confirmed sources.
- Do not treat PVC collection stats or marketing counters as registered-voter totals.
- Do not verify/approve/publish dataset records without primary-source evidence.
- Dataset ID 7 (2027 reported benchmark) remains pending until an official primary source is acquired and reviewed.