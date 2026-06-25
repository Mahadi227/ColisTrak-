-- ColisTrak — Cashier portal tables + permissions
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS cashier_receipts (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    payment_id      BIGINT UNSIGNED NOT NULL,
    receipt_number  VARCHAR(50) NOT NULL,
    agency_id       INT UNSIGNED NOT NULL,
    issued_by       BIGINT UNSIGNED NOT NULL,
    issued_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_receipt_number (receipt_number),
    KEY idx_receipt_payment (payment_id),
    KEY idx_receipt_agency (agency_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS refund_requests (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    agency_id       INT UNSIGNED NOT NULL,
    payment_id      BIGINT UNSIGNED NOT NULL,
    amount          DECIMAL(14,2) NOT NULL,
    reason          TEXT NOT NULL,
    status          ENUM('pending','approved','rejected','processed') NOT NULL DEFAULT 'pending',
    requested_by    BIGINT UNSIGNED NOT NULL,
    processed_by    BIGINT UNSIGNED NULL,
    processed_at    TIMESTAMP NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_rr_agency (agency_id),
    KEY idx_rr_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cash_register_sessions (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    agency_id       INT UNSIGNED NOT NULL,
    cashier_id      BIGINT UNSIGNED NOT NULL,
    opening_float   DECIMAL(14,2) NOT NULL DEFAULT 0,
    closing_cash    DECIMAL(14,2) NULL,
    expected_cash   DECIMAL(14,2) NULL,
    variance        DECIMAL(14,2) NULL,
    status          ENUM('open','closed') NOT NULL DEFAULT 'open',
    notes           TEXT NULL,
    opened_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    closed_at       TIMESTAMP NULL,
    KEY idx_crs_agency (agency_id),
    KEY idx_crs_cashier (cashier_id),
    KEY idx_crs_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO roles (name, slug, description, is_system)
SELECT 'cashier', 'cashier', 'Cashier — payments and receipts', 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM roles WHERE name = 'cashier' OR slug = 'cashier');

INSERT INTO roles (name, slug, description, is_system)
SELECT 'caissier', 'caissier', 'Caissier — paiements et reçus', 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM roles WHERE name = 'caissier' OR slug = 'caissier');

INSERT IGNORE INTO permissions (name, slug, module, description)
SELECT 'receive_payment', 'receive_payment', 'cashier', 'Receive customer payments'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE name = 'receive_payment');

INSERT IGNORE INTO permissions (name, slug, module, description)
SELECT 'view_payment_reports', 'view_payment_reports', 'cashier', 'View payment reports'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE name = 'view_payment_reports');

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.name IN ('cashier', 'caissier')
  AND p.name IN ('view_dashboard', 'receive_payment', 'view_payment_reports', 'view_reports')
  AND NOT EXISTS (SELECT 1 FROM role_permissions rp WHERE rp.role_id = r.id AND rp.permission_id = p.id);
