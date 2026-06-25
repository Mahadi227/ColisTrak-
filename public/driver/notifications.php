<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';
require_once dirname(__DIR__, 2) . '/app/Services/DriverNotificationsService.php';

use App\Services\DriverNotificationsService;

$ctx = driver_page_init();
$locale = $ctx['locale'];
$assets = $ctx['assetsPrefix'];
$db = Database::connect();
$driverId = (int) $ctx['driverId'];

$moduleReady = DriverNotificationsService::hasTable($db);
if ($moduleReady) {
    DriverNotificationsService::syncForDriver($db, $driverId, $locale);
}
$stats = DriverNotificationsService::stats($db, $driverId);

$labelKeys = [
    'notifications_title', 'notifications_subtitle', 'notifications_loading', 'notifications_error', 'notifications_empty',
    'notifications_mark_read', 'notifications_mark_unread', 'notifications_mark_all_read',
    'notifications_filter_all', 'notifications_filter_unread', 'notifications_filter_mission',
    'notifications_filter_parcel', 'notifications_filter_system',
    'notifications_kpi_total', 'notifications_kpi_unread', 'notifications_kpi_today', 'notifications_kpi_missions',
    'notifications_search_placeholder', 'notifications_group_today', 'notifications_group_yesterday', 'notifications_group_older',
    'notifications_detail_title', 'notifications_view_related', 'notifications_received_at', 'notifications_read_at',
    'notifications_type_parcel', 'notifications_type_mission', 'notifications_type_system',
    'notifications_relative_now', 'notifications_relative_minutes', 'notifications_relative_hours', 'notifications_relative_days',
    'notifications_refresh', 'notifications_module_missing', 'cancel', 'nav_home',
];
$labels = [];
foreach ($labelKeys as $key) {
    $labels[$key] = driver_t($key, $locale);
}

$ctx['bodyClass'] = 'drv-body-notifications';
$ctx['headExtraCss'] = array_merge($ctx['headExtraCss'] ?? [], [$assets . 'css/driver-notifications.css']);

