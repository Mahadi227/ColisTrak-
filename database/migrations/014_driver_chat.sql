-- ColisTrak — Driver dispatch chat (text + voice)

CREATE TABLE IF NOT EXISTS driver_chat_threads (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    driver_id       BIGINT NOT NULL,
    agency_id       INT NULL,
    mission_id      BIGINT NULL,
    title           VARCHAR(120) NOT NULL DEFAULT 'Dispatch',
    status          ENUM('open', 'closed') NOT NULL DEFAULT 'open',
    last_message_at TIMESTAMP NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_driver_chat_driver_agency (driver_id, agency_id),
    KEY idx_chat_thread_driver (driver_id, last_message_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS driver_chat_messages (
    id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    thread_id           BIGINT UNSIGNED NOT NULL,
    sender_id           BIGINT NOT NULL DEFAULT 0,
    sender_role         ENUM('driver', 'dispatch', 'system') NOT NULL DEFAULT 'driver',
    sender_name         VARCHAR(100) NOT NULL,
    message_type        ENUM('text', 'voice') NOT NULL DEFAULT 'text',
    body                TEXT NULL,
    media_path          VARCHAR(255) NULL,
    media_mime          VARCHAR(80) NULL,
    media_duration_sec  SMALLINT UNSIGNED NULL,
    is_read             TINYINT(1) NOT NULL DEFAULT 0,
    created_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_chat_msg_thread (thread_id, id),
    CONSTRAINT fk_chat_msg_thread FOREIGN KEY (thread_id) REFERENCES driver_chat_threads(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
