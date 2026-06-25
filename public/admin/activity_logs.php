<?php

declare(strict_types=1);

require_once __DIR__ . '/_account.php';

$labelKeys = [
    'activity_logs_loading', 'activity_logs_error', 'activity_logs_empty',
    'activity_logs_col_time', 'activity_logs_col_user', 'activity_logs_col_level',
    'activity_logs_col_message', 'activity_logs_col_ip', 'activity_logs_filter_level',
    'log_level_info', 'log_level_warning', 'log_level_error', 'users_filter_all', 'search_ph',
];

$ctx = admin_account_page_init($labelKeys, static fn (): bool => admin_can_view_logs());
$ctx['apiUrl'] = Auth::url('api/logs_manager.php');
$locale = $ctx['locale'];
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale) ?>">
<head>
    <?php admin_render_head(admin_t('activity_logs_title', $locale), $locale); ?>
</head>
<body>
<div class="admin-shell">
    <?php admin_render_sidebar('activity_logs', $locale); ?>
    <div class="admin-main">
        <?php admin_render_command_bar($ctx['userName'], $locale, $ctx['agencyName']); ?>
        <?php admin_render_account_subnav('activity_logs', $locale); ?>

        <header class="admin-page-header">
            <div>
                <h1><?= htmlspecialchars(admin_t('activity_logs_title', $locale)) ?></h1>
                <p><?= htmlspecialchars(admin_t('activity_logs_subtitle', $locale)) ?></p>
            </div>
        </header>

        <div class="admin-content admin-account-content">
            <div class="admin-parcels-banner" id="activityBanner" hidden role="status"></div>

            <section class="admin-parcels-toolbar">
                <div class="admin-parcels-toolbar-left">
                    <div class="admin-parcels-search">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="search" id="activitySearch" placeholder="<?= htmlspecialchars(admin_t('search_ph', $locale)) ?>">
                    </div>
                    <select id="activityLevelFilter" class="admin-parcels-select">
                        <option value=""><?= htmlspecialchars(admin_t('users_filter_all', $locale)) ?></option>
                        <option value="info"><?= htmlspecialchars(admin_t('log_level_info', $locale)) ?></option>
                        <option value="warning"><?= htmlspecialchars(admin_t('log_level_warning', $locale)) ?></option>
                        <option value="error"><?= htmlspecialchars(admin_t('log_level_error', $locale)) ?></option>
                    </select>
                    <button type="button" class="admin-parcels-secondary" id="activityRefreshBtn">
                        <i class="fa-solid fa-rotate"></i>
                    </button>
                </div>
            </section>

            <div class="admin-parcels-table-wrap" id="activityTableWrap">
                <div class="admin-parcels-loading">
                    <i class="fa-solid fa-spinner fa-spin"></i>
                    <?= htmlspecialchars(admin_t('activity_logs_loading', $locale)) ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php admin_account_render_script_config($ctx, 'ACTIVITY_LOGS'); ?>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/theme.js"></script>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/admin.js"></script>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/admin-activity-logs.js"></script>
</body>
</html>
