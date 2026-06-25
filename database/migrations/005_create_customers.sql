-- ColisTrak v2 — Migration 005 : Customers (expéditeurs) + lien parcels
-- Compatible legacy : pas de FK vers countries si table absente

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS customers (
    id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_code       VARCHAR(20) NULL,
    type                ENUM('individual','company') NOT NULL DEFAULT 'individual',
    full_name           VARCHAR(150) NOT NULL,
    phone               VARCHAR(20) NOT NULL,
    phone_normalized    VARCHAR(20) NOT NULL,
    email               VARCHAR(120) NULL,
    id_document_type    VARCHAR(30) NULL,
    id_document_number  VARCHAR(50) NULL,
    status              ENUM('active','blocked','archived') NOT NULL DEFAULT 'active',
    user_id             BIGINT UNSIGNED NULL,
    preferred_agency_id INT UNSIGNED NULL,
    notes               TEXT NULL,
    created_by          BIGINT UNSIGNED NULL,
    created_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uq_customers_code (customer_code),
    UNIQUE KEY uq_customers_user (user_id),
    KEY idx_customers_phone (phone_normalized),
    KEY idx_customers_name (full_name),
    KEY idx_customers_email (email),
    KEY idx_customers_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customer_addresses (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id     BIGINT UNSIGNED NOT NULL,
    label           VARCHAR(50) NULL DEFAULT 'primary',
    address_line1   VARCHAR(255) NOT NULL,
    address_line2   VARCHAR(255) NULL,
    city            VARCHAR(80) NOT NULL,
    state_region    VARCHAR(80) NULL,
    postal_code     VARCHAR(20) NULL,
    country_code    CHAR(2) NOT NULL DEFAULT 'CI',
    is_primary      TINYINT(1) NOT NULL DEFAULT 1,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    KEY idx_ca_customer (customer_id),
    KEY idx_ca_primary (customer_id, is_primary),
    CONSTRAINT fk_ca_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- parcels.sender_customer_id (nullable during backfill)
SET @col_exists := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'parcels' AND COLUMN_NAME = 'sender_customer_id'
);
SET @sql := IF(@col_exists = 0,
    'ALTER TABLE parcels ADD COLUMN sender_customer_id BIGINT UNSIGNED NULL AFTER id, ADD KEY idx_parcels_sender_customer (sender_customer_id)',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @fk_exists := (
    SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'parcels' AND CONSTRAINT_NAME = 'fk_parcels_sender_customer'
);
SET @sql := IF(@fk_exists = 0,
    'ALTER TABLE parcels ADD CONSTRAINT fk_parcels_sender_customer FOREIGN KEY (sender_customer_id) REFERENCES customers(id)',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- users.customer_id (lien compte optionnel)
SET @col_exists := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'customer_id'
);
SET @sql := IF(@col_exists = 0,
    'ALTER TABLE users ADD COLUMN customer_id BIGINT UNSIGNED NULL AFTER role_id, ADD UNIQUE KEY uq_users_customer (customer_id)',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET FOREIGN_KEY_CHECKS = 1;
