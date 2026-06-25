<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';
require_once dirname(__DIR__, 2) . '/app/Services/DriverScheduleService.php';

use App\Services\DriverScheduleService;

$ctx = driver_page_init();
$locale = $ctx['locale'];
$assets = $ctx['assetsPrefix'];
$db = Database::connect();
$driverId = (int) $ctx['driverId'];

$stats = DriverScheduleService::scheduleStats($db, $driverId);
$activeMission = DriverScheduleService::activeMission($db, $driverId);
$missions = DriverScheduleService::missionsForSchedule($db, $driverId, $locale);
$activeFormatted = $activeMission
    ? DriverScheduleService::formatMissionRow($activeMission, $locale)
    : null;

$grouped = [];
foreach ($missions as $mission) {
    if ($mission['is_active'] && $activeFormatted) {
        continue;
    }
    $grouped[$mission['date_label']][] = $mission;
}

$labelKeys = [
    'schedule_title', 'schedule_subtitle', 'schedule_stats_upcoming', 'schedule_stats_active', 'schedule_stats_done',
    'schedule_filter_all', 'schedule_filter_upcoming', 'schedule_filter_active', 'schedule_filter_done',
    'schedule_start_mission', 'schedule_empty', 'schedule_empty_hint', 'schedule_section_active', 'schedule_section_list',
    'schedule_parcels', 'schedule_departure', 'schedule_view_map', 'schedule_view_route',
    'active_mission', 'start_navigation', 'routes_today', 'routes_map', 'vehicle', 'nav_home',
];
$labels = [];
foreach ($labelKeys as $key) {
    $labels[$key] = driver_t($key, $locale);
}

$ctx['bodyClass'] = 'drv-body-schedule';
$ctx['headExtraCss'] = array_merge($ctx['headExtraCss'] ?? [], [$assets . 'css/driver-schedule.css']);

