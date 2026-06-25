-- ColisTrak UCC — Phase 4: conferences, push devices, queue enhancements

CREATE TABLE IF NOT EXISTS comm_conferences (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    uuid            CHAR(36) NOT NULL,
    host_id         BIGINT UNSIGNED NOT NULL,
    agency_id       INT UNSIGNED NULL,
    title           VARCHAR(200) NOT NULL DEFAULT '',
    call_type       ENUM('audio','video') NOT NULL DEFAULT 'video',
    status          ENUM('waiting','active','ended') NOT NULL DEFAULT 'waiting',
    max_participants TINYINT UNSIGNED NOT NULL DEFAULT 6,
    started_at      TIMESTAMP NULL,
    ended_at        TIMESTAMP NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_conference_uuid (uuid),
    KEY idx_conference_status (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS comm_conference_participants (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    conference_id   BIGINT UNSIGNED NOT NULL,
    user_id         BIGINT UNSIGNED NOT NULL,
    role            ENUM('host','participant') NOT NULL DEFAULT 'participant',
    joined_at       TIMESTAMP NULL,
    left_at         TIMESTAMP NULL,
    mute_audio      TINYINT(1) NOT NULL DEFAULT 0,
    mute_video      TINYINT(1) NOT NULL DEFAULT 0,
    screen_sharing  TINYINT(1) NOT NULL DEFAULT 0,
    UNIQUE KEY uq_conf_participant (conference_id, user_id),
    CONSTRAINT fk_conf_part_conf FOREIGN KEY (conference_id) REFERENCES comm_conferences(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_push_devices (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         BIGINT UNSIGNED NOT NULL,
    platform        ENUM('web','android','ios','fcm') NOT NULL DEFAULT 'web',
    token           VARCHAR(512) NOT NULL,
    device_label    VARCHAR(120) NULL,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    last_used_at    TIMESTAMP NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_push_token (token(191)),
    KEY idx_push_user (user_id, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE comm_queue_entries ADD COLUMN wait_reason VARCHAR(120) NULL;
ALTER TABLE comm_queue_members ADD COLUMN last_assigned_at TIMESTAMP NULL;
