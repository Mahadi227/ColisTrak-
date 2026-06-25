-- ColisTrak UCC — Phase 3: call recordings

CREATE TABLE IF NOT EXISTS comm_call_recordings (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    call_id         BIGINT UNSIGNED NOT NULL,
    recorded_by     BIGINT UNSIGNED NOT NULL,
    storage_path    VARCHAR(255) NOT NULL,
    mime_type       VARCHAR(80) NOT NULL DEFAULT 'video/webm',
    duration_sec    INT UNSIGNED NULL,
    file_size       BIGINT UNSIGNED NULL,
    sha256          CHAR(64) NULL,
    retention_until DATE NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_recordings_call (call_id),
    KEY idx_recordings_user (recorded_by, created_at),
    KEY idx_recordings_retention (retention_until),
    CONSTRAINT fk_recordings_call FOREIGN KEY (call_id) REFERENCES comm_calls(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE comm_calls ADD COLUMN recording_id BIGINT UNSIGNED NULL;
