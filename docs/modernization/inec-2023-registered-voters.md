# VTS-INEC.2.2 — 2023 General Election Registered Voters

**Election reference:** 2023 Nigerian General Election  
**Election year:** 2023  
**Data category:** Official registered-voter statistics (aggregate only)  
**Report date:** 2026-12-21

## Final classification

**PARTIALLY COMPLETE — OFFICIAL NATIONAL AND STATE DATA VERIFIED; LOWER GEOGRAPHICAL LEVELS PENDING.**

This classification distinguishes each verification dimension:

| Dimension | Result | Evidence |
| --- | --- | --- |
| National verification | **Verified** — 1 official national record | Table 8.8 Total, printed p. 113; Table 8.9 Total, printed p. 115 |
| State-level verification | **Verified** — 37 of 37 geographies (36 states + FCT) | Tables 8.8 and 8.9, printed pp. 112–115 |
| Gender verification | **Verified** — national totals and all 37 state/FCT rows reconcile with zero difference | Table 8.9, printed pp. 114–115 |
| National/state reconciliation | **Reconciled** — sum of states/FCT equals national, difference 0 | `GET /api/geography/inec/reconciliation?election_year=2023` |
| LGA coverage | **0 of 777** — unavailable/pending | No official 2023 LGA registered-voter table located |
| Ward / Registration Area coverage | **0 of 8,764** — unavailable/pending | No official 2023 ward registered-voter table located |
| Polling-unit coverage | **0 of 175,673** — unavailable/pending | No official 2023 PU registered-voter table located |
| Published polling-unit indicator | **176,846** (state-level Table 3.2 only) | Coverage indicator only; never a voter count |

The verified official 2023 figures are:

- **Registered voters:** 93,469,008
- **Male registered voters:** 49,054,162
- **Female registered voters:** 44,414,846
- **Male + female:** 93,469,008 (difference 0)
- **Published polling units (Table 3.2 coverage indicator):** 176,846
- **Published average registered voters per polling unit (Table 3.2):** 529

No LGA, ward or polling-unit registered-voter figure was fabricated, inferred or redistributed
from the state or national totals. Table 8.13 PVC collection figures were **not** copied or
imported as registered voters. Lower geographical levels remain unavailable until an official
INEC dataset is independently acquired and verified.

## Source recovery and provenance (Phases 1–2)

**Primary source URL supplied:**

`https://wp1.inecnigeria.org/wp-content/uploads/2024/02/2023-GENERAL-ELECTION-REPORT-1.pdf`

**Publication:** *Report of the 2023 General Election*, Independent National Electoral
Commission (INEC), published February 2024. This is the official general-election report,
not the previously attempted *Election Management in Nigeria: 2015–2025* Activity Report.

### Retrieval

The live `wp1.inecnigeria.org` host remained `NXDOMAIN` on 2026-12-21 (local DNS no record;
Google DNS `Status: 3`; direct fetch/curl could not resolve host). The unmodified official
PDF was recovered from the Internet Archive Wayback Machine raw (`id_`) copy of the exact
official INEC upload path:

`https://web.archive.org/web/20240327052019id_/https://inecnigeria.org/wp-content/uploads/2024/02/2023-GENERAL-ELECTION-REPORT-1.pdf`

| Provenance field | Value |
| --- | --- |
| Primary source URL | `https://wp1.inecnigeria.org/wp-content/uploads/2024/02/2023-GENERAL-ELECTION-REPORT-1.pdf` |
| Primary host status on 2026-12-21 | `NXDOMAIN` (local DNS no record; Google DNS Status 3; curl could not resolve host) |
| Retrieval URL | `https://web.archive.org/web/20240327052019id_/https://inecnigeria.org/wp-content/uploads/2024/02/2023-GENERAL-ELECTION-REPORT-1.pdf` |
| Retrieval method | Wayback Machine raw archived copy (`id_`) of the official INEC path |
| Wayback snapshot | `20240327052019` |
| Wayback original URL | `https://inecnigeria.org/wp-content/uploads/2024/02/2023-GENERAL-ELECTION-REPORT-1.pdf` |
| Wayback CDX digest | `DN47VPPA26UDLTVTH4BNO6YLCQR2QZ3K` |
| Snapshot note | Listed snapshots share the same digest; earliest snapshot 2024-03-27 is consistent with February 2024 publication |
| Download timestamp (UTC) | `2026-12-21T11:55:39Z` |
| Original filename | `2023-GENERAL-ELECTION-REPORT-1.pdf` |
| File size | 17,422,886 bytes |
| SHA-256 | `a1cd4a5538861faa73427836bf82df4a6cd9c5ea326c88d4136a4e6c3d10cdb1` |
| PDF header / end marker | `%PDF-1.3` / `%%EOF` |
| Pages | 526 |
| PDF metadata creation date | `D:20240223104758Z00'00'` |
| PDF metadata creator tool | `Adobe InDesign 17.4` |
| Registered source ID | `inec_data_sources.id = 1` |
| Source verification | `verified` by user 1; election year 2023; publication date `2024-02-01` (month-normalized February 2024) |

### Original archive

The original PDF was preserved unaltered through `InecSourceArchive::store()` under
`storage/inec-archive/` (private runtime storage outside the public web root):

