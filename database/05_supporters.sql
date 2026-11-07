-- VTS — Part 5: Supporter / Contact CRM
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS supporters (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    campaign_id         INT UNSIGNED NOT NULL,
    supporter_no        VARCHAR(40)  NOT NULL UNIQUE,
    full_name           VARCHAR(190) NOT NULL,
    phone               VARCHAR(30)  NULL,
    email               VARCHAR(190) NULL,
    gender              VARCHAR(10)  NULL,
    date_of_birth       DATE         NULL,
    state_id            INT UNSIGNED NULL,
    lga_id              INT UNSIGNED NULL,
    ward_id             INT UNSIGNED NULL,
    polling_unit_id     INT UNSIGNED NULL,
    campaign_area_id    INT UNSIGNED NULL,
    address             VARCHAR(255) NULL,
    registration_date   DATE         NOT NULL,
    registration_source VARCHAR(50)  NULL,
    consent_given       TINYINT(1)   NOT NULL DEFAULT 0,
    consent_note        VARCHAR(255) NULL,
    contact_status      VARCHAR(30)  NOT NULL DEFAULT 'new',
    follow_up_status    VARCHAR(30)  NOT NULL DEFAULT 'none',
    communication_pref  VARCHAR(30)  NULL,
    support_level       VARCHAR(30)  NULL,
    assigned_agent_id   INT UNSIGNED NULL,
    reference           VARCHAR(100) NULL,
    notes               TEXT         NULL,
    created_by          INT UNSIGNED NULL,
    created_at          TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at          DATETIME     NULL,
    CONSTRAINT fk_sup_campaign FOREIGN KEY (campaign_id)      REFERENCES campaigns(id)       ON DELETE CASCADE,
    CONSTRAINT fk_sup_state    FOREIGN KEY (state_id)         REFERENCES states(id)          ON DELETE SET NULL,
    CONSTRAINT fk_sup_lga      FOREIGN KEY (lga_id)           REFERENCES lgas(id)            ON DELETE SET NULL,
    CONSTRAINT fk_sup_ward     FOREIGN KEY (ward_id)          REFERENCES wards(id)           ON DELETE SET NULL,
    CONSTRAINT fk_sup_pu       FOREIGN KEY (polling_unit_id)  REFERENCES polling_units(id)   ON DELETE SET NULL,
    CONSTRAINT fk_sup_area     FOREIGN KEY (campaign_area_id) REFERENCES campaign_areas(id)  ON DELETE SET NULL,
    CONSTRAINT fk_sup_agent    FOREIGN KEY (assigned_agent_id) REFERENCES agents(id)          ON DELETE SET NULL,
    CONSTRAINT fk_sup_created  FOREIGN KEY (created_by)       REFERENCES users(id)            ON DELETE SET NULL,
    INDEX idx_sup_campaign (campaign_id),
    INDEX idx_sup_phone (phone),
    INDEX idx_sup_lga (lga_id),
    INDEX idx_sup_ward (ward_id),
    INDEX idx_sup_status (contact_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS supporter_contacts (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    supporter_id INT UNSIGNED NOT NULL,
    contact_type VARCHAR(30)  NOT NULL,
    value        VARCHAR(190) NOT NULL,
    is_primary   TINYINT(1)   NOT NULL DEFAULT 0,
    is_opt_out   TINYINT(1)   NOT NULL DEFAULT 0,
    created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_sc_supporter FOREIGN KEY (supporter_id) REFERENCES supporters(id) ON DELETE CASCADE,
    INDEX idx_sc_supporter (supporter_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contact_history (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    supporter_id INT UNSIGNED NOT NULL,
    user_id      INT UNSIGNED NULL,
    action       VARCHAR(50)  NOT NULL,
    details      VARCHAR(500) NULL,
    created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ch_supporter FOREIGN KEY (supporter_id) REFERENCES supporters(id) ON DELETE CASCADE,
    CONSTRAINT fk_ch_user      FOREIGN KEY (user_id)      REFERENCES users(id)      ON DELETE SET NULL,
    INDEX idx_ch_supporter (supporter_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
