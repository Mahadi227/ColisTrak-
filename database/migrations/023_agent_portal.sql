-- ColisTrak — Agent portal: delivery requests + agent permissions
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS delivery_requests (
    id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    agency_id           INT UNSIGNED NOT NULL,
    customer_id         BIGINT UNSIGNED NULL,
    requester_name      VARCHAR(150) NOT NULL,
    requester_phone     VARCHAR(20) NOT NULL,
    pickup_address      TEXT NOT NULL,
    delivery_address    TEXT NOT NULL,
    parcel_count        SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    preferred_date      DATE NULL,
    notes               TEXT NULL,
    status              ENUM('pending','scheduled','in_progress','completed','cancelled') NOT NULL DEFAULT 'pending',
    created_by          BIGINT UNSIGNED NULL,
    created_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_dr_agency (agency_id),
    KEY idx_dr_status (status),
    KEY idx_dr_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
CROSS JOIN permissions p
WHERE r.name IN ('agent', 'receptionist')
  AND p.name IN ('view_dashboard', 'create_parcel', 'update_parcel_status')
  AND NOT EXISTS (
    SELECT 1 FROM role_permissions rp
    WHERE rp.role_id = r.id AND rp.permission_id = p.id
  );
