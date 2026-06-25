-- ColisTrak v2 — Migration 003 : Colis, tracking, paiements, livraison
-- MySQL 8.0+

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- Séquence tracking par agence/jour
CREATE TABLE tracking_sequences (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    agency_id       INT UNSIGNED NOT NULL,
    sequence_date   DATE NOT NULL,
    last_sequence   INT UNSIGNED NOT NULL DEFAULT 0,
    UNIQUE KEY uq_tracking_seq (agency_id, sequence_date),
    CONSTRAINT fk_ts_agency FOREIGN KEY (agency_id) REFERENCES agencies(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE parcels (
    id                          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tracking_number             VARCHAR(50) NOT NULL,
    barcode_value               VARCHAR(50) NOT NULL,
    qr_code_path                VARCHAR(255) NULL,

    -- Expéditeur anonyme (pas de compte obligatoire)
    sender_name                 VARCHAR(100) NOT NULL,
    sender_phone                VARCHAR(20) NOT NULL,
    sender_id                   BIGINT UNSIGNED NULL COMMENT 'Optionnel si client enregistré',

    -- Destinataire
    receiver_name               VARCHAR(100) NOT NULL,
    receiver_phone              VARCHAR(20) NOT NULL,
    receiver_address            TEXT NOT NULL,
    receiver_city               VARCHAR(80) NULL,

    -- Routing
    origin_agency_id            INT UNSIGNED NOT NULL,
    destination_agency_id       INT UNSIGNED NOT NULL,
    current_agency_id           INT UNSIGNED NULL,
    current_warehouse_id        INT UNSIGNED NULL,
    current_zone_id             INT UNSIGNED NULL,
    current_slot_id             INT UNSIGNED NULL,

    -- Caractéristiques
    parcel_type_id              TINYINT UNSIGNED NOT NULL DEFAULT 1,
    weight_kg                   DECIMAL(8,3) NOT NULL,
    length_cm                   DECIMAL(8,2) NULL,
    width_cm                    DECIMAL(8,2) NULL,
    height_cm                   DECIMAL(8,2) NULL,
    volume_m3                   DECIMAL(10,4) NULL,
    declared_value              DECIMAL(14,2) NULL,
    declared_currency_id        TINYINT UNSIGNED NULL,
    notes                       TEXT NULL,

    -- Statut (12 valeurs — validées par StateMachine applicative)
    status                      VARCHAR(30) NOT NULL DEFAULT 'pending',

    -- Tarif snapshot (immuable post-paiement)
    quoted_price                DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    quoted_currency_id          TINYINT UNSIGNED NOT NULL,
    price_breakdown             JSON NULL COMMENT 'Détail base, kg, m3, surcharges',

    -- Validation Manager
    requires_manager_validation TINYINT(1) NOT NULL DEFAULT 0,
    manager_validated_at        TIMESTAMP NULL,
    manager_validated_by        BIGINT UNSIGNED NULL,
    manager_validation_notes    VARCHAR(255) NULL,

    -- Paiement
    payment_status              ENUM('unpaid','partial','paid','refunded') NOT NULL DEFAULT 'unpaid',

    -- Métadonnées
    created_by                  BIGINT UNSIGNED NOT NULL,
    created_at                  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at                  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    delivered_at                TIMESTAMP NULL,

    UNIQUE KEY uq_parcels_tracking (tracking_number),
    UNIQUE KEY uq_parcels_barcode (barcode_value),
    KEY idx_parcels_status (status),
    KEY idx_parcels_origin (origin_agency_id),
    KEY idx_parcels_destination (destination_agency_id),
    KEY idx_parcels_current_agency (current_agency_id),
    KEY idx_parcels_sender_phone (sender_phone),
    KEY idx_parcels_receiver_phone (receiver_phone),
    KEY idx_parcels_created (created_at),
    KEY idx_parcels_agency_status (origin_agency_id, status, created_at),
    KEY idx_parcels_payment (payment_status),

    CONSTRAINT fk_parcels_sender_user     FOREIGN KEY (sender_id)              REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_parcels_origin          FOREIGN KEY (origin_agency_id)       REFERENCES agencies(id),
    CONSTRAINT fk_parcels_destination     FOREIGN KEY (destination_agency_id)  REFERENCES agencies(id),
    CONSTRAINT fk_parcels_current_agency  FOREIGN KEY (current_agency_id)      REFERENCES agencies(id) ON DELETE SET NULL,
    CONSTRAINT fk_parcels_current_wh      FOREIGN KEY (current_warehouse_id)   REFERENCES warehouses(id) ON DELETE SET NULL,
    CONSTRAINT fk_parcels_current_zone    FOREIGN KEY (current_zone_id)        REFERENCES storage_zones(id) ON DELETE SET NULL,
    CONSTRAINT fk_parcels_current_slot    FOREIGN KEY (current_slot_id)        REFERENCES storage_slots(id) ON DELETE SET NULL,
    CONSTRAINT fk_parcels_type            FOREIGN KEY (parcel_type_id)         REFERENCES parcel_types(id),
    CONSTRAINT fk_parcels_quoted_currency FOREIGN KEY (quoted_currency_id)     REFERENCES currencies(id),
    CONSTRAINT fk_parcels_decl_currency   FOREIGN KEY (declared_currency_id)   REFERENCES currencies(id) ON DELETE SET NULL,
    CONSTRAINT fk_parcels_created_by      FOREIGN KEY (created_by)             REFERENCES users(id),
    CONSTRAINT fk_parcels_validated_by    FOREIGN KEY (manager_validated_by)   REFERENCES users(id) ON DELETE SET NULL,

    CONSTRAINT chk_parcels_status CHECK (status IN (
        'pending','received','processing','in_warehouse','assigned',
        'in_transit','out_for_delivery','delivered',
        'returned','cancelled','lost','damaged'
    )),
    CONSTRAINT chk_parcels_weight CHECK (weight_kg > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE parcel_status_history (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    parcel_id       BIGINT UNSIGNED NOT NULL,
    from_status     VARCHAR(30) NULL,
    to_status       VARCHAR(30) NOT NULL,
    agency_id       INT UNSIGNED NULL,
    warehouse_id    INT UNSIGNED NULL,
    location_desc   VARCHAR(255) NULL,
    latitude        DECIMAL(10,8) NULL,
    longitude       DECIMAL(11,8) NULL,
    handled_by      BIGINT UNSIGNED NULL,
    notes           TEXT NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_psh_parcel (parcel_id, created_at),
    KEY idx_psh_status (to_status),
    CONSTRAINT fk_psh_parcel   FOREIGN KEY (parcel_id)   REFERENCES parcels(id) ON DELETE CASCADE,
    CONSTRAINT fk_psh_agency   FOREIGN KEY (agency_id)   REFERENCES agencies(id) ON DELETE SET NULL,
    CONSTRAINT fk_psh_warehouse FOREIGN KEY (warehouse_id) REFERENCES warehouses(id) ON DELETE SET NULL,
    CONSTRAINT fk_psh_user     FOREIGN KEY (handled_by)  REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE parcel_photos (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    parcel_id       BIGINT UNSIGNED NOT NULL,
    file_path       VARCHAR(255) NOT NULL,
    photo_type      ENUM('reception','warehouse','transit','other') NOT NULL DEFAULT 'reception',
    uploaded_by     BIGINT UNSIGNED NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_parcel_photos_parcel (parcel_id),
    CONSTRAINT fk_pp_parcel FOREIGN KEY (parcel_id)   REFERENCES parcels(id) ON DELETE CASCADE,
    CONSTRAINT fk_pp_user   FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE delivery_proofs (
    id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    parcel_id           BIGINT UNSIGNED NOT NULL,
    recipient_name      VARCHAR(100) NOT NULL,
    signature_path      VARCHAR(255) NULL,
    photo_path          VARCHAR(255) NULL,
    latitude            DECIMAL(10,8) NULL,
    longitude           DECIMAL(11,8) NULL,
    delivered_by        BIGINT UNSIGNED NOT NULL,
    delivered_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    notes               TEXT NULL,
    UNIQUE KEY uq_delivery_proofs_parcel (parcel_id),
    CONSTRAINT fk_dp_parcel   FOREIGN KEY (parcel_id)    REFERENCES parcels(id) ON DELETE CASCADE,
    CONSTRAINT fk_dp_driver   FOREIGN KEY (delivered_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Paiements & factures
-- --------------------------------------------------------

CREATE TABLE payments (
    id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reference           VARCHAR(50) NOT NULL,
    agency_id           INT UNSIGNED NOT NULL,
    currency_id         TINYINT UNSIGNED NOT NULL,
    amount              DECIMAL(14,2) NOT NULL,
    method              ENUM('cash','mobile_money','card','bank_transfer') NOT NULL,
    status              ENUM('pending','completed','failed','refunded') NOT NULL DEFAULT 'pending',
    mobile_operator     VARCHAR(30) NULL COMMENT 'Orange, MTN, MoMo…',
    transaction_ref     VARCHAR(100) NULL,
    card_last_four      CHAR(4) NULL,
    received_by         BIGINT UNSIGNED NOT NULL,
    paid_at             TIMESTAMP NULL,
    notes               TEXT NULL,
    created_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_payments_reference (reference),
    KEY idx_payments_agency (agency_id, created_at),
    KEY idx_payments_method (method),
    CONSTRAINT fk_pay_agency   FOREIGN KEY (agency_id)   REFERENCES agencies(id),
    CONSTRAINT fk_pay_currency FOREIGN KEY (currency_id) REFERENCES currencies(id),
    CONSTRAINT fk_pay_received FOREIGN KEY (received_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE payment_items (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    payment_id      BIGINT UNSIGNED NOT NULL,
    parcel_id       BIGINT UNSIGNED NOT NULL,
    amount          DECIMAL(14,2) NOT NULL,
    UNIQUE KEY uq_payment_parcel (payment_id, parcel_id),
    KEY idx_payment_items_parcel (parcel_id),
    CONSTRAINT fk_pi_payment FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE CASCADE,
    CONSTRAINT fk_pi_parcel  FOREIGN KEY (parcel_id)  REFERENCES parcels(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE invoices (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    invoice_number  VARCHAR(50) NOT NULL,
    payment_id      BIGINT UNSIGNED NOT NULL,
    agency_id       INT UNSIGNED NOT NULL,
    currency_id     TINYINT UNSIGNED NOT NULL,
    subtotal        DECIMAL(14,2) NOT NULL,
    tax_amount      DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    total_amount    DECIMAL(14,2) NOT NULL,
    pdf_path        VARCHAR(255) NULL,
    issued_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_invoices_number (invoice_number),
    KEY idx_invoices_payment (payment_id),
    CONSTRAINT fk_inv_payment  FOREIGN KEY (payment_id)  REFERENCES payments(id),
    CONSTRAINT fk_inv_agency   FOREIGN KEY (agency_id)   REFERENCES agencies(id),
    CONSTRAINT fk_inv_currency FOREIGN KEY (currency_id) REFERENCES currencies(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
