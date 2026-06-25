<?php

declare(strict_types=1);

require_once __DIR__ . '/_account.php';

$labelKeys = [
    'notifications_loading', 'notifications_error', 'notifications_empty',
    'notifications_mark_read', 'notifications_mark_unread', 'notifications_mark_all_read',
    'notifications_filter_all', 'notifications_filter_unread',
    'notifications_filter_parcel', 'notifications_filter_mission',
    'notifications_filter_payment', 'notifications_filter_system',
    'notifications_kpi_total', 'notifications_kpi_unread', 'notifications_kpi_today',
    'notifications_kpi_parcels', 'notifications_kpi_missions', 'notifications_kpi_payments', 'notifications_kpi_system',
    'notifications_search_placeholder', 'notifications_group_today', 'notifications_group_yesterday', 'notifications_group_older',
    'notifications_detail_title', 'notifications_view_related',
    'notifications_channel_internal', 'notifications_channel_email', 'notifications_channel_sms',
    'notifications_channel_whatsapp', 'notifications_channel_push',
    'notifications_type_parcel', 'notifications_type_mission', 'notifications_type_payment', 'notifications_type_system',
    'notifications_read_at', 'notifications_received_at',
    'notifications_relative_now', 'notifications_relative_minutes', 'notifications_relative_hours', 'notifications_relative_days',
    'cancel',
];

$ctx = admin_account_page_init($labelKeys);
$ctx['apiUrl'] = Auth::url('api/notifications_manager.php');
$locale = $ctx['locale'];
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale) ?>">
<head>
    <?php admin_render_head(admin_t('notifications_title', $locale), $locale); ?>
</head>
<body>
<div class="admin-shell">
    <?php admin_render_sidebar('notifications', $locale); ?>
    <div class="admin-main">
        <?php admin_render_command_bar($ctx['userName'], $locale, $ctx['agencyName']); ?>
        <?php admin_render_account_subnav('notifications', $locale); ?>

        <header class="admin-page-header">
            <div>
                <h1><?= htmlspecialchars(admin_t('notifications_title', $locale)) ?></h1>
                <p><?= htmlspecialchars(admin_t('notifications_subtitle', $locale)) ?></p>
            </div>
            <div class="admin-parcels-header-actions">
                <button type="button" class="admin-parcels-secondary" id="notifMarkAllBtn">
                    <i class="fa-solid fa-check-double"></i>
                    <?= htmlspecialchars(admin_t('notifications_mark_all_read', $locale)) ?>
                </button>
            </div>
        </header>

        <div class="admin-content admin-account-content">
            <section class="admin-metric-strip" id="notifKpis">
                <div class="admin-metric-cell">
                    <label><?= htmlspecialchars(admin_t('notifications_kpi_total', $locale)) ?></label>
                    <strong id="notifKpiTotal">—</strong>
                </div>
                <div class="admin-metric-cell">
                    <label><?= htmlspecialchars(admin_t('notifications_kpi_unread', $locale)) ?></label>
                    <strong class="is-alert" id="notifKpiUnread">—</strong>
                </div>
                <div class="admin-metric-cell">
                    <label><?= htmlspecialchars(admin_t('notifications_kpi_today', $locale)) ?></label>
                    <strong id="notifKpiToday">—</strong>
                </div>
                <div class="admin-metric-cell">
                    <label><?= htmlspecialchars(admin_t('notifications_kpi_parcels', $locale)) ?></label>
                    <strong id="notifKpiParcels">—</strong>
                </div>
            </section>

            <div class="admin-parcels-banner" id="notifBanner" hidden role="status"></div>

            <section class="admin-parcels-toolbar admin-notif-toolbar">
                <div class="admin-parcels-toolbar-left">
                    <nav class="admin-notif-tabs" id="notifTabs" aria-label="<?= htmlspecialchars(admin_t('notifications_title', $locale)) ?>">
                        <button type="button" class="is-active" data-filter="all"><?= htmlspecialchars(admin_t('notifications_filter_all', $locale)) ?></button>
                        <button type="button" data-filter="unread"><?= htmlspecialchars(admin_t('notifications_filter_unread', $locale)) ?></button>
                        <button type="button" data-filter="parcel"><?= htmlspecialchars(admin_t('notifications_filter_parcel', $locale)) ?></button>
                        <button type="button" data-filter="mission"><?= htmlspecialchars(admin_t('notifications_filter_mission', $locale)) ?></button>
                        <button type="button" data-filter="payment"><?= htmlspecialchars(admin_t('notifications_filter_payment', $locale)) ?></button>
                        <button type="button" data-filter="system"><?= htmlspecialchars(admin_t('notifications_filter_system', $locale)) ?></button>
                    </nav>
                </div>
                <div class="admin-parcels-toolbar-right">
                    <label class="admin-notif-search">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        <input type="search" id="notifSearch" placeholder="<?= htmlspecialchars(admin_t('notifications_search_placeholder', $locale)) ?>" autocomplete="off">
                    </label>
                    <button type="button" class="admin-parcels-secondary" id="notifRefreshBtn" title="<?= htmlspecialchars(admin_t('notifications_loading', $locale)) ?>">
                        <i class="fa-solid fa-rotate"></i>
                    </button>
                </div>
            </section>

            <div class="admin-notifications-feed" id="notifList">
                <div class="admin-parcels-loading">
                    <i class="fa-solid fa-spinner fa-spin"></i>
                    <?= htmlspecialchars(admin_t('notifications_loading', $locale)) ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="admin-drawer" id="notifDetailDrawer" role="dialog" aria-labelledby="notifDetailTitle" aria-modal="true">
    <div class="admin-drawer-backdrop" data-drawer-close="notifDetailDrawer"></div>
    <aside class="admin-drawer-panel">
        <header class="admin-drawer-head">
            <div>
                <p class="admin-drawer-eyebrow"><?= htmlspecialchars(admin_t('notifications_detail_title', $locale)) ?></p>
                <h2 id="notifDetailTitle">—</h2>
            </div>
            <button type="button" class="admin-drawer-close" data-drawer-close="notifDetailDrawer" aria-label="<?= htmlspecialchars(admin_t('cancel', $locale)) ?>">&times;</button>
        </header>
        <div class="admin-drawer-preview" id="notifDetailPreview">
            <div class="admin-drawer-preview-icon" id="notifDetailIcon"><i class="fa-solid fa-bell"></i></div>
            <div class="admin-drawer-preview-body">
                <span class="admin-status-pill" id="notifDetailCategory">—</span>
                <span class="admin-notif-channel-pill" id="notifDetailChannel" hidden>—</span>
            </div>
        </div>
        <div class="admin-drawer-body admin-notif-detail-body" id="notifDetailBody"></div>
        <footer class="admin-drawer-foot" id="notifDetailFoot"></footer>
    </aside>
</div>

<?php
admin_account_render_script_config($ctx, 'NOTIFICATIONS', [
    'urls' => [
        'parcel' => Auth::url('admin/parcels.php'),
        'mission' => Auth::url('admin/transport.php'),
        'payment' => Auth::url('admin/parcels.php'),
    ],
]);
?>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/theme.js"></script>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/admin.js"></script>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/admin-notifications.js"></script>
</body>
</html>
