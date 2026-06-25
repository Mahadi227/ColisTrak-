<?php

declare(strict_types=1);

require_once __DIR__ . '/_account.php';

$labelKeys = [
    'audit_logs_loading', 'audit_logs_error', 'audit_logs_empty',
    'audit_logs_col_time', 'audit_logs_col_user', 'audit_logs_col_action',
    'audit_logs_col_entity', 'audit_logs_col_changes', 'audit_logs_col_ip',
    'audit_logs_filter_action', 'audit_logs_filter_entity', 'users_filter_all', 'search_ph',
];

$ctx = admin_account_page_init($labelKeys, static fn (): bool => admin_can_view_logs());
$ctx['apiUrl'] = Auth::url('api/logs_manager.php');
$locale = $ctx['locale'];
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale) ?>">
<head>
    <?php admin_render_head(admin_t('audit_logs_title', $locale), $locale); ?>
</head>
<body>
<div class="admin-shell">
    <?php admin_render_sidebar('audit_logs', $locale); ?>
    <div class="admin-main">
        <?php admin_render_command_bar($ctx['userName'], $locale, $ctx['agencyName']); ?>
        <?php admin_render_account_subnav('audit_logs', $locale); ?>

        <header class="admin-page-header">
            <div>
                <h1><?= htmlspecialchars(admin_t('audit_logs_title', $locale)) ?></h1>
                <p><?= htmlspecialchars(admin_t('audit_logs_subtitle', $locale)) ?></p>
            </div>
        </header>

        <div class="admin-content admin-account-content">
            <div class="admin-parcels-banner" id="auditBanner" hidden role="status"></div>

            <section class="admin-parcels-toolbar">
                <div class="admin-parcels-toolbar-left">
                    <div class="admin-parcels-search">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="search" id="auditSearch" placeholder="<?= htmlspecialchars(admin_t('search_ph', $locale)) ?>">
                    </div>
                    <input type="text" id="auditActionFilter" class="admin-parcels-select" placeholder="<?= htmlspecialchars(admin_t('audit_logs_filter_action', $locale)) ?>">
                    <input type="text" id="auditEntityFilter" class="admin-parcels-select" placeholder="<?= htmlspecialchars(admin_t('audit_logs_filter_entity', $locale)) ?>">
                    <button type="button" class="admin-parcels-secondary" id="auditRefreshBtn">
                        <i class="fa-solid fa-rotate"></i>
                    </button>
                </div>
            </section>

            <div class="admin-parcels-table-wrap" id="auditTableWrap">
                <div class="admin-parcels-loading">
                    <i class="fa-solid fa-spinner fa-spin"></i>
                    <?= htmlspecialchars(admin_t('audit_logs_loading', $locale)) ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php admin_account_render_script_config($ctx, 'AUDIT_LOGS'); ?>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/theme.js"></script>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/admin.js"></script>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/admin-audit-logs.js"></script>
</body>
</html>
