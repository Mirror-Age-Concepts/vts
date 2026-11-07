-- VTS — Consolidate duplicate LGA rows (778 -> 774).
--
-- The reference LGA dump contained 4 extra rows whose spellings duplicate
-- an existing LGA of the same state. The INEC import matched its data to the
-- canonical row, leaving these orphans with no wards and no other references.
-- Safe to delete: no FK rows point at them (verified before import).
--
-- orphan id | orphan name   | canonical id | canonical name | state
--    16     | Iwo           |     646      | Iwo            | Osun (the Oyo row is spurious)
--    18     | Nassarawa     |     422      | Nasarawa       | Kano
--    22     | Obio-Akpor    |     718      | Obio/Akpor     | Rivers
--   535     | Eti Osa       |       9      | Eti-Osa        | Lagos

DELETE FROM lgas WHERE id = 16;  -- Oyo/Iwo (duplicate of Osun/Iwo)
DELETE FROM lgas WHERE id = 18;  -- Kano/Nassarawa (duplicate of Kano/Nasarawa)
DELETE FROM lgas WHERE id = 22;  -- Rivers/Obio-Akpor (duplicate of Rivers/Obio/Akpor)
DELETE FROM lgas WHERE id = 535; -- Lagos/Eti Osa (duplicate of Lagos/Eti-Osa)