| Archived object | File | Size | SHA-256 |
| --- | --- | ---: | --- |
| Original official PDF | `storage/inec-archive/a1cd4a5538861faa73427836bf82df4a6cd9c5ea326c88d4136a4e6c3d10cdb1.pdf` | 17,422,886 bytes | `a1cd4a5538861faa73427836bf82df4a6cd9c5ea326c88d4136a4e6c3d10cdb1` |
| PDF provenance sidecar | `storage/inec-archive/a1cd4a5538861faa73427836bf82df4a6cd9c5ea326c88d4136a4e6c3d10cdb1.meta.json` | 3,629 bytes | — |
| Import JSON payload | `storage/inec-archive/67c2e3300929ce2205e55f018dc33a619f66cd67453ea64cc88dfa61ae824471.json` | 31,230 bytes | `67c2e3300929ce2205e55f018dc33a619f66cd67453ea64cc88dfa61ae824471` |
| Payload archive sidecar | `storage/inec-archive/67c2e3300929ce2205e55f018dc33a619f66cd67453ea64cc88dfa61ae824471.meta.json` | 488 bytes | — |

The sidecars record first-seen download/provenance metadata, table references and archive
paths. `storage/inec-archive/` is private runtime data and is ignored by Git; the archive
files remain present in the deployed VTS environment and are referenced in the live source
record's `metadata_json.archives` entry.

### Tables used

The report's List of Tables was inspected page by page. The actual registered-voter data is
published in Tables 8.8, 8.9 and 3.2 (Table 3.2 provides coverage indicators only). The
report's List of Tables contains a typographical "2032" in the Table 8.8 heading, while the
printed table heading on p. 112 reads "2019 and 2023 General Elections"; the extracted
2023 data and totals confirm the table is the 2019/2023 comparative table.

| Table | Title in report | Printed pages | PDF pages | Usage |
| --- | --- | --- | --- | --- |
| Table 8.8 | Comparative Analysis of State by State Consolidated and Validated Registered Voters for the 2019 and 2023 General Elections | 112–113 | 151–152 | 2019 and 2023 registered-voter totals for all 36 states + FCT and national total |
| Table 8.9 | Distribution of Consolidated and Validated Registered Voters by State and Gender for the 2023 General Election | 114–115 | 153–154 | 2023 male/female registered voters for all 36 states + FCT and national total |
| Table 3.2 | Comparison of Number of Registered Voters, Number of PUs, and Average Voter Per PU, 2019 & 2023 | 29–30 | 68–69 | Published polling-unit counts and averages stored only as geographical coverage indicators |

Tables 8.10 (occupation), 8.11 (age) and 8.12 (PWD/disability) are national-level
disaggregations not used for the geography import. Table 8.6 (CVR by state and gender) is an
earlier registration-exercise summary and was not substituted for the consolidated and
validated Tables 8.8/8.9. Table 8.13 (PVCs collected) was explicitly excluded.

## Extraction and verification (Phases 2–4)

Checks performed against the extracted PDF text and the structured import payload:

- 37 state/FCT rows extracted from Table 8.8 and 37 rows from Table 8.9.
- Each state/FCT Table 8.9 `male + female` equals its Table 8.8/8.9 2023 total: **37 of 37 match**.
- Table 8.8 2023 state/FCT sum = **93,469,008** = Table 8.8 national total.
- Table 8.9 male sum = **49,054,162**; female sum = **44,414,846**; gender total =
  **93,469,008** = national total.
- Table 3.2 state/FCT published PU sum = **176,846** = national published PU count;
  national published average = **529**.
- 2019 figures from Table 8.8 are preserved in the source snapshots/notes for provenance
  only; no 2019 rows were imported into the 2023 election-year records.

### Geography name resolution

Published state labels were mapped to existing VTS state IDs. Two labels differ from VTS
names and are recorded as explicit `inec_geo_mappings` rows with `mapping_status='renamed'`
and `source_id=1`:

| Source label | VTS geography | VTS state ID | VTS code |
| --- | --- | ---: | --- |
| `Akwa-Ibom` (Tables 8.8 and 3.2) / `Akwa Ibom` (Table 8.9) | Akwa Ibom | 3 | `AK` |
| `FCT` | FCT Abuja | 37 | `FC` |

Source labels, table S/N values and table/page citations are preserved in each record's
`notes`; no figure was altered during name resolution.

## Official import workflow (Phases 4–5)

A pre-import database backup was created at
`C:\Users\mirro\AppData\Local\Temp\opencode\vts_app_backup_pre_2023_import_20261221.sql`
(34,100,036 bytes). The import then proceeded through the existing VTS workflow:

1. Registered the official source through the real HTTP admin workflow; it started `pending`.
2. Attached the archived original PDF and provenance metadata via `InecSourceArchive`.
3. Submitted the structured JSON payload with 1 national row + 37 state/FCT rows
   (`schema: vts.inec.registered_voters.import/v1`); preview showed matched rows with
   reconciliation checks and warnings preserved, and no automatic approval.
4. Committed import ID 1: 38 total / 38 successful / 0 failed / 0 duplicates; all records
   initially remained `pending` by design.
5. Explicitly verified the source and all 38 rows after documentary review.

| Object | Live value |
| --- | --- |
| `inec_data_sources.id` | 1 — *Report of the 2023 General Election*, 2023, verified |
| `imports.id` | 1 — `type='inec_voter_stats'`, `data_source='Report of the 2023 General Election'`, `status='completed'` |
| Import counts | total 38, successful 38, failed 0, duplicates 0 |
| `imports.source_file` | `NULL` (structured JSON payload archive referenced in source metadata) |
| `inec_geo_mappings` | 2 rows: `Akwa-Ibom → Akwa Ibom` (id 3) and `FCT → FCT Abuja` (id 37), both `renamed` |
| Import report | 38 rows, 1 page (`per_page=100`) |
| Completed at | 2026-12-21 13:17:46 |

### Record counts

| Metric | Count |
| --- | ---: |
| Imported records | 38 |
| Verified records | 38 |
| Pending records | 0 |
| Rejected records | 0 |
| Duplicates | 0 |
| Missing-geography rows | 0 |
| National records | 1 |
| State records (36 states) | 36 |
| FCT records | 1 |
| LGA records | 0 |
| Ward records | 0 |
| Polling-unit records | 0 |