driver_render_head(driver_t('schedule_title', $locale), $ctx);
driver_render_header($ctx, ['back' => driver_url('profile.php'), 'title' => driver_t('schedule_title', $locale), 'showGps' => false]);
?>
<main class="drv-main drv-schedule-main">
    <p class="drv-schedule-lead"><?= htmlspecialchars(driver_t('schedule_subtitle', $locale)) ?></p>

    <section class="drv-card drv-schedule-hero">
        <div class="drv-schedule-hero-icon" aria-hidden="true"><i class="fa-solid fa-calendar-days"></i></div>
        <div class="drv-schedule-hero-body">
            <h2 class="drv-schedule-hero-title"><?= htmlspecialchars(driver_t('schedule_title', $locale)) ?></h2>
            <p class="drv-schedule-hero-meta"><?= htmlspecialchars($ctx['driverName'] ?? 'Driver') ?></p>
        </div>
    </section>

    <div class="drv-schedule-stats">
        <div class="drv-schedule-stat">
            <span><?= htmlspecialchars(driver_t('schedule_stats_upcoming', $locale)) ?></span>
            <strong><?= (int) $stats['scheduled'] ?></strong>
        </div>
        <div class="drv-schedule-stat is-active">
            <span><?= htmlspecialchars(driver_t('schedule_stats_active', $locale)) ?></span>
            <strong><?= (int) $stats['in_progress'] ?></strong>
        </div>
        <div class="drv-schedule-stat">
            <span><?= htmlspecialchars(driver_t('schedule_stats_done', $locale)) ?></span>
            <strong><?= (int) $stats['completed'] ?></strong>
        </div>
    </div>

    <div class="drv-schedule-filters" role="tablist" aria-label="<?= htmlspecialchars(driver_t('schedule_section_list', $locale)) ?>">
        <button type="button" class="drv-schedule-filter is-active" data-filter="all" role="tab" aria-selected="true"><?= htmlspecialchars(driver_t('schedule_filter_all', $locale)) ?></button>
        <button type="button" class="drv-schedule-filter" data-filter="scheduled" role="tab" aria-selected="false"><?= htmlspecialchars(driver_t('schedule_filter_upcoming', $locale)) ?></button>
        <button type="button" class="drv-schedule-filter" data-filter="in_progress" role="tab" aria-selected="false"><?= htmlspecialchars(driver_t('schedule_filter_active', $locale)) ?></button>
        <button type="button" class="drv-schedule-filter" data-filter="completed" role="tab" aria-selected="false"><?= htmlspecialchars(driver_t('schedule_filter_done', $locale)) ?></button>
    </div>

    <?php if ($activeFormatted): ?>
    <section class="drv-card drv-schedule-spotlight" id="scheduleActiveCard">
        <header class="drv-schedule-section-head">
            <i class="fa-solid fa-route" aria-hidden="true"></i>
            <h2><?= htmlspecialchars(driver_t('schedule_section_active', $locale)) ?></h2>
        </header>
        <article class="drv-schedule-mission is-spotlight">
            <div class="drv-schedule-mission-top">
                <strong><?= htmlspecialchars($activeFormatted['reference']) ?></strong>
                <span class="drv-schedule-badge is-progress"><?= htmlspecialchars($activeFormatted['status_label']) ?></span>
            </div>
            <div class="drv-schedule-route">
                <span><i class="fa-solid fa-circle-play" aria-hidden="true"></i> <?= htmlspecialchars($activeFormatted['origin_name']) ?></span>
                <span><i class="fa-solid fa-flag-checkered" aria-hidden="true"></i> <?= htmlspecialchars($activeFormatted['destination_name']) ?></span>
            </div>
            <div class="drv-schedule-mission-meta">
                <span><i class="fa-solid fa-truck" aria-hidden="true"></i> <?= htmlspecialchars($activeFormatted['vehicle_reg']) ?></span>
                <span><i class="fa-solid fa-box" aria-hidden="true"></i> <?= (int) $activeFormatted['parcel_count'] ?> <?= htmlspecialchars(driver_t('schedule_parcels', $locale)) ?></span>
            </div>
            <div class="drv-schedule-mission-actions">
                <a href="<?= htmlspecialchars(driver_url('routes/map.php')) ?>" class="drv-btn drv-btn-primary">
                    <i class="fa-solid fa-map-location-dot" aria-hidden="true"></i>
                    <?= htmlspecialchars(driver_t('schedule_view_map', $locale)) ?>
                </a>
                <a href="<?= htmlspecialchars(driver_url('routes/navigation.php')) ?>" class="drv-btn drv-btn-secondary">
                    <i class="fa-solid fa-location-arrow" aria-hidden="true"></i>
                    <?= htmlspecialchars(driver_t('start_navigation', $locale)) ?>
                </a>
            </div>
        </article>
    </section>
    <?php endif; ?>

    <?php if ($missions && !empty($grouped)): ?>
    <section class="drv-card drv-schedule-list-card">
        <header class="drv-schedule-section-head">
            <i class="fa-solid fa-list" aria-hidden="true"></i>
            <h2><?= htmlspecialchars(driver_t('schedule_section_list', $locale)) ?></h2>
            <span class="drv-schedule-count" id="scheduleVisibleCount"><?= array_sum(array_map('count', $grouped)) ?></span>
        </header>
        <div class="drv-schedule-timeline" id="scheduleTimeline">
            <?php foreach ($grouped as $dateLabel => $items): ?>
            <div class="drv-schedule-date-group" data-date-group>
                <div class="drv-schedule-date-label"><?= htmlspecialchars((string) $dateLabel) ?></div>
                <?php foreach ($items as $mission): ?>
                <article
                    class="drv-schedule-mission"
                    data-status="<?= htmlspecialchars($mission['status']) ?>"
                    data-mission-id="<?= (int) $mission['id'] ?>"
                >
                    <div class="drv-schedule-mission-top">
                        <strong><?= htmlspecialchars($mission['reference']) ?></strong>
                        <span class="drv-schedule-badge is-<?= htmlspecialchars(str_replace('_', '-', $mission['status'])) ?>"><?= htmlspecialchars($mission['status_label']) ?></span>
                    </div>
                    <div class="drv-schedule-route">
                        <span><?= htmlspecialchars($mission['origin_name']) ?> → <?= htmlspecialchars($mission['destination_name']) ?></span>
                    </div>
                    <div class="drv-schedule-mission-meta">
                        <?php if ($mission['departure_label']): ?>
                        <span><i class="fa-solid fa-clock" aria-hidden="true"></i> <?= htmlspecialchars($mission['departure_label']) ?></span>
                        <?php endif; ?>
                        <span><i class="fa-solid fa-truck" aria-hidden="true"></i> <?= htmlspecialchars($mission['vehicle_reg']) ?></span>
                        <span><i class="fa-solid fa-box" aria-hidden="true"></i> <?= (int) $mission['parcel_count'] ?></span>
                    </div>
                    <div class="drv-schedule-mission-actions is-compact">
                        <?php if ($mission['can_start']): ?>
                        <button type="button" class="drv-btn drv-btn-primary drv-schedule-start-btn" data-mission-start="<?= (int) $mission['id'] ?>">
                            <i class="fa-solid fa-play" aria-hidden="true"></i>
                            <?= htmlspecialchars(driver_t('schedule_start_mission', $locale)) ?>
                        </button>
                        <?php endif; ?>
                        <?php if ($mission['is_active'] || $mission['can_start']): ?>
                        <a href="<?= htmlspecialchars(driver_url('routes/today.php')) ?>" class="drv-btn drv-btn-secondary">
                            <i class="fa-solid fa-list" aria-hidden="true"></i>
                            <?= htmlspecialchars(driver_t('schedule_view_route', $locale)) ?>
                        </a>
                        <?php endif; ?>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <p class="drv-schedule-empty-filter" id="scheduleEmptyFilter" hidden><?= htmlspecialchars(driver_t('no_data', $locale)) ?></p>
    </section>
    <?php elseif (!$missions): ?>
    <section class="drv-card drv-schedule-empty">
        <i class="fa-solid fa-calendar-xmark" aria-hidden="true"></i>
        <strong><?= htmlspecialchars(driver_t('schedule_empty', $locale)) ?></strong>
        <p><?= htmlspecialchars(driver_t('schedule_empty_hint', $locale)) ?></p>
        <a href="<?= htmlspecialchars(driver_url('dashboard.php')) ?>" class="drv-btn drv-btn-primary">
            <i class="fa-solid fa-house"></i> <?= htmlspecialchars(driver_t('nav_home', $locale)) ?>
        </a>
    </section>
    <?php endif; ?>

    <section class="drv-card drv-schedule-quick">
        <header class="drv-schedule-section-head">
            <i class="fa-solid fa-bolt" aria-hidden="true"></i>
            <h2><?= htmlspecialchars($locale === 'fr' ? 'Actions rapides' : 'Quick actions') ?></h2>
        </header>
        <div class="drv-schedule-quick-grid">
            <a href="<?= htmlspecialchars(driver_url('routes/today.php')) ?>" class="drv-schedule-quick-link">
                <span class="drv-schedule-quick-icon is-route"><i class="fa-solid fa-route" aria-hidden="true"></i></span>
                <span><?= htmlspecialchars(driver_t('routes_today', $locale)) ?></span>
            </a>
            <a href="<?= htmlspecialchars(driver_url('routes/map.php')) ?>" class="drv-schedule-quick-link">
                <span class="drv-schedule-quick-icon is-map"><i class="fa-solid fa-map" aria-hidden="true"></i></span>
                <span><?= htmlspecialchars(driver_t('routes_map', $locale)) ?></span>
            </a>
            <a href="<?= htmlspecialchars(driver_url('vehicle/inspection.php')) ?>" class="drv-schedule-quick-link">
                <span class="drv-schedule-quick-icon is-vehicle"><i class="fa-solid fa-clipboard-check" aria-hidden="true"></i></span>
                <span><?= htmlspecialchars(driver_t('vehicle_inspection', $locale)) ?></span>
            </a>
        </div>
    </section>
</main>
<?php
driver_render_bottom_nav('more');
?>
<script>
    window.__DRIVER_SCHEDULE__ = {
        missions: <?= json_encode($missions, JSON_UNESCAPED_UNICODE) ?>,
        startApi: <?= json_encode(Auth::url('api/driver_portal.php?action=mission_start')) ?>,
        labels: <?= json_encode($labels, JSON_UNESCAPED_UNICODE) ?>,
    };
</script>
<?php
driver_render_scripts($ctx, ['scripts' => ['driver-schedule.js']]);
