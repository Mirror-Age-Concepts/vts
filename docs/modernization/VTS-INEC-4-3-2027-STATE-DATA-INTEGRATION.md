# VTS-INEC.4.3 — 2027 Final Register State/FCT Data Integration

**Date:** 2026-12-22  
**Database:** `vts_app` (production target)  
**Status:** PARTIALLY COMPLETE (state/FCT totals staged as reported pending primary-source verification; no primary INEC source artifact acquired)

## Objective
Integrate supplied 2027 final registered-voter state/FCT figures into existing VTS architecture, eliminating the 2027 national-only limitation, while preserving existing records and keeping data unverified/pending.

## Pre-write safety
- DB inspected (`vts_app`).
- Backup taken before production writes: `C:\xampp\htdocs\vts\database\backups\vts_app_20261222_194734.sql` (16,738.1 KB).
- Preserved existing records (no recreate/duplicate): Dataset ID 7, Source ID 8, Import ID 7, Stat ID 40, 2023 verified dataset (38 rows).

## Data staged (existing workflow logic)
- Reused existing `InecStatsController::buildPreview()` + `InecVoterStatsService::recordStat()` + existing `imports`/`import_records` tables.
- Dry-run preview: 37 rows received/matched, 0 invalid/duplicates/unmatched.
- Transactional import committed: **Import ID 8**, 37 state/FCT rows inserted as current pending records under Dataset 7 / Source 8.
- National record preserved (Stat ID 40 not recreated/modified).

## 2027 national (preserved, existing)
- Total: 100,679,324 | Male: 48,576,523 | Female: 52,102,801
- Age 18–34: 28,958,229 | 35–49: 42,030,157 | 50–69: 22,429,144 | 70+: 7,261,794
- Validation: male+female = total; age sum = total.
- Stat ID 40 remains pending/current (no demographic change).

## 2027 state/FCT records (staged)
Exactly 37 current state/FCT records created (one per state/FCT), geo-matched by existing state IDs/codes.

| State | Code | Registered voters |
|---|---|---:|
| Lagos | LA | 7,369,636 |
| Kano | KN | 6,426,295 |
| Kaduna | KD | 4,576,640 |
| Katsina | KT | 3,792,892 |
| Rivers | RI | 3,638,081 |
| Oyo | OY | 3,547,403 |
| Delta | DE | 3,413,143 |
| Benue | BE | 3,018,721 |
| Ogun | OG | 3,013,618 |
| Bauchi | BA | 2,924,154 |
| Niger | NI | 2,888,957 |
| Anambra | AN | 2,869,830 |
| Plateau | PL | 2,820,288 |
| Jigawa | JI | 2,730,988 |
| Edo | ED | 2,727,140 |
| Borno | BO | 2,673,845 |
| Sokoto | SO | 2,542,124 |
| Imo | IM | 2,535,669 |
| Akwa Ibom | AK | 2,493,218 |
| Adamawa | AD | 2,346,751 |
| Osun | OS | 2,314,626 |
| Abia | AB | 2,254,006 |
| Kebbi | KE | 2,207,422 |
| Taraba | TA | 2,204,799 |
| Kogi | KO | 2,165,256 |
| Enugu | EN | 2,161,418 |
| Zamfara | ZA | 2,149,500 |
| Ondo | ON | 2,087,187 |
| Nasarawa | NA | 2,078,322 |
| Kwara | KW | 1,878,155 |
| Cross River | CR | 1,863,447 |
| Ebonyi | EB | 1,746,331 |
| FCT (FCT Abuja) | FC | 1,708,085 |
| Gombe | GO | 1,670,905 |
| Yobe | YO | 1,656,671 |
| Bayelsa | BY | 1,140,960 |
| Ekiti | EK | 1,042,841 |

State-level gender/age breakdowns were not supplied and were left NULL (no national demographics distributed).

## Source/verification classification
- Classification: `reported_pending_primary_source`
- Verification status: pending
- Approval status: pending
- Publication status: unpublished
- No INEC document URL/publication date/checksum/source identifier invented.
- Provenance recorded: supplied 2027 final-register figures; primary INEC source not acquired/verified.

## Dashboard/API
- Zone aggregation supports `any_current` (pending labeled) and verified filters.
- Added state ranking endpoint: `GET /api/geography/inec/state-ranking?election_year=2027`.
- Existing comparison/zones/summary endpoints retained; pending data labeled as not official verified.

## Changes to existing records
- Dataset 7 metadata updated only (completeness/metadata note) to reflect state/zone staging; verification/approval/publication/URL/checksum/publication date unchanged.
- No 2023 records modified. No stat 40 demographic modification.