All 38 verified records are current (`is_current=1`), carry `source_id=1`,
`verification_status='verified'`, `election_year=2023`, gender/PU coverage indicators, and
per-record notes citing Table 8.8, Table 8.9 and Table 3.2 S/N and printed page ranges.

## Reconciliation (Phase 5)

Live reconciliation endpoint result for 2023: **`status = reconciled`**. Reconciliation is
earned by a verified national record plus all 37 verified matching state/FCT records; a
verified polling-unit rollup is not required for the state/national reconciliation status.
The national aggregate basis is `national_level_record`, not an inferred rollup.

### National reconciliation

| Check | Value | Result |
| --- | ---: | --- |
| National official total | 93,469,008 | Verified |
| Sum of 36 states + FCT | 93,469,008 | Matches |
| Difference from national | 0 | Reconciled |
| National state/FCT records | 37 of 37 | Complete |
| Missing states/FCT | 0 | None |
| Duplicated states/FCT | 0 | None |
| Conflicts (state record vs PU rollup) | 0 | None |
| State/FCT gender mismatches | 0 | None |
| Missing state gender breakdowns | 0 | None |
| FCT total | 1,570,307 | Verified |
| National aggregate status | `verified` | Official record |
| National aggregate basis | `national_level_record` | No lower-level inference |

The state-by-state vs PU-rollup comparison reports `states_matched=0` and `state_only=37`
because no verified polling-unit records exist yet; this is expected for the lower-level
pending state and does not affect the national/state total or gender reconciliation.

### Gender reconciliation

| Check | Male | Female | Total | Difference |
| --- | ---: | ---: | ---: | ---: |
| National Table 8.9 total | 49,054,162 | 44,414,846 | 93,469,008 | 0 |
| Sum of 37 state/FCT records | 49,054,162 | 44,414,846 | 93,469,008 | 0 |
| Table 8.8 national total | — | — | 93,469,008 | 0 |

- `national_gender_matches = true`; `national_gender_difference = 0`.
- `state_gender_totals_match_national = true`.
- `state_gender_mismatches = []`; `states_gender_missing = []`; all 37 state/FCT rows have
  `male + female = registered_voters`.
- `gender_reconciliation.states_with_gender = 37` / `states_expected = 37`.

### Polling-unit coverage indicator

| Check | Value |
| --- | ---: |
| Published polling units (Table 3.2) | 176,846 |
| VTS `polling_units` table count | 175,673 |
| Difference | 1,173 |

This is a **geographical coverage indicator**, never a voter count. The difference should be
investigated against the official polling-unit register in a separate geography maintenance
task; it does not alter the verified registered-voter totals or reconciliation.

### State-by-state reconciliation (all 36 states + FCT)

Source labels are shown where Tables 8.8/8.9/3.2 differ (`Akwa-Ibom`, `Akwa Ibom`,
`Akwa-Ibom`). Every row reconciles: Table 8.8 = Table 8.9 total = male + female, and
Table 8.8 = Table 3.2 2023 registered voters.

