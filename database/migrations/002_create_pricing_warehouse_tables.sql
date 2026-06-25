-- ColisTrak v2 — Migration 002 : Tarification & entrepôts
-- MySQL 8.0+

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- --------------------------------------------------------
-- Zones tarifaires (regroupement géographique)
-- --------------------------------------------------------

CREATE TABLE pricing_zones (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code            VARCHAR(20) NOT NULL COMMENT 'Ex: WAF-WEST, NIG-Lagos',
    name            VARCHAR(100) NOT NULL,
    country_id      SMALLINT UNSIGNED NULL,
    description     VARCHAR(255) NULL,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_pricing_zones_code (code),
    KEY idx_pricing_zones_country (country_id),
    CONSTRAINT fk_pz_country FOREIGN KEY (country_id) REFERENCES countries(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pricing_zone_agencies (
    zone_id         INT UNSIGNED NOT NULL,
    agency_id       INT UNSIGNED NOT NULL,
    PRIMARY KEY (zone_id, agency_id),
    CONSTRAINT fk_pza_zone   FOREIGN KEY (zone_id)   REFERENCES pricing_zones(id) ON DELETE CASCADE,
    CONSTRAINT fk_pza_agency FOREIGN KEY (agency_id) REFERENCES agencies(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE parcel_types (
    id              TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code            VARCHAR(30) NOT NULL COMMENT 'standard, fragile, express, document',
    name            VARCHAR(50) NOT NULL,
    surcharge_pct   DECIMAL(5,2) NOT NULL DEFAULT 0.00 COMMENT 'Majoration % sur tarif base',
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY uq_parcel_types_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pricing_tariffs (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    origin_zone_id      INT UNSIGNED NOT NULL,
    destination_zone_id INT UNSIGNED NOT NULL,
    parcel_type_id      TINYINT UNSIGNED NOT NULL DEFAULT 1,
    currency_id         TINYINT UNSIGNED NOT NULL,
    base_price          DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    price_per_kg        DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    price_per_m3        DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    min_price           DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    is_active           TINYINT(1) NOT NULL DEFAULT 1,
    valid_from          DATE NULL,
    valid_until         DATE NULL,
    created_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_tariff_route_type (origin_zone_id, destination_zone_id, parcel_type_id, currency_id),
    KEY idx_tariffs_zones (origin_zone_id, destination_zone_id),
    CONSTRAINT fk_tariff_origin  FOREIGN KEY (origin_zone_id)      REFERENCES pricing_zones(id),
    CONSTRAINT fk_tariff_dest    FOREIGN KEY (destination_zone_id) REFERENCES pricing_zones(id),
    CONSTRAINT fk_tariff_type    FOREIGN KEY (parcel_type_id)      REFERENCES parcel_types(id),
    CONSTRAINT fk_tariff_currency FOREIGN KEY (currency_id)        REFERENCES currencies(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Entrepôts (WMS)
-- --------------------------------------------------------

CREATE TABLE warehouses (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    agency_id       INT UNSIGNED NOT NULL,
    name            VARCHAR(100) NOT NULL,
    code            VARCHAR(20) NOT NULL,
    address         TEXT NULL,
    capacity_m3     DECIMAL(10,2) NULL,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_warehouses_code (code),
    KEY idx_warehouses_agency (agency_id),
    CONSTRAINT fk_warehouses_agency FOREIGN KEY (agency_id) REFERENCES agencies(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE storage_zones (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    warehouse_id    INT UNSIGNED NOT NULL,
    name            VARCHAR(50) NOT NULL,
    code            VARCHAR(20) NOT NULL,
    zone_type       VARCHAR(30) NULL COMMENT 'transit, fragile, cold, bulk',
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_storage_zones_code (warehouse_id, code),
    KEY idx_storage_zones_warehouse (warehouse_id),
    CONSTRAINT fk_sz_warehouse FOREIGN KEY (warehouse_id) REFERENCES warehouses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE storage_slots (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    zone_id         INT UNSIGNED NOT NULL,
    name            VARCHAR(50) NOT NULL,
    code            VARCHAR(20) NOT NULL,
    status          ENUM('available','reserved','occupied','damaged') NOT NULL DEFAULT 'available',
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_storage_slots_code (zone_id, code),
    KEY idx_storage_slots_status (zone_id, status),
    CONSTRAINT fk_ss_zone FOREIGN KEY (zone_id) REFERENCES storage_zones(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
