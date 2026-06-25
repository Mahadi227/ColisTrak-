-- ColisTrak — Driver call center logs & callback requests

CREATE TABLE IF NOT EXISTS driver_call_logs (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    driver_id       BIGINT NOT NULL,
    agency_id       INT NULL,
    mission_id      BIGINT NULL,
    request_type    ENUM('call', 'callback') NOT NULL DEFAULT 'call',
    channel         VARCHAR(32) NOT NULL DEFAULT 'phone',
    phone_dialed    VARCHAR(40) NULL,
    source_page     VARCHAR(64) NOT NULL DEFAULT 'support',
    status          ENUM('initiated', 'callback_pending', 'completed', 'cancelled') NOT NULL DEFAULT 'initiated',
    notes           TEXT NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_call_logs_driver (driver_id, created_at),
    KEY idx_call_logs_status (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