| S/N | Published label (T8.8 / T8.9 / T3.2) | VTS geography | 2019 voters (T8.8) | 2023 voters (T8.8) | Male (T8.9) | Female (T8.9) | Male + female | Published PUs (T3.2) | Avg/PU (T3.2) | Reconciliation |
| ---: | --- | --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | --- |
| 1 | Abia / Abia / Abia | Abia | 1,932,892 | 2,120,808 | 1,063,424 | 1,057,384 | 2,120,808 | 4,062 | 522 | OK |
| 2 | Adamawa / Adamawa / Adamawa | Adamawa | 1,973,083 | 2,196,566 | 1,193,883 | 1,002,683 | 2,196,566 | 4,104 | 535 | OK |
| 3 | Akwa-Ibom / Akwa Ibom / Akwa-Ibom | Akwa Ibom | 2,119,727 | 2,357,418 | 1,223,875 | 1,133,543 | 2,357,418 | 4,353 | 542 | OK |
| 4 | Anambra / Anambra / Anambra | Anambra | 2,447,996 | 2,656,437 | 1,311,803 | 1,344,634 | 2,656,437 | 5,720 | 464 | OK |
| 5 | Bauchi / Bauchi / Bauchi | Bauchi | 2,462,843 | 2,749,268 | 1,567,508 | 1,181,760 | 2,749,268 | 5,423 | 507 | OK |
| 6 | Bayelsa / Bayelsa / Bayelsa | Bayelsa | 923,182 | 1,056,862 | 566,095 | 490,767 | 1,056,862 | 2,244 | 471 | OK |
| 7 | Benue / Benue / Benue | Benue | 2,480,131 | 2,777,727 | 1,451,626 | 1,326,101 | 2,777,727 | 5,102 | 544 | OK |
| 8 | Borno / Borno / Borno | Borno | 2,315,956 | 2,513,281 | 1,442,711 | 1,070,570 | 2,513,281 | 5,071 | 496 | OK |
| 9 | Cross River / Cross River / Cross River | Cross River | 1,527,289 | 1,766,466 | 894,623 | 871,843 | 1,766,466 | 3,281 | 538 | OK |
| 10 | Delta / Delta / Delta | Delta | 2,845,274 | 3,221,697 | 1,637,122 | 1,584,575 | 3,221,697 | 5,863 | 549 | OK |
| 11 | Ebonyi / Ebonyi / Ebonyi | Ebonyi | 1,459,933 | 1,597,646 | 722,805 | 874,841 | 1,597,646 | 2,946 | 542 | OK |
| 12 | Edo / Edo / Edo | Edo | 2,210,534 | 2,501,081 | 1,303,228 | 1,197,853 | 2,501,081 | 4,519 | 553 | OK |
| 13 | Ekiti / Ekiti / Ekiti | Ekiti | 909,967 | 987,647 | 485,396 | 502,251 | 987,647 | 2,445 | 404 | OK |
| 14 | Enugu / Enugu / Enugu | Enugu | 1,944,016 | 2,112,793 | 973,043 | 1,139,750 | 2,112,793 | 4,145 | 510 | OK |
| 15 | Gombe / Gombe / Gombe | Gombe | 1,394,393 | 1,575,794 | 905,986 | 669,808 | 1,575,794 | 2,988 | 527 | OK |
| 16 | Imo / Imo / Imo | Imo | 2,272,293 | 2,419,922 | 1,199,263 | 1,220,659 | 2,419,922 | 4,758 | 509 | OK |
| 17 | Jigawa / Jigawa / Jigawa | Jigawa | 2,111,106 | 2,351,298 | 1,209,490 | 1,141,808 | 2,351,298 | 4,522 | 520 | OK |
| 18 | Kaduna / Kaduna / Kaduna | Kaduna | 3,932,492 | 4,335,208 | 2,334,305 | 2,000,903 | 4,335,208 | 8,012 | 541 | OK |
| 19 | Kano / Kano / Kano | Kano | 5,457,747 | 5,921,370 | 3,292,291 | 2,629,079 | 5,921,370 | 11,222 | 528 | OK |
| 20 | Katsina / Katsina / Katsina | Katsina | 3,230,230 | 3,516,719 | 1,787,364 | 1,729,355 | 3,516,719 | 6,652 | 529 | OK |
| 21 | Kebbi / Kebbi / Kebbi | Kebbi | 1,806,231 | 2,032,041 | 1,096,449 | 935,592 | 2,032,041 | 3,743 | 543 | OK |
| 22 | Kogi / Kogi / Kogi | Kogi | 1,646,350 | 1,932,654 | 953,941 | 978,713 | 1,932,654 | 3,508 | 551 | OK |
| 23 | Kwara / Kwara / Kwara | Kwara | 1,406,457 | 1,695,927 | 875,755 | 820,172 | 1,695,927 | 2,887 | 587 | OK |
| 24 | Lagos / Lagos / Lagos | Lagos | 6,570,291 | 7,060,195 | 3,803,396 | 3,256,799 | 7,060,195 | 13,325 | 530 | OK |
| 25 | Nasarawa / Nasarawa / Nasarawa | Nasarawa | 1,617,786 | 1,899,244 | 983,286 | 915,958 | 1,899,244 | 3,256 | 583 | OK |
| 26 | Niger / Niger / Niger | Niger | 2,390,035 | 2,698,344 | 1,546,159 | 1,152,185 | 2,698,344 | 4,950 | 545 | OK |
| 27 | Ogun / Ogun / Ogun | Ogun | 2,375,003 | 2,688,305 | 1,322,508 | 1,365,797 | 2,688,305 | 5,042 | 533 | OK |
| 28 | Ondo / Ondo / Ondo | Ondo | 1,822,346 | 1,991,344 | 1,006,097 | 985,247 | 1,991,344 | 3,933 | 506 | OK |
| 29 | Osun / Osun / Osun | Osun | 1,680,498 | 1,954,800 | 923,438 | 1,031,362 | 1,954,800 | 3,763 | 519 | OK |
| 30 | Oyo / Oyo / Oyo | Oyo | 2,934,107 | 3,276,675 | 1,619,863 | 1,656,812 | 3,276,675 | 6,390 | 513 | OK |
| 31 | Plateau / Plateau / Plateau | Plateau | 2,480,455 | 2,789,528 | 1,403,066 | 1,386,462 | 2,789,528 | 4,989 | 559 | OK |
| 32 | Rivers / Rivers / Rivers | Rivers | 3,215,273 | 3,537,190 | 1,885,293 | 1,651,897 | 3,537,190 | 6,866 | 515 | OK |
| 33 | Sokoto / Sokoto / Sokoto | Sokoto | 1,903,166 | 2,172,056 | 1,216,817 | 955,239 | 2,172,056 | 3,991 | 544 | OK |
| 34 | Taraba / Taraba / Taraba | Taraba | 1,777,105 | 2,022,374 | 1,093,949 | 928,425 | 2,022,374 | 3,597 | 562 | OK |
| 35 | Yobe / Yobe / Yobe | Yobe | 1,365,913 | 1,485,146 | 886,423 | 598,723 | 1,485,146 | 2,823 | 526 | OK |
| 36 | Zamfara / Zamfara / Zamfara | Zamfara | 1,717,128 | 1,926,870 | 1,014,919 | 911,951 | 1,926,870 | 3,529 | 546 | OK |
| 37 | FCT / FCT / FCT | FCT Abuja | 1,344,856 | 1,570,307 | 856,962 | 713,345 | 1,570,307 | 2,822 | 556 | OK |
| — | **Total** | **Nigeria** | **84,004,084** | **93,469,008** | **49,054,162** | **44,414,846** | **93,469,008** | **176,846** | **529** | **Reconciled** |

## Web, API, export and mobile integration

Validated against the live `vts_app` database through `validate_live_inec.py` after import
and verification:

- **Web dashboard:** `/geography` and `/geography/inec-stats` render the verified 2023
  source, national total 93,469,008, male/female totals, 37/37 states/FCT, FCT total
  1,570,307, published PU indicator 176,846 (VTS 175,673, difference 1,173), reconciliation
  status and the explicit lower-level pending/no-data state.
- **API:** `/api/geography/inec/years` returns `[2023]`; national API returns verified
  93,469,008 with `basis=national_level_record`, gender figures, published PU indicator,
  source and verification status; state APIs return verified records for all 37 geographies;
  LGA/ward/PU APIs return `no_data` / `null` rather than derived figures.
