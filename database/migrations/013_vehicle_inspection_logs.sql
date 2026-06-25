-- ColisTrak — Driver vehicle pre-trip inspections

CREATE TABLE IF NOT EXISTS vehicle_inspection_logs (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vehicle_id      INT UNSIGNED NOT NULL,
    driver_id       BIGINT UNSIGNED NOT NULL,
    checklist_json  JSON NOT NULL,
    odometer_km     INT UNSIGNED NULL,
    notes           TEXT NULL,
    all_ok          TINYINT(1) NOT NULL DEFAULT 1,
    inspected_at    DATETIME NOT NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_vinsp_vehicle (vehicle_id, inspected_at),
    KEY idx_vinsp_driver (driver_id, inspected_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
