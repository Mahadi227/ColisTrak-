<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';
require_once dirname(__DIR__, 3) . '/app/Services/MapTilerService.php';

use App\Services\MapTilerService;

$ctx = driver_page_init();
$locale = $ctx['locale'];
$assets = $ctx['assetsPrefix'];

$mapLabelKeys = [
    'map_loading', 'map_ready', 'map_sync', 'map_trails', 'map_route', 'map_follow', 'map_fit',
    'map_streets', 'map_satellite', 'map_hybrid', 'map_empty', 'map_empty_hint',
    'map_origin', 'map_destination', 'map_speed', 'map_stopped', 'map_no_mission',
    'map_last_ping', 'map_auto', 'map_deliveries', 'map_distance', 'map_delivered',
    'map_remaining', 'map_open_google', 'map_open_apple', 'map_select_delivery',
    'map_gps_denied', 'map_state_available', 'map_state_on_route', 'map_state_picking_up',
    'map_state_delivering', 'map_state_waiting', 'map_state_offline', 'map_info_title',
    'map_stops', 'map_navigate', 'map_details', 'map_agencies', 'gps_offline', 'vehicle', 'deliveries_remaining',
    'deliveries_done', 'active_mission', 'start_navigation', 'routes_today', 'back',
    'map_ui_hide', 'map_ui_show', 'map_mission_collapse', 'map_mission_expand',
];
$labels = [];
foreach ($mapLabelKeys as $key) {
    $labels[$key] = driver_t($key, $locale);
}

$maptilerKey = MapTilerService::apiKey();
$maptilerConfigured = MapTilerService::isConfigured();

$mapCenter = ['lat' => 7.539989, 'lng' => -5.547080, 'zoom' => 6, 'pitch' => 0, 'bearing' => 0];
$missionRef = $ctx['mission']['reference'] ?? driver_t('map_no_mission', $locale);
$missionDest = $ctx['mission']['destination_name'] ?? '';
$driverState = $ctx['mission'] ? 'on_route' : 'available';

$ctx['bodyClass'] = 'drv-body-map';
$ctx['headExtraCss'] = [
    'https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css',
    $assets . 'css/driver-map.css',
];

