CREATE DATABASE IF NOT EXISTS ndihmo_requests CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ndihmo_requests;

DROP TABLE IF EXISTS request_status_history;
DROP TABLE IF EXISTS help_requests;
DROP TABLE IF EXISTS categories;

CREATE TABLE categories (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug         VARCHAR(40) NOT NULL UNIQUE,
    name         VARCHAR(80) NOT NULL,
    description  VARCHAR(200) NOT NULL,
    icon         VARCHAR(30) NOT NULL,
    sort_order   TINYINT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE help_requests (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id             INT UNSIGNED NOT NULL,
    requester_name      VARCHAR(120) NOT NULL,
    requester_verified  TINYINT(1) NOT NULL DEFAULT 0,
    category_id         INT UNSIGNED NOT NULL,
    title               VARCHAR(150) NOT NULL,
    description         TEXT NOT NULL,
    quantity            VARCHAR(120) NULL,
    amount_needed       DECIMAL(10,2) NULL,
    urgency             ENUM('low','medium','high') NOT NULL DEFAULT 'medium',
    city                VARCHAR(80) NOT NULL,
    address             VARCHAR(200) NULL,
    household_size      TINYINT UNSIGNED NOT NULL DEFAULT 1,
    contact_phone       VARCHAR(30) NULL,
    status              ENUM('pending','approved','rejected','in_progress','fulfilled','closed') NOT NULL DEFAULT 'pending',
    admin_note          VARCHAR(500) NULL,
    reviewed_by         INT UNSIGNED NULL,
    reviewed_at         DATETIME NULL,
    created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_user (user_id),
    INDEX idx_status (status),
    INDEX idx_category (category_id),
    INDEX idx_city (city),
    CONSTRAINT fk_request_category FOREIGN KEY (category_id) REFERENCES categories(id)
) ENGINE=InnoDB;

CREATE TABLE request_status_history (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    request_id       INT UNSIGNED NOT NULL,
    old_status       VARCHAR(20) NULL,
    new_status       VARCHAR(20) NOT NULL,
    note             VARCHAR(500) NULL,
    changed_by       INT UNSIGNED NOT NULL,
    changed_by_role  ENUM('requester','donor','admin','system') NOT NULL,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_request (request_id),
    CONSTRAINT fk_rhistory_request FOREIGN KEY (request_id) REFERENCES help_requests(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Ikonat korrespondojnë me UI.icons në frontend (clothes, food, money, box).
INSERT INTO categories (id, slug, name, description, icon, sort_order) VALUES
(1, 'veshje',     'Veshje dhe këpucë',  'Veshje, këpucë dhe batanije për të gjitha moshat.',               'clothes', 1),
(2, 'ushqim',     'Ushqim',             'Pako ushqimore, produkte bazë dhe ushqim për fëmijë.',            'food',    2),
(3, 'financiare', 'Ndihmë financiare',  'Pagesa faturash, qiraje ose shpenzime urgjente.',                 'money',   3),
(4, 'tjera',      'Të tjera',           'Ngrohje, barna, higjienë dhe nevoja të tjera themelore.',         'box',     4);
