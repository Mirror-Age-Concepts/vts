-- M0007 - INEC 2027 dataset/version registry + age distribution + sync logs (additive, idempotent)
-- Aggregate statistics only. No individual voter PII.

ALTER TABLE inec_voter_statistics
    ADD COLUMN IF NOT EXISTS age_18_34 INT UNSIGNED NULL COMMENT 'Official age distribution where published; never inferred' AFTER published_polling_units,
    ADD COLUMN IF NOT EXISTS age_35_49 INT UNSIGNED NULL COMMENT 'Official age distribution where published; never inferred' AFTER age_18_34,
    ADD COLUMN IF NOT EXISTS age_50_69 INT UNSIGNED NULL COMMENT 'Official age distribution where published; never inferred' AFTER age_35_49,
    ADD COLUMN IF NOT EXISTS age_70_plus INT UNSIGNED NULL COMMENT 'Official age distribution where published; never inferred' AFTER age_50_69,
    ADD COLUMN IF NOT EXISTS dataset_id INT UNSIGNED NULL COMMENT 'Optional link to inec_election_datasets version registry' AFTER age_70_plus;

CREATE TABLE IF NOT EXISTS inec_election_datasets (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    election_year       SMALLINT UNSIGNED NOT NULL,
    election_type       VARCHAR(60)  NULL COMMENT 'general, off-cycle, bye-election, registration, other',
    dataset_name        VARCHAR(190) NOT NULL,
    dataset_version     VARCHAR(60)  NOT NULL DEFAULT 'v1',
    publication_date    DATE         NULL,
    effective_date      DATE         NULL,
    source_id           INT UNSIGNED NULL,
    import_id           INT UNSIGNED NULL,
    verification_status VARCHAR(40)  NOT NULL DEFAULT 'pending' COMMENT 'pending, reported_pending_primary_source, verified, rejected, superseded',
    approval_status     VARCHAR(30)  NOT NULL DEFAULT 'draft' COMMENT 'draft, previewed, approved, rejected, superseded',
    completeness_status VARCHAR(30)  NOT NULL DEFAULT 'unknown' COMMENT 'unknown, national_only, partial_subnational, complete, incomplete',
    national_total      INT UNSIGNED NULL,
    metadata_json       JSON         NULL,
    notes               TEXT         NULL,
    created_by          INT UNSIGNED NULL,
    approved_by         INT UNSIGNED NULL,
    approved_at         DATETIME     NULL,
    created_at          TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_ied_year_version (election_year, dataset_version),
    CONSTRAINT fk_ied_source  FOREIGN KEY (source_id)   REFERENCES inec_data_sources(id) ON DELETE SET NULL,
    CONSTRAINT fk_ied_import  FOREIGN KEY (import_id)   REFERENCES imports(id) ON DELETE SET NULL,
    CONSTRAINT fk_ied_creator FOREIGN KEY (created_by)  REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_ied_approver FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_ied_year (election_year),
    INDEX idx_ied_verification (verification_status),
    INDEX idx_ied_approval (approval_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inec_source_registry (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name                VARCHAR(190) NOT NULL,
    source_kind         VARCHAR(40)  NOT NULL DEFAULT 'official_page' COMMENT 'official_page, official_csv, official_xlsx, official_pdf, official_json, official_api',
    url                 VARCHAR(500) NOT NULL,
    election_year       SMALLINT UNSIGNED NULL,
    is_enabled          TINYINT(1)   NOT NULL DEFAULT 1,
    allow_auto_sync     TINYINT(1)   NOT NULL DEFAULT 0,
    verification_status VARCHAR(30)  NOT NULL DEFAULT 'pending' COMMENT 'pending, verified, rejected',
    last_checked_at     DATETIME     NULL,
    last_success_at     DATETIME     NULL,
    last_http_status    SMALLINT UNSIGNED NULL,
    last_etag           VARCHAR(255) NULL,
    last_modified       VARCHAR(255) NULL,
    last_checksum_sha256 CHAR(64)    NULL,
    notes               TEXT         NULL,
    metadata_json       JSON         NULL,
    created_by          INT UNSIGNED NULL,
    created_at          TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_isr_url_year (url(191), election_year),
    CONSTRAINT fk_isr_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_isr_year (election_year),
    INDEX idx_isr_enabled (is_enabled)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inec_sync_runs (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    registry_id         INT UNSIGNED NULL,
    source_id           INT UNSIGNED NULL,
    election_year       SMALLINT UNSIGNED NULL,
    run_type            VARCHAR(30)  NOT NULL DEFAULT 'manual' COMMENT 'manual, scheduled, discovery',
    status              VARCHAR(30)  NOT NULL DEFAULT 'started' COMMENT 'started, success, no_change, failed, blocked, preview_ready',
    request_url         VARCHAR(500) NULL,
    http_status         SMALLINT UNSIGNED NULL,
    etag                VARCHAR(255) NULL,
    last_modified       VARCHAR(255) NULL,
    checksum_sha256     CHAR(64)     NULL,
    archive_path        VARCHAR(500) NULL,
    file_size_bytes     BIGINT UNSIGNED NULL,
    started_at          DATETIME     NOT NULL,
    finished_at         DATETIME     NULL,
    error_message       TEXT         NULL,
    metadata_json       JSON         NULL,
    created_by          INT UNSIGNED NULL,
    created_at          TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_isrun_registry FOREIGN KEY (registry_id) REFERENCES inec_source_registry(id) ON DELETE SET NULL,
    CONSTRAINT fk_isrun_source   FOREIGN KEY (source_id)   REFERENCES inec_data_sources(id) ON DELETE SET NULL,
    CONSTRAINT fk_isrun_user     FOREIGN KEY (created_by)  REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_isrun_registry (registry_id),
    INDEX idx_isrun_status (status),
    INDEX idx_isrun_started (started_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add dataset FK/index only when missing (best-effort; safe if already present).
SET @fk_exists := (
    SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'inec_voter_statistics' AND CONSTRAINT_NAME = 'fk_ivs_dataset'
);
SET @sql := IF(@fk_exists = 0,
    'ALTER TABLE inec_voter_statistics ADD CONSTRAINT fk_ivs_dataset FOREIGN KEY (dataset_id) REFERENCES inec_election_datasets(id) ON DELETE SET NULL',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @idx_exists := (
    SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'inec_voter_statistics' AND INDEX_NAME = 'idx_ivs_dataset'
);
SET @sql := IF(@idx_exists = 0,
    'CREATE INDEX idx_ivs_dataset ON inec_voter_statistics(dataset_id)',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
