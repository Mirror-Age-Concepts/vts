-- M0005 - National-level INEC metadata (additive, idempotent)
--
-- These columns preserve officially published national figures alongside the
-- registered-voter total. published_polling_units is a GEOGRAPHICAL COVERAGE
-- indicator only: it is never a voter count and never populates
-- registered_voters. No figures are inferred or distributed to lower levels.

ALTER TABLE inec_voter_statistics
    MODIFY COLUMN geo_level VARCHAR(20) NOT NULL COMMENT 'national, state, lga, ward, polling_unit',
    ADD COLUMN IF NOT EXISTS registered_voters_male INT UNSIGNED NULL COMMENT 'Official gender breakdown where published' AFTER registered_voters,
    ADD COLUMN IF NOT EXISTS registered_voters_female INT UNSIGNED NULL COMMENT 'Official gender breakdown where published' AFTER registered_voters_male,
    ADD COLUMN IF NOT EXISTS average_registered_voters_per_polling_unit DECIMAL(10,2) NULL COMMENT 'Official published average, never computed as a substitute' AFTER registered_voters_female,
    ADD COLUMN IF NOT EXISTS published_polling_units INT UNSIGNED NULL COMMENT 'Official PU count for coverage comparison only; never a voter count' AFTER average_registered_voters_per_polling_unit;