- **Mobile bootstrap:** `/api/mobile/geography/bootstrap` returns all 37 states for 2023;
  the Expo `app/geography.tsx` screen displays the national total, gender breakdown, source,
  verification badge and PU coverage indicator, and shows lower levels as unavailable.
- **Export:** CSV export returns 39 non-empty lines (header + 38 verified records). XLSX
  round-trip remains covered by tests.
- **Import report:** 38 successful rows, 0 failures, 0 duplicates; per-row notes retain
  table/page citations and the two explicit rename mappings.

## Phase 6 — lower-level official data investigation

Phase 6 searched the official report, its annexures/directories and separate official INEC
publications for 2023 LGA/ward/polling-unit registered-voter totals. This investigation is
kept separate from the confirmed national/state import; **nothing from Phase 6 was imported**
and no lower-level figures were generated.

### 6.1 Official Report of the 2023 General Election

Full 526-page PDF text, List of Tables, List of Figures, List of Annexures and state
chapters were examined:

- **Chapter 3 / Tables 3.2–3.4:** Table 3.2 gives state/FCT registered-voter totals, PU
  counts and averages only. Tables 3.3/3.4 classify polling units by registered-voter
  clusters at state level; they do not publish per-LGA/ward/PU registered-voter totals.
- **Chapter 8 / Tables 8.6–8.13:** Tables 8.8/8.9 are state/FCT and national aggregates;
  Tables 8.10–8.12 are national occupation/age/disability breakdowns; Table 8.13 is PVC
  collection (excluded). No LGA/ward/PU registered-voter table is present.
- **Chapter 12 / Tables 12.1–12.7 and state office reports:** Tables 12.1–12.7 are
  zone/state delimitation summaries (LGAs, registration areas, PUs, state registered-voter
  and PVC counts). The 37 state-office narratives repeat state-level totals and counts of
  LGAs/RAs/PUs; they do not tabulate registered voters by LGA, ward or PU.
- **Annexures 1–7:** transportation matrix and election results/candidate/result
  illustrations (presidential, governorship, senatorial, federal and state constituencies),
  not registered-voter denominators.

**Outcome:** no 2023 LGA, ward or polling-unit registered-voter total table exists in the
official report.

### 6.2 Live INEC Resources catalogue, directories and separate publications

The live official INEC site (`https://www.inecnigeria.org/resources/`, 2026-12-21) lists
293 resources across 25 pages and 12 categories. The complete embedded resource metadata in
the site bundle was inspected for registered-voter/statistics/delimitation/distribution
publications. Relevant candidates retrieved and checked:

| Official INEC resource | Retrieval / facts | Lower-level registered-voter content |
| --- | --- | --- |
| Registration Area Centres (RACs) directories — national master `PVC-Collection-centers-for-Ward-level-1.pdf` (312 pp, 5,676,770 bytes, SHA-256 `1e90e71f05de94eb7b64bade851bab85882cceb4a585015ba65b24032800b4c5`) and state sample `ABIA.pdf` (58,009 bytes, SHA-256 `786ebd3f9a364f7bd82d0149bbc0103addf0269190fb3f48c7d80434bb0e72c2`), `FCT.pdf` (227,487 bytes, SHA-256 `379cc9f1c7152f2040ab3567bac8e33aab727112a2993a7881450a83c4ff70f1`) | Live `https://www.inecnigeria.org/resources/rac` and `/documents/resources/rac/...`; full extracted text checked | Lists State / LGA / RA (ward) / PVC collection centres/locations for 2023 collection. Zero occurrences of registered-voter figures or totals; no registered-voter dataset |
| `National-Distribution-of-PU-in-Nigeria.pdf` (3 pp, 8,088,638 bytes, SHA-256 `c96fd2db7ae582f6b84ec020e2c220808f782d3b40849521a56381ea8174d9d2`) | Live `/documents/resources/downloads/National-Distribution-of-PU-in-Nigeria.pdf`; full extracted text checked | State-level PU counts only: 119,974 prior PU/voting points, 56,872 converted, 176,846 new PUs; zero registered-voter figures |
| `The-State-of-Voter-Access-to-PUs-in-Nigeria_mini.pdf` — Discussion Paper No. 1/2021 (54 pp, 11,219,416 bytes, SHA-256 `2a6c74e1ffa110496da18f0b715486aa83692d0113627cc4dfbd00e9b194c782`) | Live `/documents/resources/downloads/...`; full extracted text checked | 2021 discussion paper using historical 1999–2019 national aggregates, state/LGA requests for new PUs and map illustrations. No 2023 LGA/ward/PU registered-voter totals; "2023" appears only as forward-looking electoral cycle context |
| `REPORT-OF-THE-2019-GENERAL-ELECTION.pdf` | Listed in live Resources downloads | 2019 general-election report, not 2023; not used as 2023 data |
| `cvr.inecnigeria.org/pu` polling-unit locator | Live CVR portal; locator form and help only | Interactive lookup of polling-unit locations; no bulk registered-voter dataset or per-LGA/ward/PU counts exposed |
| INEC PVC statistics / Table 8.13 | Previously identified official PVC collection page/report table | PVC collection figures are explicitly excluded from registered-voter totals and were not copied |

The official 2023 *Report of the 2023 General Election* itself is not listed in the current
live Resources catalogue; it was recovered as documented above. No separate official INEC
publication, annexure or directory was found containing 2023 LGA/ward/polling-unit
registered-voter totals.

### 6.3 Conclusion and coverage

| Level | Official 2023 records verified | Official coverage | Status |
| --- | ---: | --- | --- |
| National | 1 | 1 of 1 | Verified and active |
| State (36) | 36 | 36 of 36 | Verified and active |
| FCT | 1 | 1 of 1 | Verified and active |
| LGA | 0 | 0 of 777 VTS LGAs | Pending — no official 2023 dataset located |
| Ward / Registration Area | 0 | 0 of 8,764 VTS wards | Pending — no official 2023 dataset located |
| Polling unit | 0 | 0 of 175,673 VTS polling units | Pending — no official 2023 dataset located |

