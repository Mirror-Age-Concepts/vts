# VTS — Regression Checklist (Module 01)

Automated portion: `vendor\bin\phpunit.bat` (47 tests, 85 assertions as of 2026-10-23).
Manual portion below for flows that need a real browser/session.

## Automated coverage → run first

| Area | Test class | What it proves |
|---|---|---|
| Helpers | HelpersTest | phone normalization, escaping, tokens, config, env precedence |
| Validator | ValidatorTest | required/email/min/max/numeric, first-error-wins |
| DB layer | DatabaseTest | insert/fetch/update/delete, native int typing, FK rejection, commit/rollback |
| Auth | AuthTest | pepper-bcrypt, cost ≥12, attempt() flows + audit on failure, email trimming |
| RateLimit | SecurityTest | window budgets + exceed semantics |
| CSRF | SecurityTest | stable token, tamper rejection, field HTML, cookie policy |
| Audit | SecurityTest | records actor/IP/device |
| CsvService | CsvServiceTest | BOM/CRLF, quoting, determinism |
| Structure | RouteIntegrityTest | every route resolves; views exist; php -l clean |
| Defect sentinel | DatabaseTest | D-01 reserved-word column (skipped until Module 02 fixes it) |

## Manual regression checklist (per release/rework)

Chunks below mirror the Workflow module numbering.

1. **Auth (M01)**
   - [ ] Login as super_admin → 2FA prompt appears → verify dashboard loads.
   - [ ] Login as field_agent → no 2FA → dashboard loads directly.
   - [ ] 5 failed logins → lockout message; unlock after cooldown window.
   - [ ] Forgot password token flow issues + resets effectively.
2. **Users/Roles (M02)**
   - [ ] Create user with role; role list reflects seeds (10 roles).
   - [ ] Geographic assignment saves and displays (noting D-? enforcement gap).
   - [ ] Deactivated user cannot log in ("Account is inactive").
3. **Campaigns/Aspirants (M03/M04)**
   - [ ] Campaign create with → photo upload (jpg/png/webp accepted; pdf rejected).
   - [ ] Team member add/update/remove.
4. **Geography (M05)**
   - [ ] State→LGA→Ward→PU navigation maintains hierarchy discipline.
   - [ ] Geography CSV import: partial-bad rows reported in error log.
5. **Supporters (M06)**
   - [ ] Create → duplicate phone in same campaign → rejected; different campaign → allowed (when multi-campaign lands).
   - [ ] Search across name/phone/email/supporter_no.
   - [ ] Soft delete hides from list and detail.
6. **Agents (M07) / Canvassing (M08) / Follow-ups (M09)**
   - [ ] Agent create + assignment; canvassing record submit → appears in list; follow-up complete flow.
7. **Events (M13) / Comms (M14)**
   - [ ] Event create + attendance logging. Communication logged to recipient records (note: integrations stub).
8. **Imports (M15)**
   - [ ] CSV import 3 rows with 1 duplicate → report shows 2 successful, 1 duplicate, 0 failed.
9. **Dashboard/Repc (M16/M17)**
   - [ ] KPI cards + charts render (vendored Chart.js local 200).
   - [ ] Report CSV export downloads with BOM + correct row count.
10. **Incidents (M19)**
    - [ ] Create with evidence; upload PDF larger than 5 MB → rejected by size; text renamed .txt → rejected by MIME.
11. **Audit/Privacy (M20/M21)**
    - [ ] Browse audit log with filters; privacy request creation reflected.
12. **Platform checks**
    - [ ] Mobile sidebar toggle/backdrop works at < 992px.
    - [ ] All 6 local vendor assets return 200 (bootstrap.css/js, chart.umd, font woff2, app.css, favicon).
    - [ ] `/vts/install.php` over HTTP returns 403.

## Known-defect ledger (from audit + tests)

| ID | Severity | Description | Planned fix module |
|---|---|---|---|
| D-01 | Medium (latent) | `Database::insert/update/delete` do not quote column identifiers; reserved words like `key` fail. Runtime code currently avoids such columns. | 02 |
| F-01 | High | `user_geographies` stored but never enforced (see audit-report.md) | 05 |
| F-04 | Medium | `find*()` lookups not campaign-scoped | 05 |
| F-06 | Medium | Production CSP allowlist stale + unsafe-inline | 04 |
