# Module 02 Report — Application Architecture & Core Refactoring

**Status:** ✅ complete · **Date:** 2026-10-23 · **Tests:** 56 passing / 106 assertions (was 47/85)

## Changes made (all behavior-preserving unless stated)

### 1. Database wrapper — strict identifier allowlists (fixes D-01)
`app/core/Database.php`:
- `insert()/update()/delete()` now quote **every** identifier after regex
  validation (`^[A-Za-z_][A-Za-z0-9_]*$`) — malformed identifiers are
  rejected outright; reserved-word columns (e.g. `settings`.`key`) are legal.
- **Schema allowlist:** writable tables are verified against a cached
  `SHOW TABLES` result of the live connection; writes to unknown tables raise
  `RuntimeException`. The WHERE clauses remain author-owned SQL (parameters are
  always bound) — deliberately untouched.
- Empty `insert()/update()` calls fail loudly instead of producing broken SQL.

### 2. Router — 405 with Allow (Task 8)
- Resolution extracted into a **pure, testable** `Router::resolve(method, path)`
  returning `[$route, $params, $allowedVerbs]`; `dispatch()` consumes it.
- Missing paths → 404 (unchanged). Existing path + unsupported verb → **405**
  with an accurate `Allow: …` header JSON-or-HTML (Task 8 half "unsupported
  methods respond appropriately" — done).
- New view: `app/views/errors/405.php`; new `Response::methodNotAllowed()`.

### 3. Security layering — CSRF after route resolution
- `Csrf::protect()` moved from the front controller into `Router::dispatch()`
  **after route resolution** — 404/405 answers are no longer gated behind a
  token check (previously a token-less DELETE on a GET-only route leaked 403).
- CSRF failure code changed from 419 → **403**: the deployment's Apache/mod_php
  maps unknown status codes (419) to 500 (probed and confirmed with a scratch
  script); 403 is standard and stable here.
- `public/index.php` retains security headers only; documented in-file.

### 4. Transaction boundaries (Task 6)
- `UserController::store/update` (users + user_roles + user_geographies) now
  run inside `Database::transaction()` — a mid-write failure cannot leave
  half-created users. Validation and duplicate checks are **outside** the
  transaction so error responses cannot abandon an open transaction.
- Pre-existing transaction coverage confirmed and left intact (supporter
  create, CSV import, comms, privacy erase, geography import — 7 sites).

### 5. Production error handling (Task 9)
- Global handler now returns **HTTP 500** with an HTML errors/500 page for web
  requests, or JSON `{success:false}` for API clients; debug mode unchanged.
- New view: `app/views/errors/500.php` (matches the 403/404 design system).

### 6. Responsibilities review (Task 1–3, documented — no premature abstractions)
- Assessment: controllers are thin and repetitive but consistent; adding a
  repository layer now would churn 21 controllers for marginal clarity. The
  extractable unit (filter+paginate query builder) is scheduled for the
  geography-scoping module (05) where its semantics will change anyway.
- `SupporterController::store` + import paths already used `transaction()`
  correctly — recorded, no change.

## Tests added
| Test | Asserts |
|---|---|
| DatabaseTest: D-01 sentinel (upgraded, no longer skipped) | reserved-word column CRUD roundtrip |
| DatabaseTest: invalid identifier / unknown table | strict allowlist rejections |
| DatabaseTest: transaction helper rollback/commit | failure & success contracts |
| RouterTest ×5 | exact/param match, 404 shape, 405 Allow list, verb normalization (PUT/POST aliasing), dedupe |

## Compatibility verification
- All 132 routes resolve (RouteIntegrityTest re-run) — **routes unchanged**.
- HTTP live checks: login 200 · unknown route 404 · POST-without-token 403 ·
  DELETE on GET-route **405 + Allow: GET, POST** · valid-CSRF POST flows into
  the controller (login re-render confirmed).
- Business rules: zero behavioral change to seeds/roles/campaign semantics;
  only status codes and atomicity hardened.

**STOP: requesting approval for Module 03 — Database Integrity & Migration System.**
