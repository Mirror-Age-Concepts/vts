-- VTS — Part 3: Geography
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS states (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL UNIQUE,
    code       VARCHAR(10)  NULL,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS lgas (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    state_id   INT UNSIGNED NOT NULL,
    name       VARCHAR(150) NOT NULL,
    code       VARCHAR(20)  NULL,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_lga_state FOREIGN KEY (state_id) REFERENCES states(id) ON DELETE CASCADE,
    UNIQUE KEY uq_lga (state_id, name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS wards (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    lga_id     INT UNSIGNED NOT NULL,
    name       VARCHAR(190) NOT NULL,
    code       VARCHAR(20)  NULL,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ward_lga FOREIGN KEY (lga_id) REFERENCES lgas(id) ON DELETE CASCADE,
    UNIQUE KEY uq_ward (lga_id, name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS polling_units (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ward_id    INT UNSIGNED NOT NULL,
    name       VARCHAR(190) NOT NULL,
    code       VARCHAR(50)  NOT NULL UNIQUE,
    registered_voters INT UNSIGNED NULL,
    latitude   DECIMAL(10,7) NULL,
    longitude  DECIMAL(10,7) NULL,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pu_ward FOREIGN KEY (ward_id) REFERENCES wards(id) ON DELETE CASCADE,
    INDEX idx_pu_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS campaign_areas (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    campaign_id INT UNSIGNED NOT NULL,
    name        VARCHAR(190) NOT NULL,
    description VARCHAR(255) NULL,
    state_id    INT UNSIGNED NULL,
    lga_id      INT UNSIGNED NULL,
    ward_id     INT UNSIGNED NULL,
    latitude    DECIMAL(10,7) NULL,
    longitude   DECIMAL(10,7) NULL,
    radius_m    INT UNSIGNED NULL,
    status      VARCHAR(20) NOT NULL DEFAULT 'active',
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_area_campaign FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE CASCADE,
    CONSTRAINT fk_area_state    FOREIGN KEY (state_id)    REFERENCES states(id)    ON DELETE SET NULL,
    CONSTRAINT fk_area_lga      FOREIGN KEY (lga_id)      REFERENCES lgas(id)      ON DELETE SET NULL,
    CONSTRAINT fk_area_ward     FOREIGN KEY (ward_id)     REFERENCES wards(id)     ON DELETE SET NULL,
    INDEX idx_area_campaign (campaign_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_geographies (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,
    state_id   INT UNSIGNED NULL,
    lga_id     INT UNSIGNED NULL,
    ward_id    INT UNSIGNED NULL,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ug_user  FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE,
    CONSTRAINT fk_ug_state FOREIGN KEY (state_id) REFERENCES states(id) ON DELETE CASCADE,
    CONSTRAINT fk_ug_lga   FOREIGN KEY (lga_id)   REFERENCES lgas(id)   ON DELETE CASCADE,
    CONSTRAINT fk_ug_ward  FOREIGN KEY (ward_id)  REFERENCES wards(id)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
