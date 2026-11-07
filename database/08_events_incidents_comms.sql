-- VTS — Part 8: Events, Incidents, Communications
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS events (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    campaign_id      INT UNSIGNED NOT NULL,
    name             VARCHAR(190) NOT NULL,
    event_type       VARCHAR(50)  NOT NULL DEFAULT 'community_meeting',
    venue            VARCHAR(255) NULL,
    starts_at        DATETIME     NOT NULL,
    ends_at          DATETIME     NULL,
    coordinator_id   INT UNSIGNED NULL,
    expected_attendance INT UNSIGNED NULL,
    status           VARCHAR(20)  NOT NULL DEFAULT 'scheduled',
    report           TEXT         NULL,
    created_by       INT UNSIGNED NULL,
    created_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_ev_campaign    FOREIGN KEY (campaign_id)    REFERENCES campaigns(id) ON DELETE CASCADE,
    CONSTRAINT fk_ev_coordinator FOREIGN KEY (coordinator_id) REFERENCES users(id)     ON DELETE SET NULL,
    CONSTRAINT fk_ev_created     FOREIGN KEY (created_by)     REFERENCES users(id)     ON DELETE SET NULL,
    INDEX idx_ev_campaign (campaign_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS event_attendance (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    event_id   INT UNSIGNED NOT NULL,
    supporter_id INT UNSIGNED NULL,
    agent_id   INT UNSIGNED NULL,
    attended   TINYINT(1)   NOT NULL DEFAULT 0,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ea_event     FOREIGN KEY (event_id)     REFERENCES events(id)      ON DELETE CASCADE,
    CONSTRAINT fk_ea_supporter FOREIGN KEY (supporter_id) REFERENCES supporters(id)  ON DELETE CASCADE,
    CONSTRAINT fk_ea_agent     FOREIGN KEY (agent_id)     REFERENCES agents(id)      ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS incidents (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    campaign_id    INT UNSIGNED NOT NULL,
    category       VARCHAR(50)  NOT NULL,
    severity       VARCHAR(20)  NOT NULL DEFAULT 'medium',
    title          VARCHAR(190) NOT NULL,
    description    TEXT         NULL,
    location       VARCHAR(255) NULL,
    latitude       DECIMAL(10,7) NULL,
    longitude      DECIMAL(10,7) NULL,
    reported_by    INT UNSIGNED NULL,
    reported_by_agent_id INT UNSIGNED NULL,
    status         VARCHAR(20)  NOT NULL DEFAULT 'open',
    escalated_to   INT UNSIGNED NULL,
    resolution     VARCHAR(500) NULL,
    resolved_at    DATETIME     NULL,
    created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_inc_campaign FOREIGN KEY (campaign_id)    REFERENCES campaigns(id) ON DELETE CASCADE,
    CONSTRAINT fk_inc_reporter FOREIGN KEY (reported_by)    REFERENCES users(id)     ON DELETE SET NULL,
    CONSTRAINT fk_inc_agent    FOREIGN KEY (reported_by_agent_id) REFERENCES agents(id) ON DELETE SET NULL,
    CONSTRAINT fk_inc_esc      FOREIGN KEY (escalated_to)   REFERENCES users(id)     ON DELETE SET NULL,
    INDEX idx_inc_campaign (campaign_id),
    INDEX idx_inc_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS communications (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    campaign_id   INT UNSIGNED NOT NULL,
    channel       VARCHAR(30)  NOT NULL COMMENT 'sms, whatsapp, email, push',
    subject       VARCHAR(190) NULL,
    body          TEXT         NULL,
    template_id   INT UNSIGNED NULL,
    recipient_count INT UNSIGNED NOT NULL DEFAULT 0,
    status        VARCHAR(20)  NOT NULL DEFAULT 'draft' COMMENT 'draft, pending_approval, approved, sent, partially_sent, failed',
    scheduled_for DATETIME     NULL,
    sent_at       DATETIME     NULL,
    approved_by   INT UNSIGNED NULL,
    created_by    INT UNSIGNED NULL,
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_com_campaign FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE CASCADE,
    CONSTRAINT fk_com_approved FOREIGN KEY (approved_by) REFERENCES users(id)     ON DELETE SET NULL,
    CONSTRAINT fk_com_created  FOREIGN KEY (created_by)  REFERENCES users(id)     ON DELETE SET NULL,
    INDEX idx_com_campaign (campaign_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS message_templates (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    campaign_id INT UNSIGNED NOT NULL,
    name        VARCHAR(190) NOT NULL,
    channel     VARCHAR(30)  NOT NULL,
    subject     VARCHAR(190) NULL,
    body        TEXT         NOT NULL,
    is_default  TINYINT(1)   NOT NULL DEFAULT 0,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_mt_campaign FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifications (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,
    title      VARCHAR(190) NOT NULL,
    message    VARCHAR(500) NULL,
    type       VARCHAR(30)  NOT NULL DEFAULT 'info',
    read_at    DATETIME     NULL,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_notif_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