Published polling units (176,846) are an official state-level coverage indicator only. VTS
must not divide state totals across LGAs/wards/PUs or infer lower-level values. Lower-level
acquisition remains a separate task requiring an official INEC-published dataset and the same
archive → source registration → preview → commit → reviewer verification workflow.

## Software readiness

All work reuses the existing VTS INEC architecture; no duplicate INEC tables or redundant
migrations were added beyond `0005_inec_national_metadata`:

- `national` is a supported geography level for import, aggregation, API and export.
- A verified national-level record takes precedence as the official national aggregate;
  subnational figures are never inferred from it.
- Migration `0005_inec_national_metadata` adds separate columns for male, female, official
  average and published polling-unit count. `published_polling_units` is a coverage
  indicator, never a voter count.
- Import preview validates male + female against the national total, preserves row
  table/page notes and reports discrepancy/duplicate checks before commit.
- Reconciliation covers national total, gender totals, state/FCT sum vs national,
  state-by-state gender matches, missing/duplicate states, duplicates, conflicts and
  polling-unit coverage differences without changing figures; discrepancies stop automatic
  approval/reconciliation.
- The source archive (`storage/inec-archive/`, SHA-256 keyed, non-public) stores the
  original PDF, sidecar provenance and JSON payload; existing checksum files are never
  overwritten.
- Web dashboard, national/state APIs, CSV/XLSX export and mobile read-only summary display
  the verified national/state/gender fields and lower-level pending state.

## Migration, rollback and operations

### Database migration

Migration `0005_inec_national_metadata` was applied to `vts_app` in batch 4 on 2026-12-21
12:37:54 after a full backup:

`C:\Users\mirro\AppData\Local\Temp\opencode\vts_app_backup_pre_0005_20261221_123743.sql`
(17,047,703 bytes)

A dry-run on `vts_app` and `vts_test` reports **Nothing to migrate.** Fresh installs get the
columns from `database/17_inec_voter_statistics.sql`; the migration is idempotent for
existing schemas. The migration ledger contains `0001`–`0005`.

### Import rollback

If the 2023 import must be undone, use **Rollback** on import ID 1 in Geography → INEC
Voter Stats. Rollback removes that import's 38 rows, restores any superseded records, keeps
the archived source document and sidecars, and refuses where a later import has superseded
it. Do not delete the archive files to roll back data.

### Operational notes

- Data are official **registered-voter** aggregates only; coverage percentage is **VTS
  record coverage vs official INEC registered voters** (currently 0% at lower levels because
  no PU-level records exist), never turnout, support, votes or participation.
- Table 3.2 averages are stored as official published indicators (integers as printed);
  they are not recalculated or used to derive lower-level figures.
- The live official `wp1` URL remains unreachable; provenance is documented in the source
  metadata and archive sidecar. Any future re-verification should compare the archived
  SHA-256 and Wayback snapshot.
- `storage/inec-archive/` is private runtime storage (Git-ignored); ensure deployments back
  up `storage/inec-archive/` together with the database.

## Validation

Final checks performed on 2026-12-21:

| Check | Result |
| --- | --- |
| PHP syntax (`php -l`) on modified PHP files | Pass — no syntax errors |
| Full PHPUnit suite (`php tests/run.php`) | **OK (90 tests, 356 assertions)** |
| TypeScript (`npx --yes -p typescript@5.9.3 tsc --noEmit -p tsconfig.json`) | Exit 0 |
| Migration dry-run (`vts_app` and `vts_test`) | `Nothing to migrate.`; ledger includes `0005_inec_national_metadata` |
| Live migration metadata check | Batch 4 applied 2026-12-21 12:37:54; second run nothing to migrate |
| Live validation (`validate_live_inec.py`) | `LOGIN OK`, source/PDF archive OK, 38 verified records, 39 export lines, web pages OK, `LIVE VALIDATION OK` |
| Test schema | Rebuilt with 49 tables; migration `0005` asserted by `MigrationTest` |
| Non-blocking warning | Existing `session_regenerate_id()` warning in `app/core/Auth.php:115` during PHPUnit output; unrelated |

## Production activation checklist

- [x] Official PDF recovered unmodified with filename, size, timestamp and SHA-256 recorded.
- [x] Original PDF and provenance archived under `storage/inec-archive/`.
- [x] Source registered with official URL, table/page references and publication date.
- [x] Tables 8.8, 8.9 and 3.2 reviewed; national total, gender, published PU count and
      averages verified.
- [x] Male + female reconciled to national total; all 37 state/FCT rows internally reconciled.
- [x] Polling-unit count stored only as a coverage indicator.
- [x] State/FCT breakdown imported separately through preview/commit and explicitly verified.
- [x] National/state totals reconciled with zero difference; no missing/duplicate states.
- [x] PVC collection figures excluded; no lower-level figures inferred.
- [x] Web dashboard, APIs, CSV export and mobile summary verified against live `vts_app`.
- [x] Full tests, PHP syntax, TypeScript and migration checks passed.
- [ ] LGA/ward/polling-unit registered-voter datasets acquired independently and verified
      (0 of 777 LGAs, 0 of 8,764 wards, 0 of 175,673 polling units).

## Final import report (machine-readable)

