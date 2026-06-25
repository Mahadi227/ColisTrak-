<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';
require_once dirname(__DIR__, 3) . '/app/Services/DriverTodayRouteService.php';

use App\Services\DriverTodayRouteService;

$ctx = driver_page_init();
$locale = $ctx['locale'];
$assets = $ctx['assetsPrefix'];
$db = Database::connect();
$driverId = (int) $ctx['driverId'];

$bundle = DriverTodayRouteService::buildBundle($db, $driverId, $locale);
$mission = $bundle['mission'];
$stops = $bundle['stops'];
$stats = $bundle['stats'];

foreach ($stops as $i => $stop) {
    $stops[$i]['details_url'] = driver_url('deliveries/details.php?id=' . (int) $stop['parcel_id']);
}

$labelKeys = [
    'routes_today', 'route_today_subtitle', 'route_stats_delivered', 'route_stats_remaining', 'route_stats_total',
    'route_progress', 'route_filter_all', 'route_filter_pending', 'route_filter_done', 'route_section_stops',
    'route_empty_stops', 'route_view_schedule', 'schedule_start_mission', 'no_active_mission',
    'map_origin', 'map_destination', 'routes_map', 'start_navigation', 'quick_scan', 'nav_home',
];
$labels = [];
foreach ($labelKeys as $key) {
    $labels[$key] = driver_t($key, $locale);
}

$ctx['bodyClass'] = 'drv-body-route-today';
$ctx['headExtraCss'] = array_merge($ctx['headExtraCss'] ?? [], [$assets . 'css/driver-route-today.css']);

