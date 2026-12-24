# VTS-INEC.4.5 — Interactive Map Implementation

## Implementation
- Web map added to `app/views/geography/inec_stats.php` (INEC stats page).
- Library: Leaflet 1.9.4 (CDN) + OpenStreetMap tiles for basemap; boundary overlay uses local GeoJSON asset.
- Data: `GET /api/geography/inec/map-data?election_year=YYYY` and `GET /api/geography/inec/comparison?years=2023,2027` (DB-backed).

## Features
- Renders 37 state/FCT boundaries from `public/geo/nigeria-states.geojson`.
- Metrics: total registered voters, % national contribution, ranking, 2023 vs 2027 difference, % change.
- Zone filter: North West/North East/North Central/South West/South East/South South.
- Election-year switch (2023/2027).
- Hover tooltip + click details popup (state, code, zone, voters, %, rank, status, comparison).
- Legend + color scale.
- 2027 pending external primary-source confirmation notice retained.
- Accessible table alternative retained below map.

## Data rules
- No voter stats hardcoded in GeoJSON.
- Missing comparisons shown as unavailable/pending (no zero substitution).
- 2027 verification status unchanged.

## Limitations
- Leaflet/OSM loaded from CDN (requires internet in client browser).
- Boundary simplification is geoBoundaries simplified asset; no manual distortion.