```json
{
  "schema": "vts.inec.registered_voters.report/v1",
  "report_version": "VTS-INEC.2.2",
  "generated_at": "2026-12-21",
  "election": {
    "reference": "2023 Nigerian General Election",
    "year": 2023,
    "data_category": "official_registered_voter_statistics"
  },
  "classification": "PARTIALLY COMPLETE — OFFICIAL NATIONAL AND STATE DATA VERIFIED; LOWER GEOGRAPHICAL LEVELS PENDING.",
  "verification_summary": {
    "national_verified": true,
    "state_level_verified": true,
    "fct_verified": true,
    "gender_verified": true,
    "national_state_reconciled": true,
    "lga_verified": false,
    "ward_verified": false,
    "polling_unit_verified": false,
    "lower_levels_pending": true
  },
  "source": {
    "title": "Report of the 2023 General Election",
    "publisher": "Independent National Electoral Commission (INEC)",
    "publication": "February 2024",
    "publication_date_normalized": "2024-02-01",
    "primary_source_url": "https://wp1.inecnigeria.org/wp-content/uploads/2024/02/2023-GENERAL-ELECTION-REPORT-1.pdf",
    "primary_host_status_on_2026_12_21": "NXDOMAIN",
    "retrieval_url": "https://web.archive.org/web/20240327052019id_/https://inecnigeria.org/wp-content/uploads/2024/02/2023-GENERAL-ELECTION-REPORT-1.pdf",
    "wayback_snapshot": "20240327052019",
    "wayback_cdx_digest": "DN47VPPA26UDLTVTH4BNO6YLCQR2QZ3K",
    "downloaded_at_utc": "2026-12-21T11:55:39Z",
    "original_filename": "2023-GENERAL-ELECTION-REPORT-1.pdf",
    "size_bytes": 17422886,
    "sha256": "a1cd4a5538861faa73427836bf82df4a6cd9c5ea326c88d4136a4e6c3d10cdb1",
    "pdf_header": "%PDF-1.3",
    "pdf_eof_marker": "%%EOF",
    "pdf_pages": 526,
    "pdf_metadata_creation_date": "D:20240223104758Z00'00'",
    "pdf_metadata_creator_tool": "Adobe InDesign 17.4",
    "archived": true,
    "archive_pdf": "storage/inec-archive/a1cd4a5538861faa73427836bf82df4a6cd9c5ea326c88d4136a4e6c3d10cdb1.pdf",
    "archive_pdf_meta": "storage/inec-archive/a1cd4a5538861faa73427836bf82df4a6cd9c5ea326c88d4136a4e6c3d10cdb1.meta.json",
    "archive_json_sha256": "67c2e3300929ce2205e55f018dc33a619f66cd67453ea64cc88dfa61ae824471",
    "archive_json_size_bytes": 31230,
    "live_source_id": 1,
    "source_verification_status": "verified"
  },
  "tables": {
    "8.8": {
      "title": "Comparative Analysis of State by State Consolidated and Validated Registered Voters for the 2019 and 2023 General Elections",
      "printed_pages": "112-113",
      "pdf_pages": [151, 152],
      "rows": 37
    },
    "8.9": {
      "title": "Distribution of Consolidated and Validated Registered Voters by State and Gender for the 2023 General Election",
      "printed_pages": "114-115",
      "pdf_pages": [153, 154],
      "rows": 37
    },
    "3.2": {
      "title": "Comparison of Number of Registered Voters, Number of PUs, and Average Voter Per PU, 2019 & 2023",
      "printed_pages": "29-30",
      "pdf_pages": [68, 69],
      "rows": 37,
      "usage": "coverage indicators only; never voter counts"
    }
  },
  "figure_verification": {
    "registered_voters": {"value": 93469008, "verified": true, "source": "Table 8.8 Total (printed p. 113)"},
    "male_registered_voters": {"value": 49054162, "verified": true, "source": "Table 8.9 Total (printed p. 115)"},
    "female_registered_voters": {"value": 44414846, "verified": true, "source": "Table 8.9 Total (printed p. 115)"},
    "published_polling_units": {"value": 176846, "verified": true, "source": "Table 3.2 Total (printed p. 30)", "usage": "coverage indicator only"},
    "average_registered_voters_per_polling_unit": {"value": 529, "verified": true, "source": "Table 3.2 Total (printed p. 30)"},
    "male_plus_female": 93469008,
    "male_plus_female_equals_national": true,
    "state_rows_internally_reconciled": 37,
    "state_rows_expected": 37,
    "state_sum_equals_national": true,
    "gender_state_sums_equal_national": true,
    "published_pu_state_sum_equals_national": true
  },
  "import": {
    "live_import_id": 1,
    "type": "inec_voter_stats",
    "status": "completed",
    "schema": "vts.inec.registered_voters.import/v1",
    "received": 38,
    "successful": 38,
    "failed": 0,
    "duplicates": 0,
    "national_rows": 1,
    "state_rows": 37,
    "fct_rows": 1,
    "all_rows_initially_pending": true,
    "explicit_reviewer_verification_performed": true,
    "live_mappings": [
      {"source_label": "Akwa-Ibom", "vts_geography": "Akwa Ibom", "state_id": 3, "mapping_status": "renamed"},
      {"source_label": "FCT", "vts_geography": "FCT Abuja", "state_id": 37, "mapping_status": "renamed"}
    ],
    "pvc_collection_imported": false,
    "inferred_subnational_figures": false
  },
  "coverage": {
    "national_records": 1,
    "state_records": 36,
    "fct_records": 1,
    "lga_records": 0,
    "ward_records": 0,
    "polling_unit_records": 0,
    "national_registered_voters": 93469008,
    "national_male": 49054162,
    "national_female": 44414846,
    "fct_total": 1570307,
    "vts_geography_totals": {
      "states_and_fct": 37,
      "lgas": 777,
      "wards": 8764,
      "polling_units": 175673
    },
    "official_coverage": {
      "national": "1/1",
      "state_fct": "37/37",
      "lga": "0/777",
      "ward": "0/8764",
      "polling_unit": "0/175673"
    }
  },
  "quality": {
    "imported": 38,
    "verified": 38,
    "pending": 0,
    "rejected": 0,
    "duplicates": 0,
    "missing_geography": 0,
    "missing_states": 0,
    "duplicated_states": 0,
    "state_gender_mismatches": 0
  },
  "reconciliation": {
    "status": "reconciled",
    "national_basis": "national_level_record",
    "national_total": 93469008,
    "sum_of_states_and_fct": 93469008,
    "difference_from_national": 0,
    "national_gender_male": 49054162,
    "national_gender_female": 44414846,
    "national_gender_total": 93469008,
    "national_gender_difference": 0,
    "state_gender_male_total": 49054162,
    "state_gender_female_total": 44414846,
    "state_gender_totals_match_national": true,
    "state_gender_mismatches": [],
    "states_gender_missing": [],
    "missing_states": [],
    "duplicated_states": [],
    "conflicts": [],
    "published_polling_units": 176846,
    "vts_polling_units": 175673,
    "polling_unit_coverage_difference": 1173,
    "state_vs_pu_rollup": {
      "states_matched": 0,
      "state_only": 37,
      "polling_unit_only": 0,
      "reason": "No verified polling-unit registered-voter records exist; lower levels pending"
    }
  },
  "phase6_lower_level_investigation": {
    "independent_of_confirmed_import": true,
    "lower_level_rows_imported": 0,
    "official_report_checked": true,
    "official_report_finding": "No 2023 LGA/ward/PU registered-voter totals; state/national tables, zone/state delimitation summaries and election-result annexures only",
    "resources_catalogue_checked": true,
    "resources_catalogue_entries": 293,
    "official_resources_reviewed": [
      "Registration Area Centres (RAC) directories (ward-level PVC collection centre locations only; no voter totals)",
      "National Distribution of PU in Nigeria (state PU counts only)",
      "The State of Voter Access to Polling Units in Nigeria, Discussion Paper 1/2021 (historical/2019 aggregates and 2020 PU requests; no 2023 lower-level voter totals)",
      "INEC CVR polling-unit locator (interactive location lookup only)"
    ],
    "separate_official_2023_lower_level_dataset_found": false,
    "lga_status": "pending — no official 2023 dataset located",
    "ward_status": "pending — no official 2023 dataset located",
    "polling_unit_status": "pending — no official 2023 dataset located"
  },
  "software": {
    "existing_architecture_reused": true,
    "national_level_supported": true,
    "migration": "0005_inec_national_metadata",
    "migration_applied_to_vts_app": true,
    "migration_batch": 4,
    "published_polling_units_is_separate_indicator": true,
    "source_archive_sha256_keyed": true,
    "archive_directory_git_ignored": true,
    "import_formats": ["csv", "xlsx", "json", "structured_json"],
    "export_formats": ["csv", "xlsx"],
    "verified_only_public_api": true,
    "rollback_supported": true,
    "web_dashboard_integrated": true,
    "mobile_integrated": true
  },
  "validation": {
    "php_syntax": "pass",
    "php_tests": "OK (90 tests, 356 assertions)",
    "typescript": "tsc --noEmit exit 0",
    "migration_check": "vts_app and vts_test dry-run: Nothing to migrate.; live ledger 0001-0005",
    "live_validation": "LIVE VALIDATION OK; source 1, import 1, 38 verified rows, export 39 lines, web pages OK",
    "non_blocking_warning": "session_regenerate_id() in app/core/Auth.php:115 during existing auth tests"
  },
  "remaining_requirements": [
    "Official INEC 2023 LGA registered-voter dataset (0/777 verified)",
    "Official INEC 2023 ward/registration-area registered-voter dataset (0/8,764 verified)",
    "Official INEC 2023 polling-unit registered-voter dataset (0/175,673 verified)",
    "Investigate the 1,173 polling-unit coverage difference between published 176,846 and VTS 175,673 as a geography maintenance task",
    "Re-verify archived source checksum if the primary wp1 host is restored"
  ]
}
```

