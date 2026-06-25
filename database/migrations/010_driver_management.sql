-- ColisTrak — Driver availability tracking

CREATE TABLE IF NOT EXISTS driver_availability (
    user_id             BIGINT UNSIGNED NOT NULL PRIMARY KEY,
    availability_status ENUM('available','on_mission','off_duty','unavailable') NOT NULL DEFAULT 'available',
    notes               VARCHAR(255) NULL,
    updated_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_driver_avail_status (availability_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
