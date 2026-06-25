-- ColisTrak UCC — Phase 5: LiveKit SFU + dispatch inbox metadata

ALTER TABLE comm_conferences ADD COLUMN sfu_provider ENUM('mesh','livekit') NOT NULL DEFAULT 'mesh';
ALTER TABLE comm_conferences ADD COLUMN livekit_room VARCHAR(120) NULL;

CREATE TABLE IF NOT EXISTS comm_dispatch_assignments (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    thread_id       BIGINT UNSIGNED NOT NULL,
    agent_id        BIGINT UNSIGNED NOT NULL,
    assigned_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    released_at     TIMESTAMP NULL,
    UNIQUE KEY uq_dispatch_active (thread_id, agent_id, released_at),
    KEY idx_dispatch_agent (agent_id, assigned_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