driver_render_head(driver_t('notifications_title', $locale), $ctx);
driver_render_header($ctx, ['back' => driver_url('profile.php'), 'title' => driver_t('notifications_title', $locale), 'showGps' => false]);
?>
<main class="drv-main drv-notif-main">
    <p class="drv-notif-lead"><?= htmlspecialchars(driver_t('notifications_subtitle', $locale)) ?></p>

    <section class="drv-card drv-notif-hero">
        <div class="drv-notif-hero-icon" aria-hidden="true">
            <i class="fa-solid fa-bell"></i>
            <?php if ($stats['unread'] > 0): ?>
            <span class="drv-notif-hero-badge" id="notifHeroBadge"><?= (int) $stats['unread'] ?></span>
            <?php else: ?>
            <span class="drv-notif-hero-badge" id="notifHeroBadge" hidden>0</span>
            <?php endif; ?>
        </div>
        <div class="drv-notif-hero-body">
            <h2 class="drv-notif-hero-title"><?= htmlspecialchars(driver_t('notifications_title', $locale)) ?></h2>
            <p class="drv-notif-hero-meta"><?= htmlspecialchars($ctx['driverName'] ?? 'Driver') ?></p>
        </div>
        <button type="button" class="drv-notif-mark-all" id="notifMarkAllBtn" <?= $moduleReady ? '' : 'disabled' ?>>
            <i class="fa-solid fa-check-double" aria-hidden="true"></i>
            <span><?= htmlspecialchars(driver_t('notifications_mark_all_read', $locale)) ?></span>
        </button>
    </section>

    <div class="drv-notif-stats">
        <div class="drv-notif-stat">
            <span><?= htmlspecialchars(driver_t('notifications_kpi_total', $locale)) ?></span>
            <strong id="notifKpiTotal"><?= (int) $stats['total'] ?></strong>
        </div>
        <div class="drv-notif-stat is-unread">
            <span><?= htmlspecialchars(driver_t('notifications_kpi_unread', $locale)) ?></span>
            <strong id="notifKpiUnread"><?= (int) $stats['unread'] ?></strong>
        </div>
        <div class="drv-notif-stat">
            <span><?= htmlspecialchars(driver_t('notifications_kpi_today', $locale)) ?></span>
            <strong id="notifKpiToday"><?= (int) $stats['today'] ?></strong>
        </div>
        <div class="drv-notif-stat">
            <span><?= htmlspecialchars(driver_t('notifications_kpi_missions', $locale)) ?></span>
            <strong id="notifKpiMissions"><?= (int) $stats['missions'] ?></strong>
        </div>
    </div>

    <?php if (!$moduleReady): ?>
    <div class="drv-notif-banner is-warn" role="status">
        <?= htmlspecialchars(driver_t('notifications_module_missing', $locale)) ?>
    </div>
    <?php else: ?>
    <div class="drv-notif-banner" id="notifBanner" hidden role="status"></div>

    <div class="drv-notif-toolbar">
        <div class="drv-notif-filters" id="notifFilters" role="tablist" aria-label="<?= htmlspecialchars(driver_t('notifications_title', $locale)) ?>">
            <button type="button" class="drv-notif-filter is-active" data-filter="all" role="tab" aria-selected="true"><?= htmlspecialchars(driver_t('notifications_filter_all', $locale)) ?></button>
            <button type="button" class="drv-notif-filter" data-filter="unread" role="tab" aria-selected="false"><?= htmlspecialchars(driver_t('notifications_filter_unread', $locale)) ?></button>
            <button type="button" class="drv-notif-filter" data-filter="mission" role="tab" aria-selected="false"><?= htmlspecialchars(driver_t('notifications_filter_mission', $locale)) ?></button>
            <button type="button" class="drv-notif-filter" data-filter="parcel" role="tab" aria-selected="false"><?= htmlspecialchars(driver_t('notifications_filter_parcel', $locale)) ?></button>
            <button type="button" class="drv-notif-filter" data-filter="system" role="tab" aria-selected="false"><?= htmlspecialchars(driver_t('notifications_filter_system', $locale)) ?></button>
        </div>
        <div class="drv-notif-search-row">
            <label class="drv-notif-search">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                <input type="search" id="notifSearch" placeholder="<?= htmlspecialchars(driver_t('notifications_search_placeholder', $locale)) ?>" autocomplete="off">
            </label>
            <button type="button" class="drv-notif-refresh" id="notifRefreshBtn" aria-label="<?= htmlspecialchars(driver_t('notifications_refresh', $locale)) ?>">
                <i class="fa-solid fa-rotate" aria-hidden="true"></i>
            </button>
        </div>
    </div>

    <div class="drv-notif-feed" id="notifList">
        <div class="drv-notif-loading">
            <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
            <?= htmlspecialchars(driver_t('notifications_loading', $locale)) ?>
        </div>
    </div>
    <?php endif; ?>
</main>

<div class="drv-notif-sheet" id="notifDetailSheet" role="dialog" aria-labelledby="notifDetailTitle" aria-modal="true" hidden>
    <div class="drv-notif-sheet-backdrop" data-sheet-close></div>
    <div class="drv-notif-sheet-panel">
        <header class="drv-notif-sheet-head">
            <div>
                <p class="drv-notif-sheet-eyebrow"><?= htmlspecialchars(driver_t('notifications_detail_title', $locale)) ?></p>
                <h2 id="notifDetailTitle">—</h2>
            </div>
            <button type="button" class="drv-notif-sheet-close" data-sheet-close aria-label="<?= htmlspecialchars(driver_t('cancel', $locale)) ?>">&times;</button>
        </header>
        <div class="drv-notif-sheet-preview">
            <span class="drv-notif-sheet-icon" id="notifDetailIcon"><i class="fa-solid fa-bell"></i></span>
            <span class="drv-notif-sheet-pill" id="notifDetailCategory">—</span>
        </div>
        <div class="drv-notif-sheet-body" id="notifDetailBody"></div>
        <footer class="drv-notif-sheet-foot" id="notifDetailFoot"></footer>
    </div>
</div>
<?php
driver_render_bottom_nav('more');
?>
<script>
    window.__DRIVER_NOTIFICATIONS__ = {
        apiUrl: <?= json_encode(Auth::url('api/notifications_manager.php')) ?>,
        locale: <?= json_encode($locale) ?>,
        moduleReady: <?= $moduleReady ? 'true' : 'false' ?>,
        urls: {
            parcel: <?= json_encode(driver_url('deliveries/details.php')) ?>,
            mission: <?= json_encode(driver_url('routes/today.php')) ?>,
            system: <?= json_encode(driver_url('settings.php')) ?>,
        },
        labels: <?= json_encode($labels, JSON_UNESCAPED_UNICODE) ?>,
    };
</script>
<?php
driver_render_scripts($ctx, ['scripts' => ['driver-notifications.js']]);
