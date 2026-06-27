-- ColisTrak — Security events log (Phase 1)

CREATE TABLE IF NOT EXISTS security_events (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    event_type      VARCHAR(64) NOT NULL,
    user_id         BIGINT UNSIGNED NULL,
    email_attempted VARCHAR(255) NULL,
    ip_address      VARCHAR(45) NULL,
    user_agent      VARCHAR(512) NULL,
    context         JSON NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_security_event_type (event_type, created_at),
    KEY idx_security_user (user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
