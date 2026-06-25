-- ColisTrak UCC — Phase 2: VoIP signaling, queues, support tickets

CREATE TABLE IF NOT EXISTS comm_call_events (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    call_id         BIGINT UNSIGNED NOT NULL,
    event_type      VARCHAR(40) NOT NULL,
    actor_id        BIGINT UNSIGNED NULL,
    payload         JSON NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_call_events_call (call_id, id),
    CONSTRAINT fk_call_events_call FOREIGN KEY (call_id) REFERENCES comm_calls(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS comm_queues (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(120) NOT NULL,
    agency_id       INT UNSIGNED NULL,
    strategy        ENUM('round_robin','longest_idle','priority') NOT NULL DEFAULT 'round_robin',
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_comm_queues_agency (agency_id, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS comm_queue_members (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    queue_id        INT UNSIGNED NOT NULL,
    user_id         BIGINT UNSIGNED NOT NULL,
    status          ENUM('available','busy','away') NOT NULL DEFAULT 'available',
    priority        TINYINT UNSIGNED NOT NULL DEFAULT 5,
    UNIQUE KEY uq_queue_member (queue_id, user_id),
    CONSTRAINT fk_queue_member_queue FOREIGN KEY (queue_id) REFERENCES comm_queues(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS comm_queue_entries (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    queue_id        INT UNSIGNED NULL,
    call_id         BIGINT UNSIGNED NULL,
    callback_log_id BIGINT UNSIGNED NULL,
    ticket_id       BIGINT UNSIGNED NULL,
    priority        TINYINT UNSIGNED NOT NULL DEFAULT 5,
    status          ENUM('waiting','assigned','completed','cancelled') NOT NULL DEFAULT 'waiting',
    assigned_to     BIGINT UNSIGNED NULL,
    enqueued_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    assigned_at     TIMESTAMP NULL,
    completed_at    TIMESTAMP NULL,
    KEY idx_queue_entries_status (status, enqueued_at),
    KEY idx_queue_entries_agent (assigned_to, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS support_tickets (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reference       VARCHAR(50) NOT NULL,
    created_by      BIGINT UNSIGNED NOT NULL,
    assigned_to     BIGINT UNSIGNED NULL,
    agency_id       INT UNSIGNED NULL,
    customer_id     BIGINT UNSIGNED NULL,
    parcel_id       BIGINT UNSIGNED NULL,
    thread_id       BIGINT UNSIGNED NULL,
    call_id         BIGINT UNSIGNED NULL,
    subject         VARCHAR(200) NOT NULL,
    description     TEXT NULL,
    status          ENUM('open','pending','resolved','closed') NOT NULL DEFAULT 'open',
    priority        ENUM('low','normal','high','urgent') NOT NULL DEFAULT 'normal',
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_support_ticket_ref (reference),
    KEY idx_support_tickets_status (status, priority, created_at),
    KEY idx_support_tickets_assigned (assigned_to, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE comm_calls ADD COLUMN callee_id BIGINT UNSIGNED NULL AFTER initiator_id;
ALTER TABLE comm_calls ADD COLUMN agency_id INT UNSIGNED NULL AFTER thread_id;
