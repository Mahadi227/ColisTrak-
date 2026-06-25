-- ColisTrak UCC — Phase 7: SLA alert log

CREATE TABLE IF NOT EXISTS comm_sla_alert_log (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    alert_key       VARCHAR(160) NOT NULL,
    agency_id       INT UNSIGNED NULL,
    severity        ENUM('warning','critical') NOT NULL DEFAULT 'warning',
    message         VARCHAR(500) NOT NULL,
    context_json    JSON NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_sla_key_time (alert_key, created_at),
    KEY idx_sla_agency (agency_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
