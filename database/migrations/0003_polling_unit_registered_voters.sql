-- M0003 · Add the aggregate registered-voter count to each polling unit.
--
-- NULL means no verified count is available for that polling unit.
SET @vts_registered_voters_column_exists = (
    SELECT COUNT(*)
      FROM information_schema.columns
     WHERE table_schema = DATABASE()
       AND table_name = 'polling_units'
       AND column_name = 'registered_voters'
);

SET @vts_registered_voters_ddl = IF(
    @vts_registered_voters_column_exists = 0,
    'ALTER TABLE polling_units ADD COLUMN registered_voters INT UNSIGNED NULL AFTER code',
    'SELECT 1'
);

PREPARE vts_registered_voters_stmt FROM @vts_registered_voters_ddl;
EXECUTE vts_registered_voters_stmt;
DEALLOCATE PREPARE vts_registered_voters_stmt;
