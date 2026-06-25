-- ColisTrak — Warehouse portal queues & scan log
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS warehouse_sort_queue (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    agency_id       INT UNSIGNED NOT NULL,
    parcel_id       BIGINT UNSIGNED NOT NULL,
    sort_lane       VARCHAR(10) NOT NULL DEFAULT 'A',
    status          ENUM('pending','sorted','cancelled') NOT NULL DEFAULT 'pending',
    created_by      BIGINT UNSIGNED NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_wsq_agency (agency_id),
    KEY idx_wsq_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS warehouse_loading_queue (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    agency_id       INT UNSIGNED NOT NULL,
    parcel_id       BIGINT UNSIGNED NOT NULL,
    status          ENUM('pending','loaded','cancelled') NOT NULL DEFAULT 'pending',
    created_by      BIGINT UNSIGNED NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_wlq_agency (agency_id),
    KEY idx_wlq_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS warehouse_scan_log (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    agency_id       INT UNSIGNED NOT NULL,
    user_id         BIGINT UNSIGNED NOT NULL,
    scan_code       VARCHAR(80) NOT NULL,
    action          VARCHAR(40) NOT NULL,
    parcel_id       BIGINT UNSIGNED NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_wsl_agency (agency_id),
    KEY idx_wsl_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.name = 'magasinier'
  AND p.name IN ('view_dashboard', 'manage_warehouses', 'load_manifest', 'update_parcel_status', 'view_reports')
  AND NOT EXISTS (SELECT 1 FROM role_permissions rp WHERE rp.role_id = r.id AND rp.permission_id = p.id);
