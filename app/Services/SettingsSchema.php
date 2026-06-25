<?php

declare(strict_types=1);

require_once __DIR__ . '/AdminSchema.php';

/**
 * Global platform settings schema (groups, field types, options).
 *
 * @return array<string, array{icon: string, fields: array<string, array<string, mixed>>}>
 */
function settings_schema_definition(): array
{
    return [
        'company' => [
            'icon' => 'fa-building',
            'fields' => [
                'company.name' => ['type' => 'text', 'label' => 'settings_field_company_name'],
                'company.legal_name' => ['type' => 'text', 'label' => 'settings_field_company_legal'],
                'company.registration_number' => ['type' => 'text', 'label' => 'settings_field_company_registration'],
                'company.address' => ['type' => 'textarea', 'label' => 'settings_field_company_address'],
                'company.city' => ['type' => 'text', 'label' => 'settings_field_company_city'],
                'company.country' => ['type' => 'text', 'label' => 'settings_field_company_country'],
                'company.phone' => ['type' => 'tel', 'label' => 'settings_field_company_phone'],
                'company.email' => ['type' => 'email', 'label' => 'settings_field_company_email'],
                'company.website' => ['type' => 'url', 'label' => 'settings_field_company_website'],
            ],
        ],
        'callcenter' => [
            'icon' => 'fa-headset',
            'fields' => [
                'callcenter.name' => ['type' => 'text', 'label' => 'settings_field_callcenter_name'],
                'callcenter.phone' => ['type' => 'tel', 'label' => 'settings_field_callcenter_phone'],
                'callcenter.phone_secondary' => ['type' => 'tel', 'label' => 'settings_field_callcenter_phone_secondary'],
                'callcenter.whatsapp' => ['type' => 'tel', 'label' => 'settings_field_callcenter_whatsapp'],
                'callcenter.hours' => ['type' => 'text', 'label' => 'settings_field_callcenter_hours'],
                'callcenter.callback_enabled' => [
                    'type' => 'toggle',
                    'label' => 'settings_field_callcenter_callback',
                ],
            ],
        ],
        'webrtc' => [
            'icon' => 'fa-phone-volume',
            'fields' => [
                'webrtc.stun_urls' => ['type' => 'text', 'label' => 'settings_field_webrtc_stun'],
                'webrtc.turn_url' => ['type' => 'text', 'label' => 'settings_field_webrtc_turn'],
                'webrtc.turn_username' => ['type' => 'text', 'label' => 'settings_field_webrtc_turn_user'],
                'webrtc.turn_credential' => ['type' => 'password', 'label' => 'settings_field_webrtc_turn_cred'],
                'webrtc.recording_enabled' => [
                    'type' => 'toggle',
                    'label' => 'settings_field_webrtc_recording',
                ],
                'comm.recording_retention_days' => [
                    'type' => 'number',
                    'label' => 'settings_field_recording_retention',
                    'min' => 7,
                    'max' => 3650,
                ],
            ],
        ],
        'push' => [
            'icon' => 'fa-bell',
            'fields' => [
                'push.enabled' => [
                    'type' => 'toggle',
                    'label' => 'settings_field_push_enabled',
                ],
                'push.fcm_server_key' => [
                    'type' => 'password',
                    'label' => 'settings_field_push_fcm_key',
                ],
            ],
        ],
        'livekit' => [
            'icon' => 'fa-tower-broadcast',
            'fields' => [
                'livekit.enabled' => [
                    'type' => 'toggle',
                    'label' => 'settings_field_livekit_enabled',
                ],
                'livekit.url' => [
                    'type' => 'url',
                    'label' => 'settings_field_livekit_url',
                ],
                'livekit.api_key' => [
                    'type' => 'text',
                    'label' => 'settings_field_livekit_api_key',
                ],
                'livekit.api_secret' => [
                    'type' => 'password',
                    'label' => 'settings_field_livekit_api_secret',
                ],
                'livekit.token_ttl' => [
                    'type' => 'number',
                    'label' => 'settings_field_livekit_token_ttl',
                    'min' => 300,
                    'max' => 86400,
                ],
            ],
        ],
        'sla' => [
            'icon' => 'fa-bell-concierge',
            'fields' => [
                'comm.sla.enabled' => [
                    'type' => 'toggle',
                    'label' => 'settings_field_sla_enabled',
                ],
                'comm.sla_queue_wait_minutes' => [
                    'type' => 'number',
                    'label' => 'settings_field_sla_queue_wait',
                    'min' => 1,
                    'max' => 120,
                ],
                'comm.sla_missed_calls_threshold' => [
                    'type' => 'number',
                    'label' => 'settings_field_sla_missed_calls',
                    'min' => 1,
                    'max' => 50,
                ],
                'comm.sla_dispatch_reply_minutes' => [
                    'type' => 'number',
                    'label' => 'settings_field_sla_dispatch_reply',
                    'min' => 1,
                    'max' => 240,
                ],
                'comm.sla_cooldown_minutes' => [
                    'type' => 'number',
                    'label' => 'settings_field_sla_cooldown',
                    'min' => 5,
                    'max' => 1440,
                ],
            ],
        ],
        'currency' => [
            'icon' => 'fa-coins',
            'fields' => [
                'currency.default' => [
                    'type' => 'select',
                    'label' => 'settings_field_currency_default',
                    'options' => settings_schema_currency_options(),
                ],
                'currency.secondary' => [
                    'type' => 'select',
                    'label' => 'settings_field_currency_secondary',
                    'options' => settings_schema_currency_options(),
                ],
                'currency.symbol_position' => [
                    'type' => 'select',
                    'label' => 'settings_field_currency_symbol_position',
                    'options' => [
                        ['value' => 'after', 'label' => 'settings_option_symbol_after'],
                        ['value' => 'before', 'label' => 'settings_option_symbol_before'],
                    ],
                ],
                'currency.decimal_places' => [
                    'type' => 'number',
                    'label' => 'settings_field_currency_decimals',
                    'min' => 0,
                    'max' => 4,
                ],
            ],
        ],
        'tax' => [
            'icon' => 'fa-percent',
            'fields' => [
                'tax.vat_enabled' => [
                    'type' => 'toggle',
                    'label' => 'settings_field_tax_vat_enabled',
                ],
                'tax.vat_rate' => [
                    'type' => 'number',
                    'label' => 'settings_field_tax_vat_rate',
                    'min' => 0,
                    'max' => 100,
                    'step' => 0.1,
                ],
                'tax.vat_label' => ['type' => 'text', 'label' => 'settings_field_tax_vat_label'],
                'tax.prices_include_vat' => [
                    'type' => 'toggle',
                    'label' => 'settings_field_tax_prices_include',
                ],
            ],
        ],
        'timezone' => [
            'icon' => 'fa-clock',
            'fields' => [
                'app.timezone' => [
                    'type' => 'select',
                    'label' => 'settings_field_timezone',
                    'options' => settings_schema_timezone_options(),
                ],
            ],
        ],
        'language' => [
            'icon' => 'fa-language',
            'fields' => [
                'app.default_locale' => [
                    'type' => 'select',
                    'label' => 'settings_field_default_locale',
                    'options' => [
                        ['value' => 'fr', 'label' => 'settings_option_locale_fr'],
                        ['value' => 'en', 'label' => 'settings_option_locale_en'],
                    ],
                ],
                'app.fallback_locale' => [
                    'type' => 'select',
                    'label' => 'settings_field_fallback_locale',
                    'options' => [
                        ['value' => 'fr', 'label' => 'settings_option_locale_fr'],
                        ['value' => 'en', 'label' => 'settings_option_locale_en'],
                    ],
                ],
            ],
        ],
        'tracking' => [
            'icon' => 'fa-barcode',
            'fields' => [
                'tracking.prefix' => ['type' => 'text', 'label' => 'settings_field_tracking_prefix'],
                'tracking.separator' => [
                    'type' => 'select',
                    'label' => 'settings_field_tracking_separator',
                    'options' => [
                        ['value' => '-', 'label' => 'settings_option_sep_dash'],
                        ['value' => '', 'label' => 'settings_option_sep_none'],
                        ['value' => '/', 'label' => 'settings_option_sep_slash'],
                    ],
                ],
                'tracking.include_date' => [
                    'type' => 'toggle',
                    'label' => 'settings_field_tracking_include_date',
                ],
                'tracking.date_format' => [
                    'type' => 'select',
                    'label' => 'settings_field_tracking_date_format',
                    'options' => [
                        ['value' => 'Ymd', 'label' => 'settings_option_date_ymd'],
                        ['value' => 'ymd', 'label' => 'settings_option_date_ymd_short'],
                        ['value' => 'Y-m-d', 'label' => 'settings_option_date_iso'],
                    ],
                ],
                'tracking.sequence_length' => [
                    'type' => 'number',
                    'label' => 'settings_field_tracking_seq_length',
                    'min' => 4,
                    'max' => 10,
                ],
            ],
        ],
        'email' => [
            'icon' => 'fa-envelope',
            'fields' => [
                'email.enabled' => [
                    'type' => 'toggle',
                    'label' => 'settings_field_email_enabled',
                ],
                'email.from_name' => ['type' => 'text', 'label' => 'settings_field_email_from_name'],
                'email.from_address' => ['type' => 'email', 'label' => 'settings_field_email_from_address'],
                'email.reply_to' => ['type' => 'email', 'label' => 'settings_field_email_reply_to'],
                'email.smtp_host' => ['type' => 'text', 'label' => 'settings_field_email_smtp_host'],
                'email.smtp_port' => [
                    'type' => 'number',
                    'label' => 'settings_field_email_smtp_port',
                    'min' => 1,
                    'max' => 65535,
                ],
                'email.smtp_encryption' => [
                    'type' => 'select',
                    'label' => 'settings_field_email_smtp_encryption',
                    'options' => [
                        ['value' => 'tls', 'label' => 'TLS'],
                        ['value' => 'ssl', 'label' => 'SSL'],
                        ['value' => 'none', 'label' => 'settings_option_encryption_none'],
                    ],
                ],
                'email.smtp_username' => ['type' => 'text', 'label' => 'settings_field_email_smtp_username'],
                'email.smtp_password' => [
                    'type' => 'password',
                    'label' => 'settings_field_email_smtp_password',
                    'encrypted' => true,
                ],
            ],
        ],
    ];
}