driver_render_head(driver_t('routes_today', $locale), $ctx);
driver_render_header($ctx, ['title' => driver_t('routes_today', $locale), 'showGps' => true]);
?>
<main class="drv-main drv-route-today-main">
    <p class="drv-route-today-lead"><?= htmlspecialchars(driver_t('route_today_subtitle', $locale)) ?></p>

    <?php if ($mission): ?>
    <section class="drv-card drv-route-today-hero">
        <div class="drv-route-today-ring" aria-hidden="true">
            <svg viewBox="0 0 36 36">
                <path class="drv-route-today-ring-bg" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831"/>
                <path class="drv-route-today-ring-fill" stroke-dasharray="<?= (int) $stats['progress'] ?>, 100" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831"/>
            </svg>
            <span class="drv-route-today-ring-text"><?= (int) $stats['progress'] ?>%</span>
        </div>
        <div class="drv-route-today-hero-body">
            <div class="drv-route-today-hero-top">
                <h2 class="drv-route-today-ref"><?= htmlspecialchars($mission['reference']) ?></h2>
                <span class="drv-route-today-badge is-<?= htmlspecialchars(str_replace('_', '-', $mission['status'])) ?>"><?= htmlspecialchars($mission['status_label']) ?></span>
            </div>
            <div class="drv-route-today-route">
                <div class="drv-route-today-point">
                    <span class="drv-route-today-point-label"><?= htmlspecialchars(driver_t('map_origin', $locale)) ?></span>
                    <strong><?= htmlspecialchars($mission['origin_name']) ?></strong>
                </div>
                <div class="drv-route-today-point is-dest">
                    <span class="drv-route-today-point-label"><?= htmlspecialchars(driver_t('map_destination', $locale)) ?></span>
                    <strong><?= htmlspecialchars($mission['destination_name']) ?></strong>
                </div>
            </div>
            <p class="drv-route-today-meta">
                <i class="fa-solid fa-truck" aria-hidden="true"></i> <?= htmlspecialchars($mission['vehicle_reg']) ?>
                <?php if ($mission['departure_label']): ?>
                · <i class="fa-solid fa-clock" aria-hidden="true"></i> <?= htmlspecialchars($mission['departure_label']) ?>
                <?php endif; ?>
            </p>
        </div>
    </section>

    <div class="drv-route-today-stats">
        <div class="drv-route-today-stat">
            <span><?= htmlspecialchars(driver_t('route_stats_delivered', $locale)) ?></span>
            <strong><?= (int) $stats['delivered'] ?></strong>
        </div>
        <div class="drv-route-today-stat is-warning">
            <span><?= htmlspecialchars(driver_t('route_stats_remaining', $locale)) ?></span>
            <strong><?= (int) $stats['remaining'] ?></strong>
        </div>
        <div class="drv-route-today-stat">
            <span><?= htmlspecialchars(driver_t('route_stats_total', $locale)) ?></span>
            <strong><?= (int) $stats['total'] ?></strong>
        </div>
    </div>

    <section class="drv-card drv-route-today-actions">
        <div class="drv-route-today-action-grid">
            <a href="<?= htmlspecialchars(driver_url('routes/map.php')) ?>" class="drv-btn drv-btn-secondary">
                <i class="fa-solid fa-map-location-dot" aria-hidden="true"></i>
                <?= htmlspecialchars(driver_t('routes_map', $locale)) ?>
            </a>
            <a href="<?= htmlspecialchars(driver_url('routes/navigation.php')) ?>" class="drv-btn drv-btn-primary">
                <i class="fa-solid fa-location-arrow" aria-hidden="true"></i>
                <?= htmlspecialchars(driver_t('start_navigation', $locale)) ?>
            </a>
            <a href="<?= htmlspecialchars(driver_url('parcels/scan.php')) ?>" class="drv-btn drv-btn-secondary">
                <i class="fa-solid fa-qrcode" aria-hidden="true"></i>
                <?= htmlspecialchars(driver_t('quick_scan', $locale)) ?>
            </a>
            <?php if ($mission['can_start']): ?>
            <button type="button" class="drv-btn drv-btn-primary" data-mission-start="<?= (int) $mission['id'] ?>">
                <i class="fa-solid fa-play" aria-hidden="true"></i>
                <?= htmlspecialchars(driver_t('schedule_start_mission', $locale)) ?>
            </button>
            <?php endif; ?>
        </div>
    </section>

    <div class="drv-route-today-filters" role="tablist">
        <button type="button" class="drv-route-today-filter is-active" data-filter="all" role="tab" aria-selected="true"><?= htmlspecialchars(driver_t('route_filter_all', $locale)) ?></button>
        <button type="button" class="drv-route-today-filter" data-filter="pending" role="tab" aria-selected="false"><?= htmlspecialchars(driver_t('route_filter_pending', $locale)) ?></button>
        <button type="button" class="drv-route-today-filter" data-filter="done" role="tab" aria-selected="false"><?= htmlspecialchars(driver_t('route_filter_done', $locale)) ?></button>
    </div>

    <section class="drv-card drv-route-today-stops-card">
        <header class="drv-route-today-section-head">
            <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
            <h2><?= htmlspecialchars(driver_t('route_section_stops', $locale)) ?></h2>
            <span class="drv-route-today-count" id="routeStopsCount"><?= count($stops) ?></span>
        </header>

        <?php if ($stops): ?>
        <ol class="drv-route-today-stops" id="routeStopsList">
            <?php foreach ($stops as $stop): ?>
            <li class="drv-route-today-stop <?= !empty($stop['is_done']) ? 'is-done' : 'is-pending' ?>" data-filter-state="<?= !empty($stop['is_done']) ? 'done' : 'pending' ?>">
                <div class="drv-route-today-stop-marker" aria-hidden="true"><?= (int) $stop['order'] ?></div>
                <a href="<?= htmlspecialchars($stop['details_url']) ?>" class="drv-route-today-stop-body">
                    <div class="drv-route-today-stop-top">
                        <strong><?= htmlspecialchars($stop['tracking_number']) ?></strong>
                        <span class="drv-route-today-stop-badge"><?= htmlspecialchars($stop['status_label']) ?></span>
                    </div>
                    <span class="drv-route-today-stop-name"><?= htmlspecialchars($stop['receiver_name']) ?></span>
                    <?php if ($stop['full_address']): ?>
                    <span class="drv-route-today-stop-address"><?= htmlspecialchars($stop['full_address']) ?></span>
                    <?php endif; ?>
                </a>
                <?php if (!empty($stop['receiver_phone'])): ?>
                <a href="tel:<?= htmlspecialchars(preg_replace('/[^\d+]/', '', $stop['receiver_phone']) ?: $stop['receiver_phone']) ?>" class="drv-route-today-stop-call" aria-label="Call">
                    <i class="fa-solid fa-phone" aria-hidden="true"></i>
                </a>
                <?php endif; ?>
            </li>
            <?php endforeach; ?>
        </ol>
        <p class="drv-route-today-empty-filter" id="routeStopsEmptyFilter" hidden><?= htmlspecialchars(driver_t('route_empty_stops', $locale)) ?></p>
        <?php else: ?>
        <p class="drv-route-today-empty-stops"><?= htmlspecialchars(driver_t('route_empty_stops', $locale)) ?></p>
        <?php endif; ?>
    </section>

    <?php else: ?>
    <section class="drv-card drv-route-today-empty">
        <i class="fa-solid fa-route" aria-hidden="true"></i>
        <strong><?= htmlspecialchars(driver_t('no_active_mission', $locale)) ?></strong>
        <p><?= htmlspecialchars(driver_t('route_today_subtitle', $locale)) ?></p>
        <a href="<?= htmlspecialchars(driver_url('schedule.php')) ?>" class="drv-btn drv-btn-primary">
            <i class="fa-solid fa-calendar-days"></i> <?= htmlspecialchars(driver_t('route_view_schedule', $locale)) ?>
        </a>
        <a href="<?= htmlspecialchars(driver_url('dashboard.php')) ?>" class="drv-btn drv-btn-secondary">
            <i class="fa-solid fa-house"></i> <?= htmlspecialchars(driver_t('nav_home', $locale)) ?>
        </a>
    </section>
    <?php endif; ?>
</main>
<?php
driver_render_bottom_nav('route');
if ($mission):
?>
<script>
    window.__DRIVER_ROUTE_TODAY__ = {
        labels: <?= json_encode($labels, JSON_UNESCAPED_UNICODE) ?>,
    };
</script>
<?php
driver_render_scripts($ctx, ['scripts' => ['driver-route-today.js']]);
else:
driver_render_scripts($ctx);
endif;