driver_render_head(driver_t('routes_map', $locale), $ctx);
?>
<div class="drv-map-shell">
    <header class="drv-map-overlay-header">
        <a href="<?= htmlspecialchars(driver_url('routes/today.php')) ?>" class="drv-back-btn" aria-label="<?= htmlspecialchars(driver_t('back', $locale)) ?>">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
        </a>
        <div class="drv-map-overlay-title">
            <strong><?= htmlspecialchars(driver_t('routes_map', $locale)) ?></strong>
            <span id="driverMapMissionLine"><?= htmlspecialchars($missionRef) ?><?= $missionDest ? ' · ' . htmlspecialchars($missionDest) : '' ?></span>
        </div>
        <span class="drv-map-live-pill" id="driverMapLivePill" title="<?= htmlspecialchars(driver_t('map_auto', $locale)) ?>">
            <span class="drv-map-pulse-dot" aria-hidden="true"></span>
            <span class="drv-map-live-pill-text"><?= htmlspecialchars(driver_t('map_auto', $locale)) ?></span>
        </span>
        <button type="button" class="drv-map-ui-toggle" id="driverMapUiToggle" aria-pressed="false" title="<?= htmlspecialchars(driver_t('map_ui_hide', $locale)) ?>">
            <i class="fa-solid fa-eye-slash" aria-hidden="true"></i>
            <span class="drv-map-ui-toggle-label"><?= htmlspecialchars(driver_t('map_ui_hide', $locale)) ?></span>
        </button>
    </header>

    <aside class="drv-map-info-card is-collapsed" id="driverInfoCard" aria-label="<?= htmlspecialchars(driver_t('map_info_title', $locale)) ?>">
        <button type="button" class="drv-map-info-toggle" id="driverInfoToggle" aria-expanded="false" aria-controls="driverInfoCard">
            <i class="fa-solid fa-gauge-high" aria-hidden="true"></i>
            <span class="drv-map-state-badge is-<?= htmlspecialchars($driverState) ?>" id="driverStateBadge"><?= htmlspecialchars(driver_t('map_state_' . $driverState, $locale)) ?></span>
        </button>
        <div class="drv-map-info-body">
        <div class="drv-map-info-head">
            <span class="drv-map-info-kicker"><?= htmlspecialchars(driver_t('map_info_title', $locale)) ?></span>
            <strong id="infoDriverName"><?= htmlspecialchars($ctx['driverName'] ?? 'Driver') ?></strong>
        </div>
        <dl class="drv-map-info-grid">
            <div><dt><?= htmlspecialchars(driver_t('vehicle', $locale)) ?></dt><dd id="infoVehicle"><?= htmlspecialchars($ctx['mission']['vehicle_reg'] ?? '—') ?></dd></div>
            <div><dt><?= $locale === 'fr' ? 'Vitesse' : 'Speed' ?></dt><dd id="infoSpeed">—</dd></div>
            <div><dt><?= htmlspecialchars(driver_t('map_distance', $locale)) ?></dt><dd id="infoDistance">—</dd></div>
            <div><dt><?= htmlspecialchars(driver_t('map_last_ping', $locale)) ?></dt><dd id="infoLastPing">—</dd></div>
            <div><dt><?= htmlspecialchars(driver_t('deliveries_done', $locale)) ?></dt><dd id="infoDelivered">0</dd></div>
            <div><dt><?= htmlspecialchars(driver_t('deliveries_remaining', $locale)) ?></dt><dd id="infoRemaining">0</dd></div>
        </dl>
        <div class="drv-map-nav-actions">
            <a href="#" id="navGoogleBtn" class="drv-map-nav-btn is-google" target="_blank" rel="noopener noreferrer">
                <i class="fa-brands fa-google" aria-hidden="true"></i>
                <?= htmlspecialchars(driver_t('map_open_google', $locale)) ?>
            </a>
            <a href="#" id="navAppleBtn" class="drv-map-nav-btn is-apple" target="_blank" rel="noopener noreferrer">
                <i class="fa-brands fa-apple" aria-hidden="true"></i>
                <?= htmlspecialchars(driver_t('map_open_apple', $locale)) ?>
            </a>
        </div>
        </div>
    </aside>

    <section class="drv-live-map-stage" aria-label="<?= htmlspecialchars(driver_t('routes_map', $locale)) ?>">
        <div class="drv-live-map-deck">
            <div class="drv-live-map-deck-row drv-live-map-deck-row--primary">
                <button type="button" class="drv-live-map-deliveries-toggle" id="driverDeliveriesToggle" aria-expanded="false" aria-controls="driverDeliveriesPanel">
                    <i class="fa-solid fa-box" aria-hidden="true"></i>
                    <span class="drv-live-map-deliveries-label"><?= htmlspecialchars(driver_t('map_deliveries', $locale)) ?></span>
                    <span class="drv-live-map-deliveries-count" id="driverDeliveriesCount">0</span>
                </button>
                <div class="drv-live-map-style-switch" role="group" aria-label="<?= htmlspecialchars(driver_t('routes_map', $locale)) ?>">
                    <button type="button" class="is-active" data-map-style="streets" title="<?= htmlspecialchars(driver_t('map_streets', $locale)) ?>"><i class="fa-solid fa-map" aria-hidden="true"></i></button>
                    <button type="button" data-map-style="satellite" title="<?= htmlspecialchars(driver_t('map_satellite', $locale)) ?>"><i class="fa-solid fa-satellite" aria-hidden="true"></i></button>
                    <button type="button" data-map-style="hybrid" title="<?= htmlspecialchars(driver_t('map_hybrid', $locale)) ?>"><i class="fa-solid fa-layer-group" aria-hidden="true"></i></button>
                </div>
            </div>
            <div class="drv-live-map-deck-row drv-live-map-deck-row--tools">
                <label class="drv-live-map-chip" title="<?= htmlspecialchars(driver_t('map_agencies', $locale)) ?>">
                    <input type="checkbox" id="driverAgenciesToggle" checked>
                    <i class="fa-solid fa-building" aria-hidden="true"></i>
                    <span class="drv-live-map-chip-label"><?= htmlspecialchars(driver_t('map_agencies', $locale)) ?></span>
                </label>
                <label class="drv-live-map-chip" title="<?= htmlspecialchars(driver_t('map_route', $locale)) ?>">
                    <input type="checkbox" id="driverRouteToggle" checked>
                    <i class="fa-solid fa-diamond-turn-right" aria-hidden="true"></i>
                    <span class="drv-live-map-chip-label"><?= htmlspecialchars(driver_t('map_route', $locale)) ?></span>
                </label>
                <label class="drv-live-map-chip" title="<?= htmlspecialchars(driver_t('map_trails', $locale)) ?>">
                    <input type="checkbox" id="driverTrailsToggle" checked>
                    <i class="fa-solid fa-shoe-prints" aria-hidden="true"></i>
                    <span class="drv-live-map-chip-label"><?= htmlspecialchars(driver_t('map_trails', $locale)) ?></span>
                </label>
                <label class="drv-live-map-chip" title="<?= htmlspecialchars(driver_t('map_follow', $locale)) ?>">
                    <input type="checkbox" id="driverFollowToggle" checked>
                    <i class="fa-solid fa-crosshairs" aria-hidden="true"></i>
                    <span class="drv-live-map-chip-label"><?= htmlspecialchars(driver_t('map_follow', $locale)) ?></span>
                </label>
                <button type="button" class="drv-live-map-icon-btn" id="driverFitBtn" title="<?= htmlspecialchars(driver_t('map_fit', $locale)) ?>">
                    <i class="fa-solid fa-expand" aria-hidden="true"></i>
                </button>
                <button type="button" class="drv-live-map-icon-btn drv-live-map-sync-icon" id="driverMapSyncBtn" title="<?= htmlspecialchars(driver_t('map_sync', $locale)) ?>">
                    <i class="fa-solid fa-rotate" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <div class="drv-live-map-viewport">
            <div id="driverLiveMap" class="drv-live-map-canvas" role="application"></div>
            <div class="drv-live-map-loader" id="driverMapLoader"><div class="drv-live-map-loader-inner"><i class="fa-solid fa-earth-africa fa-spin"></i><span><?= htmlspecialchars(driver_t('map_loading', $locale)) ?></span></div></div>
            <div class="drv-live-map-empty" id="driverMapEmpty" hidden><div class="drv-live-map-empty-card"><i class="fa-solid fa-location-crosshairs"></i><strong><?= htmlspecialchars(driver_t('map_empty', $locale)) ?></strong><p><?= htmlspecialchars(driver_t('map_empty_hint', $locale)) ?></p></div></div>
            <div class="drv-live-map-status" id="driverMapStatus"><span id="driverMapStatusText"><?= htmlspecialchars(driver_t('map_loading', $locale)) ?></span></div>
        </div>
    </section>

    <aside class="drv-map-deliveries-panel" id="driverDeliveriesPanel" aria-label="<?= htmlspecialchars(driver_t('map_deliveries', $locale)) ?>">
        <header class="drv-map-deliveries-head">
            <div>
                <span class="drv-map-info-kicker"><?= htmlspecialchars(driver_t('map_stops', $locale)) ?></span>
                <h2><?= htmlspecialchars(driver_t('map_deliveries', $locale)) ?></h2>
            </div>
            <button type="button" class="drv-map-deliveries-close" id="driverDeliveriesClose" aria-label="<?= htmlspecialchars(driver_t('back', $locale)) ?>"><i class="fa-solid fa-chevron-down"></i></button>
        </header>
        <div class="drv-map-deliveries-list" id="driverDeliveriesList">
            <div class="drv-map-delivery-empty"><?= htmlspecialchars(driver_t('map_select_delivery', $locale)) ?></div>
        </div>
    </aside>

    <aside class="drv-map-mission-sheet is-collapsed" id="driverMissionSheet" <?= $ctx['mission'] ? '' : 'hidden' ?>>
        <button type="button" class="drv-map-mission-handle" id="driverMissionToggle" aria-expanded="false" aria-controls="driverMissionBody">
            <span class="drv-map-mission-handle-main">
                <i class="fa-solid fa-route" aria-hidden="true"></i>
                <strong id="driverMissionRefCompact"><?= htmlspecialchars($ctx['mission']['reference'] ?? '—') ?></strong>
            </span>
            <span class="drv-map-mission-handle-meta" id="driverMissionDestCompact"><?= htmlspecialchars($ctx['mission']['destination_name'] ?? '') ?></span>
            <i class="fa-solid fa-chevron-up drv-map-mission-chevron" aria-hidden="true"></i>
        </button>
        <div class="drv-map-mission-body" id="driverMissionBody">
        <div class="drv-map-mission-kicker"><?= htmlspecialchars(driver_t('active_mission', $locale)) ?></div>
        <div class="drv-map-mission-ref" id="driverMissionRef"><?= htmlspecialchars($ctx['mission']['reference'] ?? '—') ?></div>
        <div class="drv-map-mission-route">
            <div class="drv-map-mission-route-row"><i class="fa-solid fa-circle-play"></i><span id="driverMissionOrigin"><?= htmlspecialchars($ctx['mission']['origin_name'] ?? '—') ?></span></div>
            <div class="drv-map-mission-route-row is-dest"><i class="fa-solid fa-flag-checkered"></i><span id="driverMissionDest"><?= htmlspecialchars($ctx['mission']['destination_name'] ?? '—') ?></span></div>
        </div>
        <div class="drv-map-mission-actions">
            <a href="<?= htmlspecialchars(driver_url('routes/navigation.php')) ?>" class="is-primary"><i class="fa-solid fa-location-arrow"></i><?= htmlspecialchars(driver_t('start_navigation', $locale)) ?></a>
            <a href="<?= htmlspecialchars(driver_url('routes/today.php')) ?>" class="is-secondary"><i class="fa-solid fa-list"></i><?= htmlspecialchars(driver_t('routes_today', $locale)) ?></a>
        </div>
        </div>
    </aside>

    <nav class="drv-map-clean-dock" id="driverMapCleanDock" aria-label="<?= htmlspecialchars(driver_t('routes_map', $locale)) ?>" hidden>
        <button type="button" class="drv-map-clean-btn" id="driverMapUiShowBtn" title="<?= htmlspecialchars(driver_t('map_ui_show', $locale)) ?>">
            <i class="fa-solid fa-eye" aria-hidden="true"></i>
        </button>
        <button type="button" class="drv-map-clean-btn" id="driverCleanDeliveriesBtn" title="<?= htmlspecialchars(driver_t('map_deliveries', $locale)) ?>">
            <i class="fa-solid fa-box" aria-hidden="true"></i>
            <span class="drv-map-clean-count" id="driverCleanDeliveriesCount">0</span>
        </button>
        <button type="button" class="drv-map-clean-btn" id="driverCleanFitBtn" title="<?= htmlspecialchars(driver_t('map_fit', $locale)) ?>">
            <i class="fa-solid fa-expand" aria-hidden="true"></i>
        </button>
        <button type="button" class="drv-map-clean-btn" id="driverCleanFollowBtn" title="<?= htmlspecialchars(driver_t('map_follow', $locale)) ?>" aria-pressed="true">
            <i class="fa-solid fa-crosshairs" aria-hidden="true"></i>
        </button>
    </nav>

    <div class="drv-gps drv-map-gps-hidden" id="gpsIndicator" data-label-connecting="<?= htmlspecialchars(driver_t('gps_connecting', $locale)) ?>" data-label-live="<?= htmlspecialchars(driver_t('gps_live', $locale)) ?>" data-label-denied="<?= htmlspecialchars(driver_t('gps_denied', $locale)) ?>" data-label-offline="<?= htmlspecialchars(driver_t('gps_offline', $locale)) ?>" hidden>
        <span id="gpsText"></span>
    </div>
</div>

<?php driver_render_bottom_nav('route'); ?>

<script>
    window.__COLISTRAK_DRIVERMAP__ = {
        apiUrl: <?= json_encode(Auth::url('api/driver_route_map.php')) ?>,
        locationApi: <?= json_encode(Auth::url('api/driver_portal.php?action=location_update')) ?>,
        locale: <?= json_encode($locale) ?>,
        center: <?= json_encode($mapCenter) ?>,
        labels: <?= json_encode($labels, JSON_UNESCAPED_UNICODE) ?>,
        maptilerKey: <?= json_encode($maptilerKey) ?>,
        maptilerConfigured: <?= json_encode($maptilerConfigured) ?>,
        directionsApi: <?= json_encode(Auth::url('api/map_directions.php')) ?>,
        driverName: <?= json_encode($ctx['driverName'] ?? 'Driver') ?>,
        gpsSyncInterval: 8000,
        mapSyncInterval: 15000,
    };
</script>
<script src="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js" crossorigin=""></script>
<?php
driver_render_scripts($ctx, ['scripts' => ['driver-live-map.js']]);
