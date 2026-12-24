# VTS-INEC.4.1 — 2027 Reported Voter Register Dataset Staging

**Date:** 2026-12-22  
**Database:** `vts_app` (local MySQL, confirmed)  
**Operation:** Controlled staging only (no verification, no approval, no publication)  
**Operator confirmation:** user requested execution; backup confirmed by user before migration step earlier in session.

## 1. Safety checks (passed)

| Check | Result |
|---|---|
| Target DB | `vts_app` |
| Migrations applied | `0001`–`0007` applied (last: `0007_inec_2027_datasets_sync` @ 2026-12-22 18:57:30) |
| `inec_election_datasets` structure inspected | Yes (present; includes verification/approval/completeness/publication/checksum/source/import metadata fields) |
| Existing 2023 rows before staging | 38 rows (38 current) |
| Existing 2023 national row before staging | id=1, 93,469,008 (M 49,054,162 / F 44,414,846), verification=`verified`, is_current=1, source_id=1, import_id=1 |
| Existing 2027 rows before staging | 0 |
| Existing 2027 datasets before staging | 0 |
| Duplicate 2027 dataset | None found |
| Migrations rerun | No |
| Existing records deleted/superseded | No |

## 2. Staging method

- Used existing INEC preview/import workflow logic (same code path):
  - `Vts\Controllers\InecStatsController::buildPreview()` for preview/validation.
  - `Vts\Services\InecVoterStatsService::recordStat()` for staged stat row insertion.
  - `imports` / `import_records` rows created using existing table schema.
- Wrapped staging in a DB transaction; failed attempts rolled back (no orphan 2027 stat/import rows left).
- No direct unrelated SQL shortcut used for voter-stat staging. Dataset/source metadata rows were inserted as controlled metadata records because no dedicated dataset-registry workflow exists yet; this is documented.
- No approval, no verification, no publication, no 2023 supersession.

## 3. Dataset metadata (staged)

| Field | Value |
|---|---|
| Dataset ID | 7 |
| Election year | 2027 |
| Dataset name | 2027 Final Register of Voters — Reported Benchmark |
| Publisher (reported attribution) | INEC (reported attribution; primary source not acquired) |
| Dataset type / election type | Registered Voter Statistics / general |
| Classification | `reported_pending_primary_source` (metadata + notes) |
| Verification status | `pending` |
| Approval status | `pending` |
| Completeness status | `national_only` |
| Publication date | NULL (no primary source) |
| Source checksum | NULL (no primary source file acquired) |
| Source URL | NULL (no official publication/dataset URL verified) |
| Source ID | 8 (pending, reported_benchmark, no URL/checksum/publication date) |
| Import ID | 7 |
| National total | 100,679,324 |

**Provenance note (recorded):** “Reported 2027 national and geographical voter statistics supplied for VTS staging. Arithmetic checks performed. Primary INEC publication or downloadable aggregate dataset has not yet been acquired or independently verified.”

## 4. Reported national benchmark staged (pending)

| Metric | Value |
|---|---:|
| Total registered voters | 100,679,324 |
| Male | 48,576,523 |
| Female | 52,102,801 |
| Age 18–34 | 28,958,229 |
| Age 35–49 | 42,030,157 |
| Age 50–69 | 22,429,144 |
| Age 70+ | 7,261,794 |

## 5. Arithmetic validation (before staging)

| Check | Result |
|---|---:|
| Male + Female = 48,576,523 + 52,102,801 | 100,679,324 (matches national total) |
| Age 18–34 + 35–49 + 50–69 + 70+ = 28,958,229 + 42,030,157 + 22,429,144 + 7,261,794 | 100,679,324 (matches national total) |
| Preview/import validation | `received=1, matched=1, imported=0(preview), duplicates=0, invalid=0, unmatched=0, missing=0, exceptions=0` |

Age categories were staged as reported age breakdown values. They reconcile exactly to the national total in this supplied benchmark; they remain unverified pending primary source confirmation.

## 6. State and geopolitical-zone records

**Not staged.** Per-state and geopolitical-zone figures were not available in project artifacts or explicitly supplied staging input in this operation. Per the instruction, no missing state values were invented or reconstructed.

- State totals sum validation: **not performed (data not supplied)**
- Zone totals sum validation: **not performed (data not supplied)**
- State-to-zone assignment validation: **not performed (data not supplied)**
- FCT handling: **not applicable (no state rows staged)**

Limitation recorded in dataset metadata: “Per-state and geopolitical-zone figures were not available in project artifacts/staging input; national record staged only.”

## 7. Post-import verification

| Check | Result |
|---|---|
| 2027 datasets count | 1 |
| 2027 voter-stat rows count | 1 |
| 2027 import rows count | 1 |
| 2027 source rows count | 1 |
| 2027 verified voter-stat rows | 0 |
| 2027 approved datasets | 0 |
| Staged row verification_status | `pending` |
| Staged row is_current | 1 (2027 only; does not supersede 2023) |
| Staged row publication_date | NULL |
| Source checksum / URL / publication date | NULL / NULL / NULL |
| 2023 rows after staging | 38 (38 current) — unchanged |
| 2023 national row after staging | id=1, 93,469,008 (M 49,054,162 / F 44,414,846), verification=`verified`, is_current=1 — unchanged |
| Unverified records returned as officially verified | No (verification_status remains `pending`; dashboard/aggregate logic only treats verified records as verified) |
| Individual voter PII imported | No (aggregate only) |
| Automatic publication/approval/verification | None |

## 8. Before/after comparison

| Metric | Before | After |
|---|---:|---:|
| 2023 `inec_voter_statistics` rows | 38 | 38 |
| 2023 current rows | 38 | 38 |
| 2023 national verified total | 93,469,008 | 93,469,008 |
| 2027 `inec_voter_statistics` rows | 0 | 1 |
| 2027 datasets | 0 | 1 |
| 2027 imports (`inec_voter_stats`) | 0 | 1 |
| 2027 sources | 0 | 1 |

## 9. Staged record (DB)

- `inec_voter_statistics` id **40** (election_year=2027, geo_level=national, registered_voters=100,679,324, male=48,576,523, female=52,102,801, age_18_34=28,958,229, age_35_49=42,030,157, age_50_69=22,429,144, age_70_plus=7,261,794, verification_status=`pending`, is_current=1, is_official=0, source_id=8, import_id=7, dataset_id=7, publication_date=NULL).

## 10. Outstanding source-verification requirements

- Acquire primary INEC publication/downloadable aggregate dataset for the 2027 Final Register of Voters (official URL/file).
- Capture source checksum (SHA-256), publication date, source reference, and archive original file.
- Verify state-by-state and geopolitical-zone figures from primary source before staging subnational 2027 rows.
- Confirm age brackets are exhaustive/mutually exclusive per source definition.
- Run admin review/preview/reconciliation against primary source, then explicitly verify/approve (separate authorized action).
- Do not publish as officially verified until primary source is acquired and independently verified.

## 11. Notes / constraints

- No commit, push, deploy, approval, verification, or publication performed.
- No 2023 data modified or superseded.
- No individual voter PII imported.
- Auto-increment IDs have gaps (source/dataset/import IDs 8/7/7) due to rolled-back failed script attempts during staging; only one final 2027 dataset/stat/import/source row exists.
- Status: **PARTIALLY STAGED (national only, reported_pending_primary_source, pending verification)**.
