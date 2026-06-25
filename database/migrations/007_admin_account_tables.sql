-- ColisTrak — Account, settings, and audit tables (idempotent)

CREATE TABLE IF NOT EXISTS system_settings (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    setting_key     VARCHAR(100) NOT NULL,
    setting_value   TEXT NOT NULL,
    setting_group   VARCHAR(50) NOT NULL DEFAULT 'general',
    is_encrypted    TINYINT(1) NOT NULL DEFAULT 0,
    updated_by      BIGINT UNSIGNED NULL,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_settings_key (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_logs (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         BIGINT UNSIGNED NULL,
    agency_id       INT UNSIGNED NULL,
    action          VARCHAR(100) NOT NULL,
    auditable_type  VARCHAR(50) NOT NULL DEFAULT 'system',
    auditable_id    BIGINT UNSIGNED NOT NULL DEFAULT 0,
    old_values      JSON NULL,
    new_values      JSON NULL,
    ip_address      VARCHAR(45) NULL,
    user_agent      VARCHAR(255) NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_audit_entity (auditable_type, auditable_id),
    KEY idx_audit_user (user_id, created_at),
    KEY idx_audit_action (action, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS activity_logs (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         BIGINT UNSIGNED NULL,
    description     VARCHAR(255) NOT NULL,
    log_level       ENUM('info','warning','error') NOT NULL DEFAULT 'info',
    context         JSON NULL,
    ip_address      VARCHAR(45) NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_activity_user (user_id, created_at),
    KEY idx_activity_level (log_level, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO system_settings (setting_key, setting_value, setting_group) VALUES
('app.default_locale', 'fr', 'general'),
('audit.retention_months', '12', 'audit'),
('tracking.public_rate_limit', '60', 'tracking'),
('delivery.require_photo', '1', 'delivery'),
('delivery.require_signature', '1', 'delivery'),
('notifications.email_enabled', '1', 'notifications'),
('notifications.digest_hours', '24', 'notifications');
