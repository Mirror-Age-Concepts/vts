# VTS-INEC.4.3 — Data Reconciliation (2027 Final Register Figures)

**Date:** 2026-12-23

## National
- Total: 100,679,324
- Male + Female: 48,576,523 + 52,102,801 = 100,679,324 ✅
- Age 18–34 + 35–49 + 50–69 + 70+: 28,958,229 + 42,030,157 + 22,429,144 + 7,261,794 = 100,679,324 ✅

## State/FCT
- State/FCT current records: 37 ✅
- Sum: 100,679,324 ✅
- Duplicate current state records: 0 ✅
- Missing geographical references: 0 ✅
- State demographic columns (gender/age): NULL for all 37 (no fabrication/distribution) ✅

## Geopolitical zones (derived from state records)
| Zone | Total | Expected | % | Expected % | Match |
|---|---:|---:|---:|---:|:---:|
| North West | 24,425,861 | 24,425,861 | 24.26 | 24.26 | ✅ |
| South West | 19,375,311 | 19,375,311 | 19.24 | 19.24 | ✅ |
| North Central | 16,557,784 | 16,557,784 | 16.45 | 16.45 | ✅ |
| South South | 15,275,989 | 15,275,989 | 15.17 | 15.17 | ✅ |
| North East | 13,477,125 | 13,477,125 | 13.39 | 13.39 | ✅ |
| South East | 11,567,254 | 11,567,254 | 11.49 | 11.49 | ✅ |
| **Total** | **100,679,324** | **100,679,324** | **100.00** | **100.00** | ✅ |

Membership checks: each zone matches constituent states; every state assigned to exactly one zone; FCT handled as FCT Abuja (North Central).

## Historical preservation
- 2023 rows: 38 ✅
- 2023 current rows: 38 ✅
- 2023 national verified total: 93,469,008 ✅
- 2023 records unchanged.

## Before/after (this correction pass)
- Before: 2027 data already staged (1 national + 37 states), dataset/source metadata labeled reported benchmark.
- After: same records preserved; dataset/source metadata corrected to `supplied_final_register_figures` / implemented / pending external primary-source confirmation; no URL/checksum/publication date invented; no duplicate records created.