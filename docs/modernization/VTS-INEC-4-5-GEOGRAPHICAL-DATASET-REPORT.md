# VTS-INEC.4.5 — Geographical Dataset Report

**Date:** 2026-12-23

## Selected dataset
- **Dataset:** geoBoundaries Nigeria ADM1 (States + Federal Capital Territory), simplified GeoJSON
- **Publisher/source:** geoBoundaries / GRID3 Nigeria State Boundaries
- **Source API:** https://www.geoboundaries.org/api/current/gbOpen/NGA/ADM1/
- **Download URL:** https://www.geoboundaries.org/data/snapshots/1c423398df24ddf6e730b116567d2181c9782778d0459c3f3b76ca2f9f12b6bc/gbOpen/NGA/ADM1/geoBoundaries-NGA-ADM1_simplified.geojson
- **Source data:** https://data.grid3.org/datasets/grid3-nigeria-state-boundaries/explore?location=8.992006%2C8.685290%2C6.82
- **License:** Creative Commons Attribution 4.0 International (CC BY 4.0) — https://creativecommons.org/licenses/by/4.0/
- **Attribution:** Boundary data: geoBoundaries / GRID3 Nigeria State Boundaries (CC BY 4.0).
- **Downloaded:** 2026-12-23 (see `public/geo/nigeria-states.meta.json`)
- **Format:** GeoJSON (simplified)
- **CRS:** WGS84 / EPSG:4326 (GeoJSON default)
- **Boundary year represented:** 2022 (per geoBoundaries metadata)
- **Coverage:** Nigeria ADM1 — 37 features (36 states + FCT)
- **Checksum (SHA-256):** recorded in `public/geo/nigeria-states.meta.json`

## Validation
- Feature count: 37.
- FCT present: `Abuja Federal Capital Territory` (`NG-FC`, shapeID recorded).
- All 36 states present (NG-AB..NG-ZA codes present).
- Geometry types: Polygon (all features).
- No duplicate state mappings by ISO code.
- Stable identifier: `shapeID`; matching property: `shapeISO` (`NG-XX`).
- Name mapping: all names map by `NG-XX` to VTS `states.code`; FCT mapped manually to VTS `FC` / `FCT Abuja`.

## State mapping
- Matching key: GeoJSON `shapeISO` (`NG-XX`) -> VTS `states.code` (`XX`).
- Special case: `NG-FC` (`Abuja Federal Capital Territory`) -> VTS `FC` / `FCT Abuja`.

## Storage
- Static asset: `public/geo/nigeria-states.geojson`
- Metadata/provenance: `public/geo/nigeria-states.meta.json`
- No geometry stored in statistics tables. No duplicate geography directory. No destructive migration.