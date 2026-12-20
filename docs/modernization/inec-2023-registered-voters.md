# VTS-INEC.2 — 2023 General Election Registered Voters

**Election reference:** 2023 Nigerian General Election  
**Election year:** 2023  
**Data category:** Official registered-voter statistics (aggregate only)  
**Report date:** 2026-12-20

## Production readiness

**BLOCKED — OFFICIAL DATA SOURCE OR VERIFICATION REQUIREMENT NOT SATISFIED**

The VTS software integration is implemented and tested, but no official INEC 2023
registered-voter dataset was acquired or verified in this environment. No figure was
fabricated, inferred, or substituted from a third party. Nothing was imported into
`vts_app`.

## Official sources discovered

**Official 2023 registered-voter dataset acquired: none.**

The following official INEC pages were actually retrieved and checked:

| URL | Result |
| --- | --- |
| `https://www.inecnigeria.org/` | Official portal reachable; homepage navigation exposes no 2023 registered-voter dataset. |
| `https://www.inecnigeria.org/resources` | Resources & Document Hub reachable; the visible catalogue (nomination forms and related documents) showed no 2023 registered-voter dataset. Only 12 of 293 resources are rendered server-side, and no dataset was found. |
| `https://www.inecnigeria.org/statistics/pvc` | Official **PVC collection** statistics page. It publishes Permanent Voter Card collection breakdowns, which are explicitly **not** registered-voter totals and were therefore not used. |
| `https://www.inecnigeria.org/voters/education` | Voter education/procedure documents; no registered-voter dataset. |
| `https://inecnews.com/?s=93%2C469%2C008` | INEC newspaper search for the commonly reported national figure returned **0 results**. |
| `https://inecnews.com/?s=registered+voters+2023` | INEC newspaper search returned general articles, not an official dataset. |

Web search was unavailable in this environment (HTTP 402), and the INEC site search is
client-side. No URL was guessed or invented, and no inaccessible file is claimed as
downloaded.

### National benchmark

The figure **93,469,008** is commonly reported as INEC's 2023 national registered-voter
total. It was **not** verified against an official INEC publication here. It is therefore
**not** stored as official data and is **not** used as a confirmed benchmark. VTS only
accepts it as a caller-supplied benchmark and labels it as unverified until an official
source is registered and verified.

## Dataset publication details and archived files

| Field | Value |
| --- | --- |
| Source title | Not available |
| Publishing organization | Independent National Electoral Commission (INEC) |
| Original source URL | Not available |
| Publication date | Not available |
| Date retrieved | Not applicable |
| File format | Not applicable |
| Original filename | Not applicable |
| Geographical coverage | Not available |
| Granularity | Not available |
| SHA-256 checksum | Not available |

No original file was downloaded, so there is nothing to archive or checksum for 2023.
The archive mechanism is implemented and tested: uploads are stored under
`storage/inec-archive/` (outside the public document root), keyed by SHA-256, and an
existing checksum-named file is never overwritten.

## Extraction methodology

Implemented in the existing VTS import stack:

- CSV via `CsvService::parse()`.
- XLSX via `CsvService::parseXlsx()` (PHP `ZipArchive` + `DOMDocument`, first worksheet,
  shared/inline strings and cached formula values, 20 MB / 10,000 row caps).
- JSON via `CsvService::parseJson()` (array or `{"rows":[...]}`).
- Structured JSON paste through the admin preview form.
- Legacy binary `.xls` is rejected with export instructions; text-based PDF and OCR
  extraction are not available in this environment (`pdftotext`, `pdftoppm` and
  `tesseract` are absent). These remain documented limitations.

Every uploaded payload is archived with its SHA-256 checksum before parsing. Records
matched by official polling-unit code, hierarchy names, or explicit
rename/split/merge mappings. Unmatched rows are reported, never guessed.

## Geographical coverage

Official INEC 2023 statistics imported: **none**.

The existing VTS geography (not INEC statistics) currently contains 37 states
(including FCT Abuja), 777 LGAs, 8,764 wards and 175,673 polling units in `vts_app`.

| Level | Official 2023 records |
| --- | --- |
| National | 0 |
| State (36 + FCT) | 0 |
| LGA | 0 |
| Ward / Registration Area | 0 |
| Polling unit | 0 |

## Record counts

| Metric | Count |
| --- | --- |
| Imported records | 0 |
| Verified records | 0 |
| Pending records | 0 |
| Rejected records | 0 |
| Duplicates | 0 |
| Missing-geography rows | 0 |

## National reconciliation result

**Not available.** No verified state-level totals and no verified polling-unit figures
exist for 2023, so the national total is `NULL` (pending verification), not zero.

The implemented reconciliation reports, without altering figures:

- the polling-unit rollup and the sum of state-level records;
- missing state/FCT records;
- state-by-state differences;
- duplicate current records;
- an optional caller-supplied benchmark comparison.

## State-by-state reconciliation

No state has a verified 2023 record, so there is no state-by-state comparison to report.
All 37 states (including FCT Abuja) remain missing pending an official dataset.

## Known data limitations

- No official 2023 registered-voter dataset was available through the reachable INEC
  pages, and web search was unavailable.
