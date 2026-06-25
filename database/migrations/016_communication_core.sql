-- ColisTrak — Unified Communication Center (UCC) — Phase 0 core

CREATE TABLE IF NOT EXISTS comm_threads (
    id                      BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid                    CHAR(36) NOT NULL,
    thread_type             ENUM('direct','group','dispatch','support','parcel','delivery') NOT NULL DEFAULT 'direct',
    subject                 VARCHAR(200) NOT NULL DEFAULT '',
    agency_id               INT UNSIGNED NULL,
    status                  ENUM('open','closed','archived') NOT NULL DEFAULT 'open',
    priority                ENUM('low','normal','high','urgent') NOT NULL DEFAULT 'normal',
    context_type            VARCHAR(40) NULL COMMENT 'parcel, mission, incident, ticket',
    context_id              BIGINT UNSIGNED NULL,
    legacy_driver_thread_id BIGINT UNSIGNED NULL,
    created_by              BIGINT UNSIGNED NULL,
    last_message_at         TIMESTAMP NULL,
    metadata                JSON NULL,
    created_at              TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at              TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_comm_thread_uuid (uuid),
    UNIQUE KEY uq_comm_legacy_driver_thread (legacy_driver_thread_id),
    KEY idx_comm_thread_agency (agency_id, last_message_at),
    KEY idx_comm_thread_context (context_type, context_id),
    KEY idx_comm_thread_type_status (thread_type, status, last_message_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS comm_thread_participants (
    id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    thread_id           BIGINT UNSIGNED NOT NULL,
    participant_type    ENUM('user','customer','system') NOT NULL DEFAULT 'user',
    participant_id      BIGINT UNSIGNED NOT NULL DEFAULT 0,
    role_in_thread      ENUM('owner','agent','driver','customer','observer','dispatch') NOT NULL DEFAULT 'observer',
    last_read_message_id BIGINT UNSIGNED NULL,
    muted               TINYINT(1) NOT NULL DEFAULT 0,
    joined_at           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    left_at             TIMESTAMP NULL,
    UNIQUE KEY uq_comm_participant (thread_id, participant_type, participant_id),
    KEY idx_comm_part_user (participant_id, thread_id),
    CONSTRAINT fk_comm_part_thread FOREIGN KEY (thread_id) REFERENCES comm_threads(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS comm_messages (
    id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    thread_id           BIGINT UNSIGNED NOT NULL,
    sender_type         ENUM('user','customer','system') NOT NULL DEFAULT 'user',
    sender_id           BIGINT UNSIGNED NOT NULL DEFAULT 0,
    sender_role         VARCHAR(40) NOT NULL DEFAULT '',
    sender_name         VARCHAR(120) NOT NULL DEFAULT '',
    message_type        ENUM('text','voice','file','system','call_event') NOT NULL DEFAULT 'text',
    body                TEXT NULL,
    media_path          VARCHAR(255) NULL,
    media_mime          VARCHAR(80) NULL,
    media_duration_sec  SMALLINT UNSIGNED NULL,
    reply_to_id         BIGINT UNSIGNED NULL,
    edited_at           TIMESTAMP NULL,
    deleted_at          TIMESTAMP NULL,
    created_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_comm_msg_thread (thread_id, id),
    KEY idx_comm_msg_sender (sender_id, created_at),
    CONSTRAINT fk_comm_msg_thread FOREIGN KEY (thread_id) REFERENCES comm_threads(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS comm_presence (
    user_id             BIGINT UNSIGNED NOT NULL PRIMARY KEY,
    status              ENUM('online','away','busy','offline') NOT NULL DEFAULT 'offline',
    status_message      VARCHAR(120) NULL,
    last_seen_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS comm_notifications (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         BIGINT UNSIGNED NOT NULL,
    event_type      ENUM('new_message','voice_note','incoming_call','missed_call','video_invite','mention') NOT NULL,
    thread_id       BIGINT UNSIGNED NULL,
    message_id      BIGINT UNSIGNED NULL,
    payload         JSON NULL,
    is_read         TINYINT(1) NOT NULL DEFAULT 0,
    read_at         TIMESTAMP NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_comm_notif_user (user_id, is_read, created_at),
    CONSTRAINT fk_comm_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS comm_calls (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid            CHAR(36) NOT NULL,
    call_type       ENUM('audio','video') NOT NULL DEFAULT 'audio',
    thread_id       BIGINT UNSIGNED NULL,
    initiator_id    BIGINT UNSIGNED NOT NULL,
    status          ENUM('ringing','active','hold','ended','missed','rejected','failed','transferred') NOT NULL DEFAULT 'ringing',
    started_at      TIMESTAMP NULL,
    answered_at     TIMESTAMP NULL,
    ended_at        TIMESTAMP NULL,
    duration_sec    INT UNSIGNED NULL,
    context_type    VARCHAR(40) NULL,
    context_id      BIGINT UNSIGNED NULL,
    quality_score   TINYINT UNSIGNED NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_comm_call_uuid (uuid),
    KEY idx_comm_call_initiator (initiator_id, created_at),
    KEY idx_comm_call_status (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS comm_call_participants (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    call_id         BIGINT UNSIGNED NOT NULL,
    user_id         BIGINT UNSIGNED NOT NULL,
    role            ENUM('caller','callee','agent','supervisor') NOT NULL DEFAULT 'callee',
    joined_at       TIMESTAMP NULL,
    left_at         TIMESTAMP NULL,
    mute_audio      TINYINT(1) NOT NULL DEFAULT 0,
    mute_video      TINYINT(1) NOT NULL DEFAULT 0,
    hold            TINYINT(1) NOT NULL DEFAULT 0,
    KEY idx_comm_call_part_call (call_id),
    KEY idx_comm_call_part_user (user_id),
    CONSTRAINT fk_comm_call_part_call FOREIGN KEY (call_id) REFERENCES comm_calls(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
