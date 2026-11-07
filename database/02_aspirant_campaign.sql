-- VTS — Part 2: Aspirant & Campaign
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS aspirants (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name    VARCHAR(190) NOT NULL,
    position     VARCHAR(150) NOT NULL,
    constituency VARCHAR(190) NULL,
    biography    TEXT         NULL,
    slogan       VARCHAR(255) NULL,
    photo_path   VARCHAR(255) NULL,
    logo_path    VARCHAR(255) NULL,
    phone        VARCHAR(30)  NULL,
    email        VARCHAR(190) NULL,
    social_links TEXT         NULL,
    status       TINYINT(1)   NOT NULL DEFAULT 1,
    created_by   INT UNSIGNED NULL,
    created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at   DATETIME     NULL,
    CONSTRAINT fk_aspirant_created FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS campaigns (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(190) NOT NULL,
    aspirant_id   INT UNSIGNED NULL,
    election_type VARCHAR(50)  NOT NULL DEFAULT 'general',
    position      VARCHAR(150) NOT NULL,
    start_date    DATE         NOT NULL,
    end_date      DATE         NULL,
    status        VARCHAR(20)  NOT NULL DEFAULT 'draft',
    description   TEXT         NULL,
    is_primary    TINYINT(1)   NOT NULL DEFAULT 0,
    created_by    INT UNSIGNED NULL,
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at    DATETIME     NULL,
    CONSTRAINT fk_camp_aspirant FOREIGN KEY (aspirant_id) REFERENCES aspirants(id) ON DELETE SET NULL,
    CONSTRAINT fk_camp_created  FOREIGN KEY (created_by)  REFERENCES users(id)    ON DELETE SET NULL,
    INDEX idx_camp_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
