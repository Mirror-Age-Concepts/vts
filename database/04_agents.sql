-- VTS — Part 4: Agents
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS agents (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    campaign_id INT UNSIGNED NOT NULL,
    user_id     INT UNSIGNED NULL,
    agent_code  VARCHAR(30)  NOT NULL UNIQUE,
    full_name   VARCHAR(190) NOT NULL,
    phone       VARCHAR(30)  NOT NULL,
    email       VARCHAR(190) NULL,
    photo_path  VARCHAR(255) NULL,
    id_document VARCHAR(255) NULL,
    verified    TINYINT(1)   NOT NULL DEFAULT 0,
    status      VARCHAR(20)  NOT NULL DEFAULT 'pending',
    created_by  INT UNSIGNED NULL,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at  DATETIME     NULL,
    CONSTRAINT fk_agent_campaign FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE CASCADE,
    CONSTRAINT fk_agent_user     FOREIGN KEY (user_id)     REFERENCES users(id)     ON DELETE SET NULL,
    CONSTRAINT fk_agent_created  FOREIGN KEY (created_by)  REFERENCES users(id)     ON DELETE SET NULL,
    INDEX idx_agent_campaign (campaign_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS agent_assignments (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    agent_id         INT UNSIGNED NOT NULL,
    campaign_id      INT UNSIGNED NOT NULL,
    state_id         INT UNSIGNED NULL,
    lga_id           INT UNSIGNED NULL,
    ward_id          INT UNSIGNED NULL,
    polling_unit_id  INT UNSIGNED NULL,
    campaign_area_id INT UNSIGNED NULL,
    assigned_by      INT UNSIGNED NULL,
    assigned_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status           VARCHAR(20) NOT NULL DEFAULT 'active',
    CONSTRAINT fk_aa_agent FOREIGN KEY (agent_id)        REFERENCES agents(id)       ON DELETE CASCADE,
    CONSTRAINT fk_aa_camp  FOREIGN KEY (campaign_id)     REFERENCES campaigns(id)    ON DELETE CASCADE,
    CONSTRAINT fk_aa_state FOREIGN KEY (state_id)        REFERENCES states(id)       ON DELETE CASCADE,
    CONSTRAINT fk_aa_lga   FOREIGN KEY (lga_id)          REFERENCES lgas(id)         ON DELETE CASCADE,
    CONSTRAINT fk_aa_ward  FOREIGN KEY (ward_id)         REFERENCES wards(id)        ON DELETE CASCADE,
    CONSTRAINT fk_aa_pu    FOREIGN KEY (polling_unit_id) REFERENCES polling_units(id) ON DELETE CASCADE,
    CONSTRAINT fk_aa_area  FOREIGN KEY (campaign_area_id) REFERENCES campaign_areas(id) ON DELETE CASCADE,
    INDEX idx_aa_agent (agent_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
