CREATE DATABASE IF NOT EXISTS ndihmo_admin CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ndihmo_admin;

DROP TABLE IF EXISTS audit_log;
DROP TABLE IF EXISTS contact_messages;

CREATE TABLE audit_log (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id     INT UNSIGNED NOT NULL,
    admin_email  VARCHAR(150) NULL,
    action       VARCHAR(60) NOT NULL,
    target_type  VARCHAR(30) NOT NULL,
    target_id    INT UNSIGNED NULL,
    details      TEXT NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_target (target_type, target_id)
) ENGINE=InnoDB;

CREATE TABLE contact_messages (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(120) NOT NULL,
    email       VARCHAR(150) NOT NULL,
    phone       VARCHAR(25) NULL,
    subject     VARCHAR(150) NOT NULL,
    message     TEXT NOT NULL,
    ip_address  VARCHAR(45) NULL,
    is_read     TINYINT(1) NOT NULL DEFAULT 0,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
