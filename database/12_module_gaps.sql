-- VTS — Part 12: Modules 12–21 gap schema
-- Offline sync (12), Events (13), Comms (14), Import (15),
-- Dashboard (16), Reporting (17), Election ops (18), Incidents (19),
-- Audit (20), Privacy/Governance (21)
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------------
-- M12 — Offline mode / sync ledger
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sync_batches (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    campaign_id  INT UNSIGNED NOT NULL,
    agent_id     INT UNSIGNED NULL,
    user_id      INT UNSIGNED NULL,
    device_id    VARCHAR(120) NULL,
    direction    VARCHAR(10)  NOT NULL COMMENT 'pull, push',
    status       VARCHAR(20)  NOT NULL DEFAULT 'pending' COMMENT 'pending, processing, completed, partial, failed',
    total        INT UNSIGNED NOT NULL DEFAULT 0,
    successful   INT UNSIGNED NOT NULL DEFAULT 0,
    failed       INT UNSIGNED NOT NULL DEFAULT 0,
    conflict     INT UNSIGNED NOT NULL DEFAULT 0,
    error_log    TEXT         NULL,
    client_created_at DATETIME NULL,
    created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    completed_at DATETIME     NULL,
    CONSTRAINT fk_sync_campaign FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE CASCADE,
    CONSTRAINT fk_sync_agent    FOREIGN KEY (agent_id)    REFERENCES agents(id)     ON DELETE SET NULL,
    CONSTRAINT fk_sync_user     FOREIGN KEY (user_id)     REFERENCES users(id)      ON DELETE SET NULL,
    INDEX idx_sync_campaign (campaign_id),
    INDEX idx_sync_agent (agent_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sync_entries (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sync_batch_id     INT UNSIGNED NULL,
    campaign_id       INT UNSIGNED NOT NULL,
    entity_type       VARCHAR(40)  NOT NULL COMMENT 'supporter, canvassing, followup, field_activity, gps_log, incident, event_attendance',
    entity_id         INT UNSIGNED NULL,
    client_record_id  VARCHAR(64)  NULL,
    operation         VARCHAR(10)  NOT NULL DEFAULT 'create' COMMENT 'create, update, delete',
    payload           JSON         NULL,
    status            VARCHAR(20)  NOT NULL DEFAULT 'pending' COMMENT 'pending, success, duplicate, conflict, failed',
    error             VARCHAR(255) NULL,
    created_at        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_se_batch   FOREIGN KEY (sync_batch_id) REFERENCES sync_batches(id) ON DELETE SET NULL,
    CONSTRAINT fk_se_campaign FOREIGN KEY (campaign_id) REFERENCES campaigns(id)    ON DELETE CASCADE,
    INDEX idx_se_batch (sync_batch_id),
    INDEX idx_se_client (client_record_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- M19 — Incident evidence
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS incident_evidence (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    incident_id   INT UNSIGNED NOT NULL,
    file_path     VARCHAR(255) NOT NULL,
    file_name     VARCHAR(190) NOT NULL,
    mime_type     VARCHAR(100) NULL,
    size_bytes    INT UNSIGNED NULL,
    description   VARCHAR(500) NULL,
    uploaded_by   INT UNSIGNED NULL,
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ie_incident  FOREIGN KEY (incident_id) REFERENCES incidents(id) ON DELETE CASCADE,
    CONSTRAINT fk_ie_uploader  FOREIGN KEY (uploaded_by) REFERENCES users(id)     ON DELETE SET NULL,
    INDEX idx_ie_incident (incident_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- M18 — Election operations: situation reports & polling-unit check-ins
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS situation_reports (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    campaign_id      INT UNSIGNED NOT NULL,
    agent_id         INT UNSIGNED NULL,
    reported_by      INT UNSIGNED NULL,
    state_id         INT UNSIGNED NULL,
    lga_id           INT UNSIGNED NULL,
    ward_id          INT UNSIGNED NULL,
    polling_unit_id  INT UNSIGNED NULL,
    report_time      DATETIME     NOT NULL,
    turnout_level    VARCHAR(20)  NULL COMMENT 'low, medium, high',
    security_status  VARCHAR(20)  NOT NULL DEFAULT 'normal' COMMENT 'normal, tense, insecure',
    issues           TEXT         NULL,
    created_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_sr_campaign  FOREIGN KEY (campaign_id)     REFERENCES campaigns(id)    ON DELETE CASCADE,
    CONSTRAINT fk_sr_agent     FOREIGN KEY (agent_id)        REFERENCES agents(id)       ON DELETE SET NULL,
    CONSTRAINT fk_sr_reporter  FOREIGN KEY (reported_by)     REFERENCES users(id)        ON DELETE SET NULL,
    CONSTRAINT fk_sr_state     FOREIGN KEY (state_id)        REFERENCES states(id)       ON DELETE SET NULL,
    CONSTRAINT fk_sr_lga       FOREIGN KEY (lga_id)          REFERENCES lgas(id)         ON DELETE SET NULL,
    CONSTRAINT fk_sr_ward      FOREIGN KEY (ward_id)         REFERENCES wards(id)        ON DELETE SET NULL,
    CONSTRAINT fk_sr_pu        FOREIGN KEY (polling_unit_id) REFERENCES polling_units(id) ON DELETE SET NULL,
    INDEX idx_sr_campaign (campaign_id),
    INDEX idx_sr_lga (lga_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS polling_unit_checkins (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    campaign_id      INT UNSIGNED NOT NULL,
    agent_id         INT UNSIGNED NULL,
    polling_unit_id  INT UNSIGNED NOT NULL,
    checkin_at       DATETIME     NOT NULL,
    status           VARCHAR(20)  NOT NULL DEFAULT 'present' COMMENT 'present, deployed, stood_down',
    notes            VARCHAR(500) NULL,
    created_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_puc_campaign FOREIGN KEY (campaign_id)     REFERENCES campaigns(id)     ON DELETE CASCADE,
    CONSTRAINT fk_puc_agent    FOREIGN KEY (agent_id)        REFERENCES agents(id)        ON DELETE SET NULL,
    CONSTRAINT fk_puc_pu       FOREIGN KEY (polling_unit_id) REFERENCES polling_units(id) ON DELETE CASCADE,
    INDEX idx_puc_pu (polling_unit_id),
    INDEX idx_puc_agent (agent_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- M14 — Communications: recipient delivery ledger + template management
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS communication_recipients (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    communication_id INT UNSIGNED NOT NULL,
    supporter_id     INT UNSIGNED NULL,
    contact_value    VARCHAR(190) NULL,
    status           VARCHAR(20)  NOT NULL DEFAULT 'pending' COMMENT 'pending, sent, delivered, failed, opted_out',
    error            VARCHAR(255) NULL,
    created_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_cr_comm      FOREIGN KEY (communication_id) REFERENCES communications(id) ON DELETE CASCADE,
    CONSTRAINT fk_cr_supporter FOREIGN KEY (supporter_id)     REFERENCES supporters(id)     ON DELETE CASCADE,
    INDEX idx_cr_comm (communication_id),
    INDEX idx_cr_supporter (supporter_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE message_templates
  ADD COLUMN IF NOT EXISTS is_archived TINYINT(1) NOT NULL DEFAULT 0 AFTER is_default;

-- ---------------------------------------------------------------------------
-- M21 — Privacy & data governance
-- ---------------------------------------------------------------------------
ALTER TABLE supporters
  ADD COLUMN IF NOT EXISTS consent_at         DATETIME     NULL AFTER consent_note,
  ADD COLUMN IF NOT EXISTS consent_source     VARCHAR(190) NULL AFTER consent_at,
  ADD COLUMN IF NOT EXISTS data_retention_until DATE       NULL AFTER communication_pref,
  ADD COLUMN IF NOT EXISTS last_contacted_at  DATETIME     NULL AFTER data_retention_until;

CREATE TABLE IF NOT EXISTS privacy_requests (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    campaign_id  INT UNSIGNED NULL,
    supporter_id INT UNSIGNED NULL,
    request_type VARCHAR(30)  NOT NULL COMMENT 'access, correction, erasure, opt_out, objection, consent_renewal',
    status       VARCHAR(20)  NOT NULL DEFAULT 'open' COMMENT 'open, in_progress, completed, rejected',
    notes        TEXT         NULL,
    requested_by INT UNSIGNED NULL,
    processed_by INT UNSIGNED NULL,
    created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    processed_at DATETIME     NULL,
    CONSTRAINT fk_pr_campaign  FOREIGN KEY (campaign_id)  REFERENCES campaigns(id) ON DELETE SET NULL,
    CONSTRAINT fk_pr_supporter FOREIGN KEY (supporter_id) REFERENCES supporters(id) ON DELETE CASCADE,
    CONSTRAINT fk_pr_requester FOREIGN KEY (requested_by) REFERENCES users(id)     ON DELETE SET NULL,
    CONSTRAINT fk_pr_processor FOREIGN KEY (processed_by) REFERENCES users(id)     ON DELETE SET NULL,
    INDEX idx_pr_supporter (supporter_id),
    INDEX idx_pr_type (request_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- M20 — Audit enhancements (device column already exists; add result filter index)
-- ---------------------------------------------------------------------------
ALTER TABLE audit_logs ADD INDEX IF NOT EXISTS idx_audit_result (result);

SET FOREIGN_KEY_CHECKS = 1;
