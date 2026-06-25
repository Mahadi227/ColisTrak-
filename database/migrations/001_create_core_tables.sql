-- ColisTrak v2 — Migration 001 : Core (pays, devises, agences, RBAC)
-- MySQL 8.0+ · utf8mb4 · InnoDB

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- --------------------------------------------------------
-- Géographie & devises
-- --------------------------------------------------------

CREATE TABLE countries (
    id              SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code            CHAR(2) NOT NULL COMMENT 'ISO 3166-1 alpha-2',
    code_alpha3     CHAR(3) NOT NULL COMMENT 'ISO 3166-1 alpha-3',
    name            VARCHAR(100) NOT NULL,
    phone_prefix    VARCHAR(8) NULL,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_countries_code (code),
    UNIQUE KEY uq_countries_code3 (code_alpha3)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE currencies (
    id              TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code            CHAR(3) NOT NULL COMMENT 'ISO 4217',
    name            VARCHAR(50) NOT NULL,
    symbol          VARCHAR(10) NOT NULL,
    decimal_places  TINYINT UNSIGNED NOT NULL DEFAULT 2,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_currencies_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE exchange_rates (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    from_currency_id    TINYINT UNSIGNED NOT NULL,
    to_currency_id      TINYINT UNSIGNED NOT NULL,
    rate                DECIMAL(18,8) NOT NULL,
    effective_date      DATE NOT NULL,
    created_by          BIGINT UNSIGNED NULL,
    created_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_exchange_pair_date (from_currency_id, to_currency_id, effective_date),
    CONSTRAINT fk_exchange_from FOREIGN KEY (from_currency_id) REFERENCES currencies(id),
    CONSTRAINT fk_exchange_to   FOREIGN KEY (to_currency_id)   REFERENCES currencies(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Agences multi-pays
-- --------------------------------------------------------

CREATE TABLE agencies (
    id                      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    parent_agency_id        INT UNSIGNED NULL,
    country_id              SMALLINT UNSIGNED NOT NULL,
    currency_id             TINYINT UNSIGNED NOT NULL,
    name                    VARCHAR(100) NOT NULL,
    code                    VARCHAR(20) NOT NULL COMMENT 'Ex: AG-ABJ1',
    type                    ENUM('hub','branch','partner') NOT NULL DEFAULT 'branch',
    address                 TEXT NULL,
    city                    VARCHAR(80) NULL,
    phone                   VARCHAR(20) NULL,
    email                   VARCHAR(100) NULL,
    timezone                VARCHAR(50) NOT NULL DEFAULT 'Africa/Abidjan',
    validation_threshold    DECIMAL(12,2) NULL COMMENT 'Montant au-delà duquel validation Manager requise',
    is_active               TINYINT(1) NOT NULL DEFAULT 1,
    created_at              TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at              TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_agencies_code (code),
    KEY idx_agencies_country (country_id),
    KEY idx_agencies_parent (parent_agency_id),
    CONSTRAINT fk_agencies_country  FOREIGN KEY (country_id)  REFERENCES countries(id),
    CONSTRAINT fk_agencies_currency FOREIGN KEY (currency_id) REFERENCES currencies(id),
    CONSTRAINT fk_agencies_parent   FOREIGN KEY (parent_agency_id) REFERENCES agencies(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- RBAC
-- --------------------------------------------------------

CREATE TABLE roles (
    id              TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(50) NOT NULL,
    slug            VARCHAR(50) NOT NULL COMMENT 'super_admin, manager, agent, cashier, driver, client',
    description     VARCHAR(255) NULL,
    is_system       TINYINT(1) NOT NULL DEFAULT 0,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_roles_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE permissions (
    id              SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(100) NOT NULL,
    slug            VARCHAR(100) NOT NULL COMMENT 'parcels.create',
    module          VARCHAR(50) NOT NULL,
    description     VARCHAR(255) NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_permissions_slug (slug),
    KEY idx_permissions_module (module)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE role_permissions (
    role_id         TINYINT UNSIGNED NOT NULL,
    permission_id   SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (role_id, permission_id),
    CONSTRAINT fk_rp_role       FOREIGN KEY (role_id)       REFERENCES roles(id) ON DELETE CASCADE,
    CONSTRAINT fk_rp_permission FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE users (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    agency_id       INT UNSIGNED NULL COMMENT 'NULL = Super Admin global',
    role_id         TINYINT UNSIGNED NOT NULL,
    first_name      VARCHAR(50) NOT NULL,
    last_name       VARCHAR(50) NOT NULL,
    email           VARCHAR(100) NOT NULL,
    password_hash   VARCHAR(255) NOT NULL,
    phone           VARCHAR(20) NULL,
    locale          CHAR(2) NOT NULL DEFAULT 'fr',
    status          ENUM('active','inactive','suspended') NOT NULL DEFAULT 'active',
    last_login_at   TIMESTAMP NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_agency (agency_id),
    KEY idx_users_role (role_id),
    KEY idx_users_status (status),
    CONSTRAINT fk_users_agency FOREIGN KEY (agency_id) REFERENCES agencies(id) ON DELETE SET NULL,
    CONSTRAINT fk_users_role   FOREIGN KEY (role_id)   REFERENCES roles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Paramètres système
-- --------------------------------------------------------

CREATE TABLE system_settings (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    setting_key     VARCHAR(100) NOT NULL,
    setting_value   TEXT NOT NULL,
    setting_group   VARCHAR(50) NOT NULL DEFAULT 'general',
    is_encrypted    TINYINT(1) NOT NULL DEFAULT 0,
    updated_by      BIGINT UNSIGNED NULL,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_settings_key (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