/** @return list<array{value: string, label: string}> */
function settings_schema_currency_options(): array
{
    return [
        ['value' => 'XOF', 'label' => 'XOF — Franc CFA (BCEAO)'],
        ['value' => 'XAF', 'label' => 'XAF — Franc CFA (BEAC)'],
        ['value' => 'EUR', 'label' => 'EUR — Euro'],
        ['value' => 'USD', 'label' => 'USD — US Dollar'],
        ['value' => 'GHS', 'label' => 'GHS — Ghana Cedi'],
        ['value' => 'NGN', 'label' => 'NGN — Nigerian Naira'],
        ['value' => 'MAD', 'label' => 'MAD — Moroccan Dirham'],
    ];
}

/** @return list<array{value: string, label: string}> */
function settings_schema_timezone_options(): array
{
    return [
        ['value' => 'Africa/Abidjan', 'label' => 'Africa/Abidjan (UTC+0)'],
        ['value' => 'Africa/Lagos', 'label' => 'Africa/Lagos (UTC+1)'],
        ['value' => 'Africa/Accra', 'label' => 'Africa/Accra (UTC+0)'],
        ['value' => 'Africa/Dakar', 'label' => 'Africa/Dakar (UTC+0)'],
        ['value' => 'Africa/Casablanca', 'label' => 'Africa/Casablanca (UTC+0/+1)'],
        ['value' => 'Africa/Nairobi', 'label' => 'Africa/Nairobi (UTC+3)'],
        ['value' => 'Europe/Paris', 'label' => 'Europe/Paris (UTC+1/+2)'],
        ['value' => 'UTC', 'label' => 'UTC'],
    ];
}

