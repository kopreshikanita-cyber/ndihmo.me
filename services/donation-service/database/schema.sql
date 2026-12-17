CREATE DATABASE IF NOT EXISTS ndihmo_donations CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ndihmo_donations;

DROP TABLE IF EXISTS donation_status_history;
DROP TABLE IF EXISTS donations;

CREATE TABLE donations (
    id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    donor_id           INT UNSIGNED NOT NULL,
    donor_name         VARCHAR(120) NOT NULL,
    request_id         INT UNSIGNED NOT NULL,
    request_title      VARCHAR(150) NOT NULL,
    type               ENUM('material','financial') NOT NULL,
    amount             DECIMAL(10,2) NULL,
    items_description  TEXT NULL,
    delivery_method    ENUM('dropoff','pickup') NULL,
    pickup_address     VARCHAR(200) NULL,
    message            VARCHAR(500) NULL,
    is_anonymous       TINYINT(1) NOT NULL DEFAULT 0,
    status             ENUM('pledged','confirmed','received','distributed','cancelled') NOT NULL DEFAULT 'pledged',
    admin_note         VARCHAR(500) NULL,
    created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_donor (donor_id),
    INDEX idx_request (request_id),
    INDEX idx_status (status)
) ENGINE=InnoDB;

CREATE TABLE donation_status_history (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    donation_id      INT UNSIGNED NOT NULL,
    old_status       VARCHAR(20) NULL,
    new_status       VARCHAR(20) NOT NULL,
    note             VARCHAR(500) NULL,
    changed_by       INT UNSIGNED NOT NULL,
    changed_by_role  ENUM('admin','donor','system') NOT NULL,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_dhistory_donation FOREIGN KEY (donation_id) REFERENCES donations(id) ON DELETE CASCADE
) ENGINE=InnoDB;
