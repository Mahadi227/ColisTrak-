-- ColisTrak v2 — Migration 004 : Transport, incidents, notifications, audit
-- MySQL 8.0+

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- --------------------------------------------------------
-- Flotte & transport
-- --------------------------------------------------------

CREATE TABLE vehicles (
    id                      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    agency_id               INT UNSIGNED NOT NULL,
    registration_number     VARCHAR(20) NOT NULL,
    vehicle_type            VARCHAR(30) NOT NULL COMMENT 'truck, van, motorcycle',
    brand                   VARCHAR(50) NULL,
    capacity_kg             DECIMAL(10,2) NULL,
    capacity_m3             DECIMAL(10,2) NULL,
    status                  ENUM('available','in_transit','maintenance','out_of_service') NOT NULL DEFAULT 'available',
    is_active               TINYINT(1) NOT NULL DEFAULT 1,
    created_at              TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at              TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_vehicles_reg (registration_number),
    KEY idx_vehicles_agency_status (agency_id, status),
    CONSTRAINT fk_vehicles_agency FOREIGN KEY (agency_id) REFERENCES agencies(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE transport_missions (
    id                      BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reference               VARCHAR(50) NOT NULL,
    vehicle_id              INT UNSIGNED NOT NULL,
    driver_id               BIGINT UNSIGNED NOT NULL,
    origin_agency_id        INT UNSIGNED NOT NULL,
    destination_agency_id   INT UNSIGNED NOT NULL,
    status                  ENUM('scheduled','in_progress','completed','cancelled') NOT NULL DEFAULT 'scheduled',
    total_weight_kg         DECIMAL(10,2) NULL,
    total_volume_m3         DECIMAL(10,4) NULL,
    departure_time          DATETIME NULL,
    estimated_arrival       DATETIME NULL,
    actual_arrival          DATETIME NULL,
    created_by              BIGINT UNSIGNED NOT NULL,
    created_at              TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at              TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_missions_reference (reference),
    KEY idx_missions_driver (driver_id, status),
    KEY idx_missions_status (status),
    CONSTRAINT fk_tm_vehicle     FOREIGN KEY (vehicle_id)            REFERENCES vehicles(id),
    CONSTRAINT fk_tm_driver      FOREIGN KEY (driver_id)             REFERENCES users(id),
    CONSTRAINT fk_tm_origin      FOREIGN KEY (origin_agency_id)      REFERENCES agencies(id),
    CONSTRAINT fk_tm_destination FOREIGN KEY (destination_agency_id) REFERENCES agencies(id),
    CONSTRAINT fk_tm_created     FOREIGN KEY (created_by)            REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE mission_parcels (
    mission_id      BIGINT UNSIGNED NOT NULL,
    parcel_id       BIGINT UNSIGNED NOT NULL,
    status          ENUM('pending','loaded','unloaded','missing') NOT NULL DEFAULT 'pending',
    loaded_at       TIMESTAMP NULL,
    unloaded_at     TIMESTAMP NULL,
    loaded_by       BIGINT UNSIGNED NULL,
    PRIMARY KEY (mission_id, parcel_id),
    KEY idx_mp_parcel (parcel_id),
    CONSTRAINT fk_mp_mission FOREIGN KEY (mission_id) REFERENCES transport_missions(id) ON DELETE CASCADE,
    CONSTRAINT fk_mp_parcel  FOREIGN KEY (parcel_id)  REFERENCES parcels(id),
    CONSTRAINT fk_mp_loaded  FOREIGN KEY (loaded_by)  REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE vehicle_locations (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vehicle_id      INT UNSIGNED NOT NULL,
    mission_id      BIGINT UNSIGNED NULL,
    latitude        DECIMAL(10,8) NOT NULL,
    longitude       DECIMAL(11,8) NOT NULL,
    speed_kmh       DECIMAL(5,2) NULL,
    heading         SMALLINT NULL,
    recorded_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_vl_vehicle_time (vehicle_id, recorded_at),
    KEY idx_vl_mission (mission_id),
    CONSTRAINT fk_vl_vehicle FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE,
    CONSTRAINT fk_vl_mission FOREIGN KEY (mission_id) REFERENCES transport_missions(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Incidents
-- --------------------------------------------------------

CREATE TABLE incidents (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reference       VARCHAR(50) NOT NULL,
    reported_by     BIGINT UNSIGNED NOT NULL,
    agency_id       INT UNSIGNED NULL,
    mission_id      BIGINT UNSIGNED NULL,
    vehicle_id      INT UNSIGNED NULL,
    parcel_id       BIGINT UNSIGNED NULL,
    incident_type   ENUM('accident','breakdown','lost_parcel','damaged_parcel','delay','theft','other') NOT NULL,
    severity        ENUM('low','medium','high','critical') NOT NULL DEFAULT 'medium',
    description     TEXT NOT NULL,
    status          ENUM('open','investigating','resolved','closed') NOT NULL DEFAULT 'open',
    resolved_by     BIGINT UNSIGNED NULL,
    resolved_at     TIMESTAMP NULL,
    resolution_notes TEXT NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_incidents_reference (reference),
    KEY idx_incidents_status (status, severity),
    KEY idx_incidents_parcel (parcel_id),
    CONSTRAINT fk_inc_reported FOREIGN KEY (reported_by) REFERENCES users(id),
    CONSTRAINT fk_inc_agency   FOREIGN KEY (agency_id)   REFERENCES agencies(id) ON DELETE SET NULL,
    CONSTRAINT fk_inc_mission  FOREIGN KEY (mission_id)  REFERENCES transport_missions(id) ON DELETE SET NULL,
    CONSTRAINT fk_inc_vehicle  FOREIGN KEY (vehicle_id)  REFERENCES vehicles(id) ON DELETE SET NULL,
    CONSTRAINT fk_inc_parcel   FOREIGN KEY (parcel_id)   REFERENCES parcels(id) ON DELETE SET NULL,
    CONSTRAINT fk_inc_resolved FOREIGN KEY (resolved_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Notifications
-- --------------------------------------------------------

CREATE TABLE notifications (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         BIGINT UNSIGNED NULL COMMENT 'Staff interne',
    recipient_phone VARCHAR(20) NULL COMMENT 'Client anonyme',
    recipient_email VARCHAR(100) NULL,
    title           VARCHAR(255) NOT NULL,
    message         TEXT NOT NULL,
    channel         ENUM('internal','email','sms','whatsapp','push') NOT NULL DEFAULT 'internal',
    notifiable_type VARCHAR(50) NULL COMMENT 'parcel, mission, payment',
    notifiable_id   BIGINT UNSIGNED NULL,
    is_read         TINYINT(1) NOT NULL DEFAULT 0,
    read_at         TIMESTAMP NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_notif_user (user_id, is_read, created_at),
    KEY idx_notif_phone (recipient_phone),
    CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notification_queue (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    channel         ENUM('email','sms','whatsapp','push') NOT NULL,
    recipient       VARCHAR(255) NOT NULL,
    subject         VARCHAR(255) NULL,
    body            TEXT NOT NULL,
    payload         JSON NULL,
    status          ENUM('pending','processing','sent','failed') NOT NULL DEFAULT 'pending',
    attempts        TINYINT UNSIGNED NOT NULL DEFAULT 0,
    max_attempts    TINYINT UNSIGNED NOT NULL DEFAULT 3,
    scheduled_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    sent_at         TIMESTAMP NULL,
    error_message   TEXT NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_nq_status_scheduled (status, scheduled_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Audit & activity logs
-- --------------------------------------------------------

CREATE TABLE audit_logs (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         BIGINT UNSIGNED NULL,
    agency_id       INT UNSIGNED NULL,
    action          VARCHAR(100) NOT NULL COMMENT 'parcel.status_changed, payment.created',
    auditable_type  VARCHAR(50) NOT NULL,
    auditable_id    BIGINT UNSIGNED NOT NULL,
    old_values      JSON NULL,
    new_values      JSON NULL,
    ip_address      VARCHAR(45) NULL,
    user_agent      VARCHAR(255) NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_audit_entity (auditable_type, auditable_id),
    KEY idx_audit_user (user_id, created_at),
    KEY idx_audit_action (action, created_at),
    CONSTRAINT fk_audit_user   FOREIGN KEY (user_id)   REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_audit_agency FOREIGN KEY (agency_id) REFERENCES agencies(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE activity_logs (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         BIGINT UNSIGNED NULL,
    description     VARCHAR(255) NOT NULL,
    log_level       ENUM('info','warning','error') NOT NULL DEFAULT 'info',
    context         JSON NULL,
    ip_address      VARCHAR(45) NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_activity_user (user_id, created_at),
    CONSTRAINT fk_activity_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Job queue (cron MVP)
-- --------------------------------------------------------

CREATE TABLE jobs (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    queue           VARCHAR(50) NOT NULL DEFAULT 'default',
    payload         JSON NOT NULL,
    attempts        TINYINT UNSIGNED NOT NULL DEFAULT 0,
    reserved_at     TIMESTAMP NULL,
    available_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_jobs_queue (queue, available_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