/** @return array<string, array{value: string, group: string, encrypted: bool}> */
function settings_schema_defaults(): array
{
    $rows = [
        ['company.name', 'ColisTrak', 'company', false],
        ['company.legal_name', 'ColisTrak SARL', 'company', false],
        ['company.registration_number', '', 'company', false],
        ['company.address', '', 'company', false],
        ['company.city', 'Abidjan', 'company', false],
        ['company.country', 'Côte d\'Ivoire', 'company', false],
        ['company.phone', '', 'company', false],
        ['company.email', 'contact@colistrak.local', 'company', false],
        ['company.website', '', 'company', false],
        ['callcenter.name', '', 'callcenter', false],
        ['callcenter.phone', '', 'callcenter', false],
        ['callcenter.phone_secondary', '', 'callcenter', false],
        ['callcenter.whatsapp', '', 'callcenter', false],
        ['callcenter.hours', '', 'callcenter', false],
        ['callcenter.callback_enabled', '1', 'callcenter', false],
        ['webrtc.stun_urls', 'stun:stun.l.google.com:19302,stun:stun1.l.google.com:19302', 'webrtc', false],
        ['webrtc.turn_url', '', 'webrtc', false],
        ['webrtc.turn_username', '', 'webrtc', false],
        ['webrtc.turn_credential', '', 'webrtc', true],
        ['webrtc.recording_enabled', '1', 'webrtc', false],
        ['comm.recording_retention_days', '90', 'webrtc', false],
        ['push.enabled', '0', 'push', false],
        ['push.fcm_server_key', '', 'push', true],
        ['livekit.enabled', '0', 'livekit', false],
        ['livekit.url', '', 'livekit', false],
        ['livekit.api_key', '', 'livekit', false],
        ['livekit.api_secret', '', 'livekit', true],
        ['livekit.token_ttl', '3600', 'livekit', false],
        ['comm.sla.enabled', '0', 'sla', false],
        ['comm.sla_queue_wait_minutes', '5', 'sla', false],
        ['comm.sla_missed_calls_threshold', '3', 'sla', false],
        ['comm.sla_dispatch_reply_minutes', '15', 'sla', false],
        ['comm.sla_cooldown_minutes', '30', 'sla', false],
        ['currency.default', 'XOF', 'currency', false],
        ['currency.secondary', 'EUR', 'currency', false],
        ['currency.symbol_position', 'after', 'currency', false],
        ['currency.decimal_places', '0', 'currency', false],
        ['tax.vat_enabled', '1', 'tax', false],
        ['tax.vat_rate', '18', 'tax', false],
        ['tax.vat_label', 'TVA', 'tax', false],
        ['tax.prices_include_vat', '0', 'tax', false],
        ['app.timezone', 'Africa/Abidjan', 'timezone', false],
        ['app.default_locale', 'fr', 'language', false],
        ['app.fallback_locale', 'en', 'language', false],
        ['tracking.prefix', 'COL', 'tracking', false],
        ['tracking.separator', '-', 'tracking', false],
        ['tracking.include_date', '1', 'tracking', false],
        ['tracking.date_format', 'Ymd', 'tracking', false],
        ['tracking.sequence_length', '5', 'tracking', false],
        ['email.enabled', '1', 'email', false],
        ['email.from_name', 'ColisTrak', 'email', false],
        ['email.from_address', 'noreply@colistrak.local', 'email', false],
        ['email.reply_to', 'support@colistrak.local', 'email', false],
        ['email.smtp_host', 'localhost', 'email', false],
        ['email.smtp_port', '587', 'email', false],
        ['email.smtp_encryption', 'tls', 'email', false],
        ['email.smtp_username', '', 'email', false],
        ['email.smtp_password', '', 'email', true],
    ];

    $map = [];
    foreach ($rows as [$key, $value, $group, $encrypted]) {
        $map[$key] = ['value' => $value, 'group' => $group, 'encrypted' => $encrypted];
    }

    return $map;
}

