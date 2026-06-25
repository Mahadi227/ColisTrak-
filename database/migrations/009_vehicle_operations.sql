-- ColisTrak — Vehicle operations: insurance, maintenance, fuel, mileage

CREATE TABLE IF NOT EXISTS vehicle_insurance (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vehicle_id      INT UNSIGNED NOT NULL,
    provider        VARCHAR(100) NOT NULL,
    policy_number   VARCHAR(80) NOT NULL,
    coverage_type   VARCHAR(50) NOT NULL DEFAULT 'comprehensive',
    premium_amount  DECIMAL(12,2) NULL,
    currency_code   VARCHAR(3) NOT NULL DEFAULT 'XOF',
    start_date      DATE NOT NULL,
    end_date        DATE NOT NULL,
    status          ENUM('active','expired','cancelled') NOT NULL DEFAULT 'active',
    notes           TEXT NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_vins_vehicle (vehicle_id, end_date),
    KEY idx_vins_status (status, end_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS vehicle_maintenance_logs (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vehicle_id      INT UNSIGNED NOT NULL,
    maintenance_type VARCHAR(50) NOT NULL DEFAULT 'service',
    title           VARCHAR(120) NOT NULL,
    description     TEXT NULL,
    vendor          VARCHAR(100) NULL,
    cost_amount     DECIMAL(12,2) NULL,
    currency_code   VARCHAR(3) NOT NULL DEFAULT 'XOF',
    odometer_km     INT UNSIGNED NULL,
    performed_at    DATE NOT NULL,
    next_due_date   DATE NULL,
    next_due_km     INT UNSIGNED NULL,
    status          ENUM('scheduled','completed','cancelled') NOT NULL DEFAULT 'completed',
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_vmaint_vehicle (vehicle_id, performed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS vehicle_fuel_logs (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vehicle_id      INT UNSIGNED NOT NULL,
    fuel_type       VARCHAR(30) NOT NULL DEFAULT 'diesel',
    liters          DECIMAL(10,2) NOT NULL,
    cost_amount     DECIMAL(12,2) NULL,
    currency_code   VARCHAR(3) NOT NULL DEFAULT 'XOF',
    odometer_km     INT UNSIGNED NULL,
    station_name    VARCHAR(100) NULL,
    logged_at       DATETIME NOT NULL,
    notes           VARCHAR(255) NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_vfuel_vehicle (vehicle_id, logged_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS vehicle_mileage_logs (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vehicle_id      INT UNSIGNED NOT NULL,
    odometer_km     INT UNSIGNED NOT NULL,
    source          VARCHAR(30) NOT NULL DEFAULT 'manual',
    recorded_at     DATETIME NOT NULL,
    notes           VARCHAR(255) NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_vmile_vehicle (vehicle_id, recorded_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
