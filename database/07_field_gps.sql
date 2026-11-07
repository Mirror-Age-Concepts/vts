-- VTS — Part 7: Field Activity & GPS
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS field_activities (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    campaign_id   INT UNSIGNED NOT NULL,
    agent_id      INT UNSIGNED NOT NULL,
    activity_type VARCHAR(50)  NOT NULL DEFAULT 'field_work',
    status        VARCHAR(20)  NOT NULL DEFAULT 'started',
    started_at    DATETIME     NOT NULL,
    ended_at      DATETIME     NULL,
    notes         TEXT         NULL,
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_fa_campaign FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE CASCADE,
    CONSTRAINT fk_fa_agent    FOREIGN KEY (agent_id)    REFERENCES agents(id)    ON DELETE CASCADE,
    INDEX idx_fa_agent (agent_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS gps_logs (
    id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    field_activity_id  INT UNSIGNED NULL,
    agent_id           INT UNSIGNED NULL,
    user_id            INT UNSIGNED NULL,
    latitude           DECIMAL(10,7) NOT NULL,
    longitude          DECIMAL(10,7) NOT NULL,
    accuracy_m         DECIMAL(8,2)  NULL,
    captured_at        DATETIME      NOT NULL,
    source             VARCHAR(20)   NOT NULL DEFAULT 'device',
    created_at         TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_gps_field FOREIGN KEY (field_activity_id) REFERENCES field_activities(id) ON DELETE CASCADE,
    CONSTRAINT fk_gps_agent FOREIGN KEY (agent_id) REFERENCES agents(id) ON DELETE SET NULL,
    CONSTRAINT fk_gps_user  FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE SET NULL,
    INDEX idx_gps_agent (agent_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
