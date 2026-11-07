-- VTS — Reference geography seed (ref_countries, ref_states, ref_lgas)
-- Source dumps: database/ref_countries.sql, ref_states.sql, ref_lgas.sql
-- These load the global reference tables used by the Data Import / geography features.
-- Run them against the vts_app database directly, e.g.:
--   mysql -u root vts_app < database/ref_countries.sql
--   mysql -u root vts_app < database/ref_states.sql
--   mysql -u root vts_app < database/ref_lgas.sql
--
-- After seeding the ref tables, map the Nigeria LGA set into the app's
-- lgas table by matching state names (handles 'FCT - Abuja' vs 'FCT Abuja').
--
-- Note: the phpMyAdmin dumps (ref_states.sql, ref_lgas.sql) are created with
-- utf8mb4_general_ci while the app's states/lgas tables use utf8mb4_unicode_ci.
-- An explicit COLLATE is required on the string comparisons, otherwise MySQL
-- throws error 1267 "Illegal mix of collations" and the import fails.
INSERT IGNORE INTO lgas (state_id, name)
SELECT s.id, rl.name
  FROM ref_states rs
  JOIN states s   ON REPLACE(REPLACE(LOWER(s.name), ' ', ''), '-', '') COLLATE utf8mb4_unicode_ci = REPLACE(REPLACE(LOWER(rs.name), ' ', ''), '-', '') COLLATE utf8mb4_unicode_ci
  JOIN ref_lgas rl ON rl.state_id = rs.id
 WHERE rs.country_iso2 = 'NG'
   AND rl.name COLLATE utf8mb4_unicode_ci NOT IN (SELECT l.name COLLATE utf8mb4_unicode_ci FROM lgas l WHERE l.state_id = s.id);
