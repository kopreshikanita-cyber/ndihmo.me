CREATE DATABASE IF NOT EXISTS ndihmo_distribution CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ndihmo_distribution;

DROP TABLE IF EXISTS distribution_logs;
DROP TABLE IF EXISTS distributions;

CREATE TABLE distributions (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    request_id        INT UNSIGNED NOT NULL,
    request_title     VARCHAR(150) NOT NULL,
    beneficiary_name  VARCHAR(120) NOT NULL,
    city              VARCHAR(80) NOT NULL,
    donation_id       INT UNSIGNED NULL,
    status            ENUM('planned','in_transit','delivered','failed') NOT NULL DEFAULT 'planned',
    scheduled_date    DATE NOT NULL,
    delivered_at      DATETIME NULL,
    location          VARCHAR(200) NOT NULL,
    volunteer_name    VARCHAR(120) NOT NULL,
    volunteer_phone   VARCHAR(25) NULL,
    notes             TEXT NULL,
    created_by        INT UNSIGNED NOT NULL,
    created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_request (request_id),
    INDEX idx_donation (donation_id),
    INDEX idx_status (status)
) ENGINE=InnoDB;

CREATE TABLE distribution_logs (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    distribution_id  INT UNSIGNED NOT NULL,
    status           VARCHAR(20) NOT NULL,
    note             VARCHAR(500) NULL,
    changed_by       INT UNSIGNED NOT NULL,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_log_distribution FOREIGN KEY (distribution_id) REFERENCES distributions(id) ON DELETE CASCADE
) ENGINE=InnoDB;