## VTS-INEC.3 update (2023 historical geography)

**Classification (geography): C - PARTIALLY COMPLETE (geographical structure verified; lower-level voter statistics unavailable).**

- Official 2023 geography register reconstructed from `database/inec/inec_polling_units.csv` (SHA-256 `02dc816349ad3d0f8aa8d66e6db3b444640f7fab9494aa65544e194056a72ef6`, 30,922,210 bytes): 176,846 PUs / 8,809 wards / 774 LGAs / 37 states+FCT. Per-state PU counts match INEC 2023 report Table 3.2 exactly (coverage indicator only).
- Historical geography is stored separately (`inec_geo_versions/inec_geo_units/inec_geo_unit_mappings`, migration `0006_inec_historical_geography.sql`). Live VTS geography was not changed (175,673 PUs remain).
- Mapping outcome: 175,673 official PU codes match live VTS exactly; 1,173 official codes missing from live VTS (Plateau 1,032; Zamfara 126; Yobe 5; Bauchi 4; Kebbi 4; Sokoto 2); 0 VTS-only PU codes. 3 VTS-only empty LGAs identified (Oyo/Iwo id 16, Kano/Nassarawa id 18, Rivers/Obio-Akpor id 22). Ambiguous mappings require manual approval.
- No official 2023 LGA/ward/polling-unit registered-voter totals were located. No lower-level voter figures were fabricated or derived. See `docs/modernization/inec-2023-historical-geography.md` and `docs/modernization/inec-2023-historical-geography-report.json`.

## Related documentation

- `docs/modernization/inec-voter-statistics.md` — module architecture, schema, APIs and
  operating rules.
- `docs/modernization/inec-voter-statistics-report.md` — implementation and validation
  report for the Geography & INEC Registered Voters Statistics module.
