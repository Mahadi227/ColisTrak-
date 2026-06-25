<?php

declare(strict_types=1);

require_once __DIR__ . '/_account.php';

$labelKeys = [
    'settings_loading', 'settings_error', 'settings_saved', 'settings_empty', 'settings_save',
    'settings_save_section', 'settings_global_title', 'settings_tracking_preview',
    'settings_section_company', 'settings_section_currency', 'settings_section_tax',
    'settings_section_timezone', 'settings_section_language', 'settings_section_tracking',
    'settings_section_email',
    'settings_field_company_name', 'settings_field_company_legal', 'settings_field_company_registration',
    'settings_field_company_address', 'settings_field_company_city', 'settings_field_company_country',
    'settings_field_company_phone', 'settings_field_company_email', 'settings_field_company_website',
    'settings_field_currency_default', 'settings_field_currency_secondary',
    'settings_field_currency_symbol_position', 'settings_field_currency_decimals',
    'settings_field_tax_vat_enabled', 'settings_field_tax_vat_rate', 'settings_field_tax_vat_label',
    'settings_field_tax_prices_include', 'settings_field_timezone',
    'settings_field_default_locale', 'settings_field_fallback_locale',
    'settings_field_tracking_prefix', 'settings_field_tracking_separator',
    'settings_field_tracking_include_date', 'settings_field_tracking_date_format',
    'settings_field_tracking_seq_length',
    'settings_field_email_enabled', 'settings_field_email_from_name', 'settings_field_email_from_address',
    'settings_field_email_reply_to', 'settings_field_email_smtp_host', 'settings_field_email_smtp_port',
    'settings_field_email_smtp_encryption', 'settings_field_email_smtp_username',
    'settings_field_email_smtp_password',
    'settings_option_symbol_after', 'settings_option_symbol_before',
    'settings_option_locale_fr', 'settings_option_locale_en',
    'settings_option_sep_dash', 'settings_option_sep_none', 'settings_option_sep_slash',
    'settings_option_date_ymd', 'settings_option_date_ymd_short', 'settings_option_date_iso',
    'settings_option_encryption_none',
];

$ctx = admin_account_page_init($labelKeys, static fn (): bool => admin_can_manage_settings());
$ctx['apiUrl'] = Auth::url('api/settings_manager.php');
$locale = $ctx['locale'];
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale) ?>">
<head>
    <?php admin_render_head(admin_t('settings_title', $locale), $locale); ?>
</head>
<body>
<div class="admin-shell">
    <?php admin_render_sidebar('settings', $locale); ?>
    <div class="admin-main">
        <?php admin_render_command_bar($ctx['userName'], $locale, $ctx['agencyName']); ?>
        <?php admin_render_account_subnav('settings', $locale); ?>

        <header class="admin-page-header">
            <div>
                <h1><?= htmlspecialchars(admin_t('settings_title', $locale)) ?></h1>
                <p><?= htmlspecialchars(admin_t('settings_global_title', $locale)) ?></p>
            </div>
        </header>

        <div class="admin-content admin-account-content admin-settings-page">
            <div class="admin-parcels-banner" id="settingsBanner" hidden role="status"></div>

            <div class="admin-settings-layout" id="settingsWrap">
                <div class="admin-parcels-loading">
                    <i class="fa-solid fa-spinner fa-spin"></i>
                    <?= htmlspecialchars(admin_t('settings_loading', $locale)) ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php admin_account_render_script_config($ctx, 'SETTINGS'); ?>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/theme.js"></script>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/admin.js"></script>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/admin-settings.js"></script>
</body>
</html>
