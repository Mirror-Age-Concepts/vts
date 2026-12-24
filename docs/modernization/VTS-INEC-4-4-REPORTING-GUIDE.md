# VTS-INEC.4.4 — Reporting Guide

## Web dashboard
- Path: `/geography/inec-stats`
- Shows: national summary, reconciliation, 2023 vs 2027 comparison, zone totals, state ranking/analytics (search + zone filter), demographics, geographic table alternative, source/import controls.

## Reports/exports
- CSV/XLSX: `GET /api/geography/inec/export?election_year=YYYY&format=csv|xlsx` (admin/data roles as configured).
- Export columns include geography, year, registered voters, gender/age (where present), published PU/avg (where present), source/provenance, verification status.
- Exports use same DB-backed records as dashboard/APIs.

## Report content expectations
- **National report:** totals, gender, age, comparison, dataset classification/provenance.
- **State report:** 37 state/FCT figures, ranks, % contribution, 2023 vs 2027 where available.
- **Zone report:** 6 zones, totals, %, constituent states.
- **Historical comparison:** 2023/2027 absolute and % change; missing data labeled unavailable.

## Verification labels
- 2023: verified baseline.
- 2027: supplied final-register working figures, implemented, pending external primary-source confirmation. Not externally verified.
- Never present pending as verified. Never substitute missing with zero.