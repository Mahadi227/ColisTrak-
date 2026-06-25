-- ColisTrak — Global platform settings (company, currency, tax, timezone, language, tracking, email)

INSERT IGNORE INTO system_settings (setting_key, setting_value, setting_group, is_encrypted) VALUES
('company.name', 'ColisTrak', 'company', 0),
('company.legal_name', 'ColisTrak SARL', 'company', 0),
('company.registration_number', '', 'company', 0),
('company.address', '', 'company', 0),
('company.city', 'Abidjan', 'company', 0),
('company.country', 'Côte d''Ivoire', 'company', 0),
('company.phone', '', 'company', 0),
('company.email', 'contact@colistrak.local', 'company', 0),
('company.website', '', 'company', 0),
('currency.default', 'XOF', 'currency', 0),
('currency.secondary', 'EUR', 'currency', 0),
('currency.symbol_position', 'after', 'currency', 0),
('currency.decimal_places', '0', 'currency', 0),
('tax.vat_enabled', '1', 'tax', 0),
('tax.vat_rate', '18', 'tax', 0),
('tax.vat_label', 'TVA', 'tax', 0),
('tax.prices_include_vat', '0', 'tax', 0),
('app.timezone', 'Africa/Abidjan', 'timezone', 0),
('app.fallback_locale', 'en', 'language', 0),
('tracking.prefix', 'COL', 'tracking', 0),
('tracking.separator', '-', 'tracking', 0),
('tracking.include_date', '1', 'tracking', 0),
('tracking.date_format', 'Ymd', 'tracking', 0),
('tracking.sequence_length', '5', 'tracking', 0),
('email.enabled', '1', 'email', 0),
('email.from_name', 'ColisTrak', 'email', 0),
('email.from_address', 'noreply@colistrak.local', 'email', 0),
('email.reply_to', 'support@colistrak.local', 'email', 0),
('email.smtp_host', 'localhost', 'email', 0),
('email.smtp_port', '587', 'email', 0),
('email.smtp_encryption', 'tls', 'email', 0),
('email.smtp_username', '', 'email', 0),
('email.smtp_password', '', 'email', 1);

-- Migrate legacy keys into new groups where applicable
UPDATE system_settings SET setting_group = 'language' WHERE setting_key = 'app.default_locale' AND setting_group IN ('general', '');
