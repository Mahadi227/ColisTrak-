-- ColisTrak v2 — Seed 001 : Données de référence (pays, devises, rôles)
-- Exécuter APRÈS migrations 001-004

SET NAMES utf8mb4;

-- Pays MVP
INSERT INTO countries (code, code_alpha3, name, phone_prefix) VALUES
('CI', 'CIV', 'Côte d''Ivoire', '+225'),
('NG', 'NGA', 'Nigeria', '+234'),
('GH', 'GHA', 'Ghana', '+233'),
('US', 'USA', 'United States', '+1');

-- Devises
INSERT INTO currencies (code, name, symbol, decimal_places) VALUES
('XOF', 'Franc CFA BCEAO', 'FCFA', 0),
('NGN', 'Naira nigérian', 'NGN', 2),
('GHS', 'Cedi ghanéen', 'GHS', 2),
('USD', 'US Dollar', 'USD', 2);

-- Rôles normés (6)
INSERT INTO roles (name, slug, description, is_system) VALUES
('Super Admin',   'super_admin', 'Gouvernance système globale', 1),
('Manager',       'manager',     'Supervision agence et validation', 1),
('Agent Agence',  'agent',       'Création et réception colis', 1),
('Caissier',      'cashier',     'Encaissement et facturation', 1),
('Chauffeur',     'driver',      'Missions et livraison', 1),
('Client',        'client',      'Suivi colis (compte optionnel)', 1);

-- Types colis
INSERT INTO parcel_types (code, name, surcharge_pct) VALUES
('standard', 'Standard', 0.00),
('fragile',  'Fragile', 15.00),
('express',  'Express', 25.00),
('document', 'Document', 0.00);

-- Taux de change indicatifs (administrables)
INSERT INTO exchange_rates (from_currency_id, to_currency_id, rate, effective_date)
SELECT
    (SELECT id FROM currencies WHERE code = 'USD'),
    (SELECT id FROM currencies WHERE code = 'XOF'),
    610.00000000,
    CURDATE()
WHERE NOT EXISTS (
    SELECT 1 FROM exchange_rates
    WHERE from_currency_id = (SELECT id FROM currencies WHERE code = 'USD')
      AND to_currency_id = (SELECT id FROM currencies WHERE code = 'XOF')
      AND effective_date = CURDATE()
);

INSERT INTO exchange_rates (from_currency_id, to_currency_id, rate, effective_date)
SELECT
    (SELECT id FROM currencies WHERE code = 'USD'),
    (SELECT id FROM currencies WHERE code = 'NGN'),
    1550.00000000,
    CURDATE()
WHERE NOT EXISTS (
    SELECT 1 FROM exchange_rates
    WHERE from_currency_id = (SELECT id FROM currencies WHERE code = 'USD')
      AND to_currency_id = (SELECT id FROM currencies WHERE code = 'NGN')
      AND effective_date = CURDATE()
);

INSERT INTO exchange_rates (from_currency_id, to_currency_id, rate, effective_date)
SELECT
    (SELECT id FROM currencies WHERE code = 'USD'),
    (SELECT id FROM currencies WHERE code = 'GHS'),
    15.50000000,
    CURDATE()
WHERE NOT EXISTS (
    SELECT 1 FROM exchange_rates
    WHERE from_currency_id = (SELECT id FROM currencies WHERE code = 'USD')
      AND to_currency_id = (SELECT id FROM currencies WHERE code = 'GHS')
      AND effective_date = CURDATE()
);

-- Paramètres système
INSERT INTO system_settings (setting_key, setting_value, setting_group) VALUES
('app.default_locale', 'fr', 'general'),
('audit.retention_months', '24', 'security'),
('tracking.public_rate_limit', '10', 'security'),
('delivery.require_photo', '1', 'operations'),
('delivery.require_signature', '1', 'operations');
