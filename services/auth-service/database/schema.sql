CREATE DATABASE IF NOT EXISTS ndihmo_auth CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ndihmo_auth;

DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS revoked_tokens;
DROP TABLE IF EXISTS accounts;

CREATE TABLE accounts (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email          VARCHAR(150) NOT NULL UNIQUE,
    password_hash  VARCHAR(255) NOT NULL,
    role           ENUM('requester','donor','admin') NOT NULL DEFAULT 'requester',
    status         ENUM('active','blocked') NOT NULL DEFAULT 'active',
    last_login_at  DATETIME NULL,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_role (role)
) ENGINE=InnoDB;

CREATE TABLE revoked_tokens (
    jti         CHAR(32) PRIMARY KEY,
    account_id  INT UNSIGNED NOT NULL,
    expires_at  DATETIME NOT NULL,
    revoked_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_expires (expires_at)
) ENGINE=InnoDB;

CREATE TABLE login_attempts (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email         VARCHAR(150) NOT NULL,
    success       TINYINT(1) NOT NULL DEFAULT 0,
    ip_address    VARCHAR(45) NULL,
    attempted_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email_time (email, attempted_at)
) ENGINE=InnoDB;