- The commonly reported 93,469,008 figure remains unverified and is not official VTS data.
- Binary XLS, PDF table extraction, and OCR are not supported in this environment.
- Polling-unit-level figures cannot be invented from ward/LGA/state totals; VTS stores
  official aggregates only at the level actually published.
- The INEC site catalogue is client-rendered, so a dataset may exist without being
  discoverable through the retrieved pages.

## Database migration instructions

No new schema change was required for VTS-INEC.2; it extends the existing tables from
`0004_inec_voter_statistics`, already applied to `vts_app` in batch 3 on 2026-12-20 after a
full `mysqldump` backup:

`C:\Users\mirro\AppData\Local\Temp\opencode\vts_app_backup_20261220_163304.sql`

For a fresh database:

```powershell
php scripts\migrate.php
```

The runner is idempotent and records applied files in the `migrations` ledger.

## Import and rollback instructions

1. Obtain an official INEC 2023 registered-voter file and record its URL/reference,
   publication date, format and SHA-256 checksum.
2. Register the source in **Geography → INEC Data Management** with election year 2023.
3. Upload CSV/XLSX/JSON (or paste JSON) and choose the geography level actually published
   by INEC.
4. Review the preview: matched, missing, duplicate, invalid, unmatched rows and the
   advisory reconciliation summary.
5. Commit. Imported rows are stored **pending** with full provenance; the original file
   bytes are archived by checksum.
6. Verify the source only after checking it against the official INEC publication.
7. To undo a completed import, use **Rollback** on the import row (or
   `POST geography/inec/import/{id}/rollback`). Rollback is refused if a later import has
   already superseded it. It removes that import's rows and restores the records it
   superseded, including the legacy polling-unit mirror.

## Production activation checklist

- [ ] Official 2023 INEC registered-voter source located and documented.
- [ ] Original file archived with SHA-256 checksum.
- [ ] Source registered in VTS with URL/reference and publication date.
- [ ] Dataset imported at its actual published granularity.
- [ ] National benchmark verified against the official INEC publication.
- [ ] State/FCT totals reconciled; differences reviewed and documented.
- [ ] No inferred or redistributed polling-unit figures.
- [ ] Source/rows explicitly verified by an authorized reviewer.
- [ ] Web dashboard and mobile read-only views checked for 2023.
- [ ] Import report and reconciliation attached to the source record.

## Final import report (machine-readable)

```json
{
  "schema": "vts.inec.registered_voters.report/v1",
  "generated_at": "2026-12-20",
  "election": {
    "reference": "2023 Nigerian General Election",
    "year": 2023,
    "data_category": "official_registered_voter_statistics"
  },
  "production_readiness": "BLOCKED",
  "acquisition": {
    "official_sources_registered": 0,
    "official_files_archived": 0,
    "downloaded_files": [],
    "sha256_checksums": [],
    "web_search_available": false,
    "checked_official_urls": [
      "https://www.inecnigeria.org/",
      "https://www.inecnigeria.org/resources",
      "https://www.inecnigeria.org/statistics/pvc",
      "https://www.inecnigeria.org/voters/education",
      "https://inecnews.com/?s=93%2C469%2C008",
      "https://inecnews.com/?s=registered+voters+2023"
    ],
    "excluded_sources": [
      {
        "url": "https://www.inecnigeria.org/statistics/pvc",
        "reason": "PVC collection statistics, not registered-voter totals"
      }
    ]
  },
  "benchmark": {
    "commonly_reported_national_registered_voters": 93469008,
    "verified_against_official_inec_publication": false,
    "used_as_official": false
  },
  "coverage": {
    "national_registered_voters": null,
    "state_totals_imported": 0,
    "fct_total": null,
    "lga_records": 0,
    "ward_records": 0,
    "polling_unit_records": 0
  },
  "quality": {
    "records_extracted": 0,
    "verified": 0,
    "pending": 0,
    "rejected": 0,
    "duplicates": 0,
    "missing_geography": 0,
    "reconciliation_differences": 0
  },
  "reconciliation": {
    "status": "not_available",
    "national_polling_unit_rollup": null,
    "national_state_record_total": null,
    "states_expected": 37,
    "states_with_records": 0,
    "conflicts": [],
    "state_by_state": []
  },
  "software": {
    "schema_tables": ["inec_data_sources", "inec_voter_statistics", "inec_geo_mappings"],
    "migration": "0004_inec_voter_statistics (already applied to vts_app in batch 3)",
    "new_migration_required": false,
    "import_formats": ["csv", "xlsx", "json", "structured_json"],
    "unsupported_formats": ["legacy_binary_xls", "pdf_text_extraction", "scanned_pdf_ocr"],
    "export_formats": ["csv", "xlsx"],
    "verified_only_public_api": true,
    "source_archive": "storage/inec-archive (SHA-256 keyed, non-public)",
    "rollback": "import-scoped, restores superseded rows and polling-unit mirror"
  },
  "validation": {
    "php_syntax": "pass",
    "php_tests": "OK (85 tests, 303 assertions)",
    "test_schema_tables": 49,
    "migration_test": "pass (0004 applied; second run: Nothing to migrate)",
    "typescript": "npx tsc --noEmit exit 0",
    "live_smoke_vts_app": "read-only summary OK; 0 records; reconciliation not_available"
  }
}
```
