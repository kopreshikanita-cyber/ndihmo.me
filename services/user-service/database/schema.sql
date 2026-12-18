CREATE DATABASE IF NOT EXISTS ndihmo_users CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ndihmo_users;

DROP TABLE IF EXISTS verifications;
DROP TABLE IF EXISTS users;

-- Profili publik i çdo llogarie; id është i njëjti me accounts.id në auth-service.
CREATE TABLE users (
    id                   INT UNSIGNED PRIMARY KEY,
    full_name            VARCHAR(120) NOT NULL,
    email                VARCHAR(150) NOT NULL UNIQUE,
    phone                VARCHAR(30) NULL,
    city                 VARCHAR(80) NOT NULL,
    address              VARCHAR(200) NULL,
    personal_number      VARCHAR(20) NULL,
    birth_date           DATE NULL,
    household_size       TINYINT UNSIGNED NULL,
    bio                  VARCHAR(500) NULL,
    role                 ENUM('requester','donor','admin') NOT NULL DEFAULT 'requester',
    verification_status  ENUM('not_required','unverified','pending','verified','rejected') NOT NULL DEFAULT 'unverified',
    created_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_role (role),
    INDEX idx_city (city),
    INDEX idx_verification (verification_status)
) ENGINE=InnoDB;

CREATE TABLE verifications (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id          INT UNSIGNED NOT NULL,
    document_type    ENUM('leternjoftim','pasaporte','leje_vozitjeje') NOT NULL,
    document_number  VARCHAR(30) NOT NULL,
    household_size   TINYINT UNSIGNED NOT NULL,
    monthly_income   DECIMAL(10,2) NOT NULL DEFAULT 0,
    social_status    ENUM('asistence_sociale','i_papune','pensionist','familje_njeprinderore','person_me_aftesi_te_kufizuara','tjeter') NOT NULL,
    notes            VARCHAR(1000) NULL,
    status           ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    admin_note       VARCHAR(500) NULL,
    reviewed_by      INT UNSIGNED NULL,
    reviewed_at      DATETIME NULL,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user (user_id),
    INDEX idx_status (status),
    CONSTRAINT fk_verification_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
