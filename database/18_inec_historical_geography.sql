-- VTS - INEC historical election geography register (geography only, never voter counts)
--
-- A geography record is NOT a registered-voter count. This register preserves
-- the official election-year geographical hierarchy and original INEC codes
-- separately from the live VTS geography tables. Historical-to-current VTS
-- mappings are recorded explicitly (exact, renamed, merged, split, relocated,
-- reassigned, unresolved); ambiguous/merged mappings require manual approval.
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS inec_geo_versions (
    id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    election_year        SMALLINT UNSIGNED NOT NULL,
    election_reference   VARCHAR(190) NOT NULL,
    version_label        VARCHAR(80)  NOT NULL DEFAULT 'official',
    source_id            INT UNSIGNED NULL,
    source_filename      VARCHAR(255) NULL,
    source_size_bytes    BIGINT UNSIGNED NULL,
    source_sha256        CHAR(64)     NULL,
    status               VARCHAR(20)  NOT NULL DEFAULT 'pending' COMMENT 'pending, verified, rolled_back',
    unit_counts_json     JSON         NULL,
    metadata_json        JSON         NULL,
    notes                TEXT         NULL,
    verified_by          INT UNSIGNED NULL,
    verified_at          DATETIME     NULL,
    created_by           INT UNSIGNED NULL,
    created_at           TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at           TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_igv_year_label (election_year, version_label),
    CONSTRAINT fk_igv_source      FOREIGN KEY (source_id)   REFERENCES inec_data_sources(id) ON DELETE SET NULL,
    CONSTRAINT fk_igv_verified_by FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_igv_created_by  FOREIGN KEY (created_by)  REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_igv_year (election_year),
    INDEX idx_igv_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inec_geo_units (
    id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    version_id           INT UNSIGNED NOT NULL,
    geo_level            VARCHAR(20)  NOT NULL COMMENT 'national, state, lga, ward, polling_unit',
    official_code        VARCHAR(50)  NOT NULL COMMENT 'Official INEC code preserved verbatim',
    parent_official_code VARCHAR(50)  NULL,
    name                 VARCHAR(190) NOT NULL,
    state_code           VARCHAR(10)  NULL,
    lga_code             VARCHAR(10)  NULL,
    ward_code            VARCHAR(10)  NULL,
    pu_code              VARCHAR(10)  NULL,
    metadata_json        JSON         NULL,
    created_at           TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at           TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_igu_unit (version_id, geo_level, official_code),
    CONSTRAINT fk_igu_version FOREIGN KEY (version_id) REFERENCES inec_geo_versions(id) ON DELETE CASCADE,
    INDEX idx_igu_level (version_id, geo_level),
    INDEX idx_igu_parent (version_id, parent_official_code),
    INDEX idx_igu_state (version_id, state_code),
    INDEX idx_igu_lga (version_id, state_code, lga_code),
    INDEX idx_igu_ward (version_id, state_code, lga_code, ward_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inec_geo_unit_mappings (
    id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    version_id           INT UNSIGNED NOT NULL,
    unit_id              INT UNSIGNED NOT NULL,
    geo_level            VARCHAR(20)  NOT NULL,
    mapping_type         VARCHAR(20)  NOT NULL DEFAULT 'unresolved' COMMENT 'exact, renamed, merged, split, relocated, reassigned, unresolved',
    approval_status      VARCHAR(20)  NOT NULL DEFAULT 'not_required' COMMENT 'not_required, pending, approved, rejected',
    requires_approval    TINYINT(1)   NOT NULL DEFAULT 0,
    vts_state_id         INT UNSIGNED NULL,
    vts_lga_id           INT UNSIGNED NULL,
    vts_ward_id          INT UNSIGNED NULL,
    vts_polling_unit_id  INT UNSIGNED NULL,
    vts_ids_json         JSON         NULL COMMENT 'Mapped VTS id(s) or candidate id(s) for ambiguous/split/merge review',
    evidence             VARCHAR(500) NULL,
    approved_by          INT UNSIGNED NULL,
    approved_at          DATETIME     NULL,
    created_by           INT UNSIGNED NULL,
    created_at           TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at           TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_igum_unit (unit_id),
    CONSTRAINT fk_igum_version     FOREIGN KEY (version_id) REFERENCES inec_geo_versions(id) ON DELETE CASCADE,
    CONSTRAINT fk_igum_unit        FOREIGN KEY (unit_id)    REFERENCES inec_geo_units(id) ON DELETE CASCADE,
    CONSTRAINT fk_igum_state       FOREIGN KEY (vts_state_id) REFERENCES states(id) ON DELETE SET NULL,
    CONSTRAINT fk_igum_lga         FOREIGN KEY (vts_lga_id) REFERENCES lgas(id) ON DELETE SET NULL,
    CONSTRAINT fk_igum_ward        FOREIGN KEY (vts_ward_id) REFERENCES wards(id) ON DELETE SET NULL,
    CONSTRAINT fk_igum_pu          FOREIGN KEY (vts_polling_unit_id) REFERENCES polling_units(id) ON DELETE SET NULL,
    CONSTRAINT fk_igum_approved_by FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_igum_created_by  FOREIGN KEY (created_by)  REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_igum_version_level (version_id, geo_level),
    INDEX idx_igum_type (version_id, geo_level, mapping_type),
    INDEX idx_igum_approval (version_id, approval_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
