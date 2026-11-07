# VTS — Implementation Roadmap (Module 00)

This roadmap translates the master prompt's mandatory module order (Module 00 → 12) into
a concrete sequencing for VTS, incorporating audit dependencies. **Status column reflects
what Module 00 leaves behind.**

## Sequenced plan

| Module | Content | Dependencies found | Status |
|---|---|---|---|
| **00 — Audit & Baseline** | This documentation set; baseline smoke checks | — | ✅ done |
| **01 — Baseline Tests & Stable Dev Env** | PHPUnit-compatible harness, repeatable test DB, `php -l` CI script, lint/format conventions, error/log strategy, regression checklist automation | Requires: none. Note: pick a PHP-8.2-compatible test runner installable **offline** (composer-less vendor drop) since this network truncates downloads (npm worked for tarballs; use same channel) | next |
| **02 — Database Schema & Migration hygiene** | Ordered migration discipline (from `database/*.sql`), Alembic-style tracker script, indexes for hot filters, add missing uniqueness where business demands, archive strategy for audit/gps logs | 01 | planned |
| **03 — Core Framework & Shared Services hardening** | Query-builder consolidation (filter+paginate service), role-constant registry replacing 95 literal call-sites, transaction wrapping in multi-table saves | 01, 02 | planned |
| **04 — Auth, RBAC & Session hardening** | Permission-table activation (or documented role-only policy), login throttle UX, session rotation review, security headers (`expose_php=Off`, ServerTokens, CSP refresh for vendored assets, drop unsafe-inline) | 03 | partially done (2026-10-27: headers/CSP/uploads/env/logs, login throttle UX and session review shipped; permission tables and CSP nonce still open) |
| **05 — Record-level scoping (geographies)** | Enforce `user_geographies` in list/search/find paths with role exemptions; campaign scoping in `find*()` helpers; agent assignment filtering | 03, 04 | planned |
| **06 — Web UI polish** | Complete design-system rollout, remaining inline-style exceptions (F-12), a11y pass, print styles, table density modes | 01 (visual regression via smoke checks) | partially done (UI refresh shipped 2026-10-23) |
| **07 — REST API surface** | `/api/auth/*`, supporters/report endpoints per Workflow spec, token lifecycle (issue/refresh/revoke + expiry schema additions) | 04, 05 | planned |
| **08 — Mobile (Expo/RN) application** | Real app source from the Expo-manifest skeleton: auth flow, sync client against pull/push endpoints, offline queue, GPS capture for field modules | 07 | planned |
| **09 — Campaign multi-context** | Multi-campaign context switching; keep single-campaign UX for the primary deployment | 05, 07 | planned |
| **10 — Reporting & exports** | PDF (streamed HTML→PDF from local tooling), XLSX attend to import path, scheduled report snapshots | 07 | planned |
| **11 — Ops hardening** | Scheduled `mysqldump` snapshots + retention, log rotation (daily files), dependency auditing routine, backup restore drill, monitoring hooks | 01 | planned |
| **12 — Deployment readiness** | Deployment doc (non-XAMPP targets), release checklist, env matrix (dev/staging/prod), final acceptance run of regression checklist | all | planned |

## Invitation-risk schedule (explicit do-not-break contract)

The following behaviors must survive all later changes unchanged:

1. `GET /vts/public/login` 200 with CSRF-bearing form; cookie flags as today.
2. CSRF rejection of token-less state-changing requests.
3. Unauthenticated redirects for all guarded route families.
4. 46-table schema integrity; no destructive migration without reviewed backup.
5. Existing class names (`Vts\Core\*`, `Vts\Controllers\*`) and `--vts-*` CSS token names stay
   source-compatible unless the owning module documents the migration.

## Foundational risks to monitor

- Environment network is flaky for large HTTPS downloads; prefer npm-tarball channel for any
  new vendored asset.
- `polling_units` (175k rows) drives the geographic pickers — any later unindexed join here is
  the most likely new performance failure.
- MariaDB 10.4 on XAMPP is a single-instance dev/server deployment; production hardening
  (Module 11) should assume same engine family, not a rename-based migration.
