-- VTS — Part 6: Canvassing & Follow-ups
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS canvassing (
    id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    campaign_id          INT UNSIGNED NOT NULL,
    supporter_id         INT UNSIGNED NULL,
    agent_id             INT UNSIGNED NULL,
    user_id              INT UNSIGNED NULL,
    activity_date        DATETIME     NOT NULL,
    activity_type        VARCHAR(50)  NOT NULL DEFAULT 'door_knock',
    outcome              VARCHAR(50)  NOT NULL,
    outcome_detail       VARCHAR(500) NULL,
    notes                TEXT         NULL,
    location_lat         DECIMAL(10,7) NULL,
    location_lng         DECIMAL(10,7) NULL,
    follow_up_required   TINYINT(1)   NOT NULL DEFAULT 0,
    created_by           INT UNSIGNED NULL,
    created_at           TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_can_campaign  FOREIGN KEY (campaign_id)  REFERENCES campaigns(id)  ON DELETE CASCADE,
    CONSTRAINT fk_can_supporter FOREIGN KEY (supporter_id) REFERENCES supporters(id) ON DELETE SET NULL,
    CONSTRAINT fk_can_agent     FOREIGN KEY (agent_id)     REFERENCES agents(id)     ON DELETE SET NULL,
    CONSTRAINT fk_can_user      FOREIGN KEY (user_id)      REFERENCES users(id)      ON DELETE SET NULL,
    CONSTRAINT fk_can_created   FOREIGN KEY (created_by)   REFERENCES users(id)      ON DELETE SET NULL,
    INDEX idx_can_campaign (campaign_id),
    INDEX idx_can_supporter (supporter_id),
    INDEX idx_can_agent (agent_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS followups (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    campaign_id         INT UNSIGNED NOT NULL,
    supporter_id        INT UNSIGNED NOT NULL,
    canvassing_id       INT UNSIGNED NULL,
    assigned_to_agent_id INT UNSIGNED NULL,
    assigned_to_user_id INT UNSIGNED NULL,
    title               VARCHAR(190) NOT NULL,
    description         TEXT         NULL,
    priority            VARCHAR(20)  NOT NULL DEFAULT 'normal',
    due_date            DATE         NULL,
    reminder_at         DATETIME     NULL,
    status              VARCHAR(20)  NOT NULL DEFAULT 'pending',
    started_at          DATETIME     NULL,
    result              VARCHAR(500) NULL,
    completed_at        DATETIME     NULL,
    cancelled_at        DATETIME     NULL,
    cancelled_reason    VARCHAR(500) NULL,
    created_by          INT UNSIGNED NULL,
    created_at          TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_fu_campaign  FOREIGN KEY (campaign_id)   REFERENCES campaigns(id)  ON DELETE CASCADE,
    CONSTRAINT fk_fu_supporter FOREIGN KEY (supporter_id)  REFERENCES supporters(id) ON DELETE CASCADE,
    CONSTRAINT fk_fu_canvass   FOREIGN KEY (canvassing_id) REFERENCES canvassing(id) ON DELETE SET NULL,
    CONSTRAINT fk_fu_agent     FOREIGN KEY (assigned_to_agent_id) REFERENCES agents(id) ON DELETE SET NULL,
    CONSTRAINT fk_fu_user      FOREIGN KEY (assigned_to_user_id)  REFERENCES users(id)  ON DELETE SET NULL,
    CONSTRAINT fk_fu_created   FOREIGN KEY (created_by)    REFERENCES users(id)      ON DELETE SET NULL,
    INDEX idx_fu_status (status),
    INDEX idx_fu_supporter (supporter_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
