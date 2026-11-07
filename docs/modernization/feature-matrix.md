# VTS — Feature Matrix (Module 00)

Maps Workflow.md requirements modules (1–21) to what actually exists in code, as audited.
Status legend: ✅ implemented & verified · 🟡 partially implemented · 🔴 structurally present
only (tables/routes without real function) · ⬜ not implemented.

| # | Workflow module | Status | Evidence / gaps |
|---|---|---|---|
| 1 | Authentication & Security | ✅ | Login, logout, 2FA step, forgot/reset flows, rate limiting (DB-backed), pepper+bcrypt hashing, audit trail. Verified via HTTP. |
| 2 | User & Role Management | 🟡 | Users CRUD, 10 roles, role assignment all work. `permissions`/`role_permissions` seeded (59/241) but controllers authorize by **hardcoded role-name lists**. `user_geographies` assignable but **never enforced** (F-01). |
| 3 | Aspirant Management | 🟡 | Aspirants CRUD lives inside CampaignController (list/save with photo upload); no dedicated module views. |
| 4 | Campaign Management | ✅ | Campaign CRUD + team member management + status changes + aspirant link. Constructor-guarded (super_admin/director only). |
| 5 | Geographic Management | ✅ | States/constituencies/LGAs/wards/PUs browse + CRUD + CSV import UI; 175k PUs served performantly. Public read endpoints used by registration (by design). |
| 6 | Supporter CRM | ✅ | Full CRUD, search (name/phone/email/no), status workflow, dedupe on phone/email within campaign, contact history. Soft deletes. |
| 7 | Field Agent Management | 🟡 | Agent CRUD + assignment model exists; no enforcement of assignment scope in list filtering (same F-01 family). |
| 8 | Canvassing Management | ✅ | Canvassing records CRUD + list; campaign-scoped. |
| 9 | Follow-up Management | ✅ | Followup CRUD + completion flow. |
| 10 | GPS & Field Activity | 🔴 | Tables exist (`field_activities`, `gps_logs`); write endpoints exist (`FieldActivityController`). No client currently generates GPS data; empty tables. |
| 11 | Mobile Application | ⬜ | **No RN/Expo source code exists** — only `app.json` manifest and dependency lockfile. Server API is 2 sync endpoints only. |
| 12 | Offline Mode | 🔴 | Server side complete: `sync_batches`/`sync_entries`, `SyncController` with bearer-token auth (pull/push). Client side does not exist yet. |
| 13 | Campaign Events | ✅ | Events + attendance CRUD. |
| 14 | Communication Management | 🟡 | Communications + recipients + templates CRUD; actual SMS/Email/WhatsApp **delivery integrations are stubs** (Workflow Phase 8). |
| 15 | Data Import | ✅ | `imports`/`import_records` + CsvService (CSV parse, BOM handling, per-row errors). XLSX parsing **not implemented** (CSV only). |
| 16 | Dashboard & Analytics | ✅ | KPI cards + Chart.js graphs (vendored), campaign-scoped counts. |
| 17 | Reporting | 🟡 | Reports index + CSV export (`ReportController::export`). PDF/Excel formats absent (CSV with BOM = Excel-openable). |
| 18 | Election Field Operations | 🟡 | PU directory, agent assignment, check-in endpoints + situation_reports exist; polling-day UX untested with data. |
| 19 | Incident Management | ✅ | Incident CRUD + evidence upload (MIME-validated: image/* + pdf). |
| 20 | Audit & Compliance | ✅ | `audit_logs` (111 rows) + AuditController browse with filters. |
| 21 | Privacy & Data Governance | 🔴 | `privacy_requests` + PrivacyController exist; retention/anonymization workflows not implemented. |

## Code-level duplication & consistency notes

- Filter-toolbar + pagination scaffolding is re-declared in ~10 controller list methods
  (same WHERE-builder pattern) — extractable to a service in a later module.
- Role string literals (e.g. `'super_admin', 'campaign_director'`) appear ~95 times across
  controllers — consolidation candidate.
- Status vocabularies differ per module (supporters: `contacted|no_response|…`; incidents:
  open/closed) — consistent internally, fine as-is.
- `auth_brand_panel.php` and `head_assets.php` partials eliminate prior head/brand duplication
  (confirmed: no `cdn.jsdelivr` or `fonts.googleapis` references remain in views).

## API surface (Workflow.md §"backend API should provide")

| Workflow endpoint spec | Built |
|---|---|
| POST /api/auth/login | ⬜ (web session auth only) |
| POST /api/auth/logout, /refresh | ⬜ |
| GET/POST/PUT/DELETE /api/supporters… | ⬜ |
| sync pull/push | ✅ plausible via session-free bearer flow |

**Verdict:** server emphasizes web first; the documented REST API is a later-module build item.
