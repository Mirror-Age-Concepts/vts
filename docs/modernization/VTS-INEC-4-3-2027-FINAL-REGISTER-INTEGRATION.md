# VTS-INEC.4.3 — 2027 Final Register Figures Integration (Corrected/Implemented)

**Date:** 2026-12-23  
**Database:** `vts_app` (confirmed)  
**Backup (before production writes):** `C:\xampp\htdocs\vts\database\backups\vts_app_20261222_194734.sql` (16,738,148 bytes)

## Instruction applied
Supplied 2027 figures treated as authoritative working dataset for VTS 2027 statistics module implementation. No external INEC confirmation wait; no invented URL/checksum/publication date; external primary-source confirmation remains pending.

## Existing records preserved (verified)
- Dataset ID 7 preserved (existing valid 2027 dataset; updated metadata/name only)
- Source ID 8 preserved (suitable source record; updated metadata/name only)
- Import ID 7 preserved
- National Stat ID 40 preserved (figures already matched spec)
- 2023 records preserved: 38 rows, 38 current, national 93,469,008 verified

## Data classification (recorded)
- Dataset year: 2027
- Dataset label: 2027 Final Register of Voters
- Data classification: `supplied_final_register_figures`
- Implementation status: implemented
- Verification status: pending external primary-source confirmation
- Approval status: pending (existing VTS approval workflow)
- Publication status: unpublished (existing publication controls)

## National figures (stored, DB-backed)
| Metric | Value |
|---|---:|
| National total | 100,679,324 |
| Male | 48,576,523 |
| Female | 52,102,801 |
| Age 18–34 | 28,958,229 |
| Age 35–49 | 42,030,157 |
| Age 50–69 | 22,429,144 |
| Age 70+ | 7,261,794 |

Validation: male+female = 100,679,324; age sum = 100,679,324.

## State/FCT figures (37 records, stored)
All 37 state/FCT rows are current under Dataset 7 / Source 8, geo-matched by existing state IDs/codes (FCT => FCT Abuja/FC). State gender/age left NULL.

| State/FCT | Registered voters |
|---|---:|
| Lagos | 7,369,636 |
| Kano | 6,426,295 |
| Kaduna | 4,576,640 |
| Katsina | 3,792,892 |
| Rivers | 3,638,081 |
| Oyo | 3,547,403 |
| Delta | 3,413,143 |
| Benue | 3,018,721 |
| Ogun | 3,013,618 |
| Bauchi | 2,924,154 |
| Niger | 2,888,957 |
| Anambra | 2,869,830 |
| Plateau | 2,820,288 |
| Jigawa | 2,730,988 |
| Edo | 2,727,140 |
| Borno | 2,673,845 |
| Sokoto | 2,542,124 |
| Imo | 2,535,669 |
| Akwa Ibom | 2,493,218 |
| Adamawa | 2,346,751 |
| Osun | 2,314,626 |
| Abia | 2,254,006 |
| Kebbi | 2,207,422 |
| Taraba | 2,204,799 |
| Kogi | 2,165,256 |
| Enugu | 2,161,418 |
| Zamfara | 2,149,500 |
| Ondo | 2,087,187 |
| Nasarawa | 2,078,322 |
| Kwara | 1,878,155 |
| Cross River | 1,863,447 |
| Ebonyi | 1,746,331 |
| FCT | 1,708,085 |
| Gombe | 1,670,905 |
| Yobe | 1,656,671 |
| Bayelsa | 1,140,960 |
| Ekiti | 1,042,841 |

## Integration notes
- Existing import workflow/service used (`InecStatsController::buildPreview`, `InecVoterStatsService::recordStat`, `imports`/`import_records`).
- No duplicate dataset/source/national/state current record created.
- Dataset 7 coverage metadata updated to national + state/FCT (partial_subnational).
- Dashboard/API/mobile read the same DB-backed records; 2027 values shown with pending external primary-source confirmation notice.