# VTS-INEC.4.6 — Browser QA Report

**Date:** 2026-12-23  
**Environment:** Windows (win32), XAMPP/PHP local workspace (`C:\xampp\htdocs\vts`), PHP built-in server used for HTTP smoke checks (`php -S 127.0.0.1:8099 -t public`), DB `vts_app`.  
**Branch/HEAD:** `main` @ `18eb3ef0` (working tree has uncommitted INEC.3/4/4.4/4.5 changes).

## Real-browser execution status
**PENDING (not executed).** No desktop/mobile browser binaries or Playwright were available in this environment (`msedge/chrome/firefox/playwright` not found; only Node/npm present). Real-browser interactive verification (click/hover/zoom/pan/mobile touch, console errors, basemap failure behavior) could not be claimed as passed.

## HTTP/asset smoke checks (performed)
| Check | Result |
|---|---|
| `GET /` (built-in server) | 200 |
| `GET /geo/nigeria-states.geojson` | 200 |
| `GET /geo/nigeria-states.meta.json` | 200 (`feature_count=37`) |
| Local GeoJSON asset exists | `public/geo/nigeria-states.geojson` (827,862 bytes) |
| Meta exists | `public/geo/nigeria-states.meta.json` |

## Map implementation code review (static)
- Leaflet 1.9.4 loaded via CDN; OSM tile layer configured; local GeoJSON fetched from app URL.
- 37-feature GeoJSON rendered via `L.geoJSON`; hover style, tooltip, click popup/details panel implemented.
- Controls: year switch (`2023/2027`), metric (total/%, rank, diff, % change), zone filter.
- Legend updates per metric; details panel shows state/code/zone/voters/%/rank/status/diff/% change.
- 2027 notice shown in details default text: "2027 figures are implemented working figures pending external primary-source confirmation."
- Accessible table alternative retained below map.
- No hardcoded voter statistics in GeoJSON or map JS (values fetched from DB-backed APIs).

## Not verified in real browser (PENDING)
- Leaflet runtime initialization / JS console errors.
- OSM basemap visual load / graceful failure when unavailable.
- Zoom/pan/hover/click behavior.
- Legend/metric/zone/year control interactions.
- Responsive layout at desktop/tablet/mobile viewports.
- Keyboard navigation and screen-reader behavior in browser.
- Mobile browser/touch behavior.

## Defect found & fixed during QA
- **Found:** `dashboardSummary()`/`comparison()`/`demographics()` returned `no_data`/null for 2027 because national lookup used verified-only record path while 2027 national record is intentionally `pending`.
- **Fix (scoped):** `levelRecordForScope()` now supports `verification='any_current'` (default remains verified); `dashboardSummary()` falls back to current national record for display and exposes `national_verification_status`; age columns selected. 2027 now returns totals/demographics/comparison with status `pending_verification` (not verified).
- **Evidence after fix:** 2027 summary total 100,679,324, male/female/age totals present, comparison diff 7,210,316 (7.7141%); 2023 summary remains verified (93,469,008).

## Classification (browser QA portion)
**PARTIALLY COMPLETE / PENDING real-browser execution.** Server-side/asset/static checks passed; interactive browser checks not executed due to missing browsers.