function settings_schema_ensure_seeded(PDO $db): void
{
    admin_schema_ensure_account_tables($db);
    if (!admin_schema_has_table($db, 'system_settings')) {
        return;
    }

    $defaults = settings_schema_defaults();
    $stmt = $db->prepare('
        INSERT IGNORE INTO system_settings (setting_key, setting_value, setting_group, is_encrypted)
        VALUES (?, ?, ?, ?)
    ');

    foreach ($defaults as $key => $meta) {
        $stmt->execute([$key, $meta['value'], $meta['group'], $meta['encrypted'] ? 1 : 0]);
    }
}

/** @return list<array<string, mixed>> */
function settings_schema_build_sections(PDO $db, string $locale): array
{
    settings_schema_ensure_seeded($db);

    $values = [];
    $encrypted = [];
    if (admin_schema_has_table($db, 'system_settings')) {
        $stmt = $db->query('SELECT setting_key, setting_value, is_encrypted FROM system_settings');
        foreach ($stmt->fetchAll() ?: [] as $row) {
            $key = (string) $row['setting_key'];
            $values[$key] = (string) $row['setting_value'];
            $encrypted[$key] = (bool) $row['is_encrypted'];
        }
    }

    $sections = [];
    foreach (settings_schema_definition() as $sectionId => $section) {
        $fields = [];
        foreach ($section['fields'] as $key => $field) {
            $value = $values[$key] ?? (settings_schema_defaults()[$key]['value'] ?? '');
            if (!empty($field['encrypted']) || !empty($encrypted[$key])) {
                $value = $value !== '' ? '********' : '';
            }

            $fieldData = array_merge($field, [
                'key' => $key,
                'value' => $value,
                'label' => admin_t((string) $field['label'], $locale),
            ]);

            if (isset($field['options'])) {
                $fieldData['options'] = array_map(static function (array $opt) use ($locale): array {
                    $label = $opt['label'];
                    if (str_starts_with($label, 'settings_')) {
                        $label = admin_t($label, $locale);
                    }
                    return ['value' => $opt['value'], 'label' => $label];
                }, $field['options']);
            }

            $fields[] = $fieldData;
        }

        $sections[] = [
            'id' => $sectionId,
            'icon' => $section['icon'],
            'label' => admin_t('settings_section_' . $sectionId, $locale),
            'fields' => $fields,
        ];
    }

    return $sections;
}

function settings_schema_tracking_preview(array $values): string
{
    $prefix = trim((string) ($values['tracking.prefix'] ?? 'COL')) ?: 'COL';
    $separator = (string) ($values['tracking.separator'] ?? '-');
    $includeDate = (string) ($values['tracking.include_date'] ?? '1') === '1';
    $dateFormat = (string) ($values['tracking.date_format'] ?? 'Ymd');
    $seqLen = max(4, min(10, (int) ($values['tracking.sequence_length'] ?? 5)));

    $parts = [$prefix];
    if ($includeDate) {
        $parts[] = date($dateFormat);
    }
    $parts[] = str_pad('1', $seqLen, '0', STR_PAD_LEFT);

    return implode($separator, array_filter($parts, static fn ($p) => $p !== ''));
}
