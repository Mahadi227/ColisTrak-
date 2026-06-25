<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/Core/Auth.php';
require_once __DIR__ . '/../includes/admin_layout.php';
require_once __DIR__ . '/../../app/Services/MapTilerService.php';

use App\Services\MapTilerService;

$auth = new Auth();
$auth->requireLogin();

$locale = admin_locale();
$scope = admin_agency_scope();

$userName = $_SESSION['name'] ?? 'User';
$agencyName = null;

if ($scope['agency_id']) {
    $db = Database::connect();
    $stmtAg = $db->prepare('SELECT name FROM agencies WHERE id = ? LIMIT 1');
    $stmtAg->execute([$scope['agency_id']]);
    $agencyName = $stmtAg->fetchColumn() ?: null;
}

$db = Database::connect();
$mapAgencies = admin_agencies_for_map($db, $locale);

$labelKeys = [
    'livemap_loading', 'livemap_empty', 'livemap_sync', 'livemap_auto',
    'livemap_stopped', 'livemap_speed', 'livemap_no_mission', 'livemap_last_ping',
    'livemap_driver', 'livemap_mission', 'livemap_speed_label', 'livemap_vehicles',
    'livemap_fit_all', 'livemap_fullscreen', 'livemap_exit_fullscreen', 'livemap_error', 'livemap_style_streets', 'livemap_style_satellite',
    'livemap_style_hybrid', 'livemap_style_3d', 'livemap_terrain', 'livemap_follow',
    'livemap_trails', 'livemap_replay', 'livemap_map_loading', 'livemap_map_ready',
    'livemap_empty_map', 'livemap_empty_map_hint', 'livemap_layer_view', 'livemap_actions',
    'livemap_fleet_open', 'livemap_fleet_close', 'livemap_vehicles_layer',
    'livemap_gps_live', 'livemap_parked', 'livemap_at_agency', 'livemap_fleet_total',
    'livemap_vehicle_info', 'livemap_vehicle_type', 'livemap_vehicle_status', 'livemap_vehicle_capacity', 'livemap_vehicle_brand',
    'livemap_agencies', 'livemap_agency_hub', 'livemap_agency_branch', 'livemap_agency_partner',
    'livemap_agency_city', 'livemap_agency_phone',
];
$labels = [];
foreach ($labelKeys as $key) {
    $labels[$key] = admin_t($key, $locale);
}

$vehicleTypeLabels = [];
foreach (['truck', 'van', 'motorcycle'] as $type) {
    $vehicleTypeLabels[$type] = admin_vehicle_type_label($type, $locale);
}

$vehicleStatusLabels = [];
foreach (['available', 'in_transit', 'maintenance', 'out_of_service'] as $status) {
    $vehicleStatusLabels[$status] = admin_vehicle_status_label($status, $locale);
}

$maptilerKey = MapTilerService::apiKey();

$mapCenter = ['lat' => 7.539989, 'lng' => -5.547080, 'zoom' => 6, 'pitch' => 0, 'bearing' => 0];
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale) ?>">
<head>
    <?php admin_render_head(admin_t('livemap_title', $locale), $locale); ?>
    <link rel="stylesheet" href="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css" crossorigin="">
</head>
<body class="admin-live-map-body">
<div class="admin-shell admin-live-map-shell">
    <?php admin_render_sidebar('live_map', $locale); ?>

    <div class="admin-main admin-live-map-main">
        <?php admin_render_command_bar($userName, $locale, $agencyName); ?>

        <header class="admin-page-header admin-live-map-header">
            <div>
                <h1><?= htmlspecialchars(admin_t('livemap_title', $locale)) ?></h1>
                <p><?= htmlspecialchars(admin_t('livemap_subtitle', $locale)) ?></p>
            </div>
            <div class="admin-parcels-header-actions">
                <span class="admin-scope-tag">
                    <i class="fa-solid fa-building"></i>
                    <?= htmlspecialchars($agencyName ?: admin_t('global_scope', $locale)) ?>
                </span>
                <span class="admin-live-map-count" id="vehicleCount">—</span>
                <span class="admin-live-map-auto-tag" id="syncPulse">
                    <span class="admin-live-map-pulse-dot" aria-hidden="true"></span>
                    <?= htmlspecialchars(admin_t('livemap_auto', $locale)) ?>
                </span>
            </div>
        </header>

        <div class="admin-live-map-workspace">
            <section class="admin-live-map-stage" aria-label="<?= htmlspecialchars(admin_t('livemap_title', $locale)) ?>">
                <header class="admin-live-map-deck">
                    <button type="button" class="admin-live-map-fleet-toggle" id="fleetPanelToggle" aria-expanded="true" aria-controls="fleetPanel" title="<?= htmlspecialchars(admin_t('livemap_fleet_open', $locale)) ?>">
                        <i class="fa-solid fa-truck-fast" aria-hidden="true"></i>
                        <span><?= htmlspecialchars(admin_t('livemap_rail_title', $locale)) ?></span>
                        <span class="admin-live-map-fleet-toggle-count" id="fleetToggleCount">0</span>
                    </button>

                    <div class="admin-live-map-deck-sep" aria-hidden="true"></div>

                    <div class="admin-live-map-deck-block">
                        <span class="admin-live-map-deck-label"><?= htmlspecialchars(admin_t('livemap_layer_view', $locale)) ?></span>
                        <div class="admin-live-map-style-switch" role="group" aria-label="<?= htmlspecialchars(admin_t('livemap_layer_view', $locale)) ?>">
                            <button type="button" class="is-active" data-map-style="streets" title="<?= htmlspecialchars(admin_t('livemap_style_streets', $locale)) ?>">
                                <i class="fa-solid fa-map" aria-hidden="true"></i>
                                <span><?= htmlspecialchars(admin_t('livemap_style_streets', $locale)) ?></span>
                            </button>
                            <button type="button" data-map-style="satellite" title="<?= htmlspecialchars(admin_t('livemap_style_satellite', $locale)) ?>">
                                <i class="fa-solid fa-satellite" aria-hidden="true"></i>
                                <span><?= htmlspecialchars(admin_t('livemap_style_satellite', $locale)) ?></span>
                            </button>
                            <button type="button" data-map-style="hybrid" title="<?= htmlspecialchars(admin_t('livemap_style_hybrid', $locale)) ?>">
                                <i class="fa-solid fa-layer-group" aria-hidden="true"></i>
                                <span><?= htmlspecialchars(admin_t('livemap_style_hybrid', $locale)) ?></span>
                            </button>
                            <button type="button" data-map-style="terrain3d" title="<?= htmlspecialchars(admin_t('livemap_style_3d', $locale)) ?>">
                                <i class="fa-solid fa-mountain" aria-hidden="true"></i>
                                <span><?= htmlspecialchars(admin_t('livemap_style_3d', $locale)) ?></span>
                            </button>
                        </div>
                    </div>

                    <div class="admin-live-map-deck-sep" aria-hidden="true"></div>

                    <div class="admin-live-map-deck-block admin-live-map-deck-toggles">
                        <label class="admin-live-map-chip">
                            <input type="checkbox" id="trailsToggle" checked>
                            <i class="fa-solid fa-route" aria-hidden="true"></i>
                            <span><?= htmlspecialchars(admin_t('livemap_trails', $locale)) ?></span>
                        </label>
                        <label class="admin-live-map-chip">
                            <input type="checkbox" id="vehiclesToggle" checked>
                            <i class="fa-solid fa-truck-fast" aria-hidden="true"></i>
                            <span><?= htmlspecialchars(admin_t('livemap_vehicles_layer', $locale)) ?></span>
                        </label>
                        <label class="admin-live-map-chip">
                            <input type="checkbox" id="agenciesToggle" checked>
                            <i class="fa-solid fa-building" aria-hidden="true"></i>
                            <span><?= htmlspecialchars(admin_t('livemap_agencies', $locale)) ?></span>
                        </label>
                        <label class="admin-live-map-chip">
                            <input type="checkbox" id="followToggle">
                            <i class="fa-solid fa-crosshairs" aria-hidden="true"></i>
                            <span><?= htmlspecialchars(admin_t('livemap_follow', $locale)) ?></span>
                        </label>
                    </div>

                    <div class="admin-live-map-deck-spacer"></div>

                    <div class="admin-live-map-deck-block admin-live-map-deck-actions">
                        <span class="admin-live-map-deck-label admin-live-map-deck-label--actions"><?= htmlspecialchars(admin_t('livemap_actions', $locale)) ?></span>
                        <div class="admin-live-map-action-group">
                            <button type="button" class="admin-live-map-icon-btn" id="replayBtn" title="<?= htmlspecialchars(admin_t('livemap_replay', $locale)) ?>">
                                <i class="fa-solid fa-play" aria-hidden="true"></i>
                            </button>
                            <button type="button" class="admin-live-map-icon-btn" id="fitAllBtn" title="<?= htmlspecialchars(admin_t('livemap_fit_all', $locale)) ?>">
                                <i class="fa-solid fa-expand" aria-hidden="true"></i>
                            </button>
                            <button type="button" class="admin-live-map-icon-btn" id="fullscreenBtn" title="<?= htmlspecialchars(admin_t('livemap_fullscreen', $locale)) ?>" aria-pressed="false" aria-label="<?= htmlspecialchars(admin_t('livemap_fullscreen', $locale)) ?>">
                                <i class="fa-solid fa-maximize" aria-hidden="true"></i>
                            </button>
                            <button type="button" class="admin-live-map-sync-btn" id="manualSyncBtn">
                                <i class="fa-solid fa-rotate" aria-hidden="true"></i>
                                <span><?= htmlspecialchars(admin_t('livemap_sync', $locale)) ?></span>
                            </button>
                        </div>
                    </div>
                </header>

                <div class="admin-live-map-viewport">
                    <aside class="admin-live-map-fleet-panel is-open" id="fleetPanel" aria-label="<?= htmlspecialchars(admin_t('livemap_rail_title', $locale)) ?>">
                        <header class="admin-live-map-fleet-panel-head">
                            <div class="admin-live-map-fleet-panel-title">
                                <i class="fa-solid fa-truck-fast" aria-hidden="true"></i>
                                <h2><?= htmlspecialchars(admin_t('livemap_rail_title', $locale)) ?></h2>
                                <span class="admin-live-map-rail-count" id="railVehicleCount">0</span>
                            </div>
                            <button type="button" class="admin-live-map-fleet-panel-close" id="fleetPanelClose" title="<?= htmlspecialchars(admin_t('livemap_fleet_close', $locale)) ?>" aria-label="<?= htmlspecialchars(admin_t('livemap_fleet_close', $locale)) ?>">
                                <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
                            </button>
                        </header>
                        <div class="admin-live-map-rail-list" id="vehicleList">
                            <div class="admin-live-map-rail-loading">
                                <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                <span><?= htmlspecialchars(admin_t('livemap_loading', $locale)) ?></span>
                            </div>
                        </div>
                    </aside>

                    <div class="admin-live-map-fleet-backdrop" id="fleetBackdrop" hidden aria-hidden="true"></div>

                    <div id="liveMap" class="admin-live-map-canvas" role="application" aria-label="Fleet map"></div>

                    <div class="admin-live-map-loader" id="mapLoader" aria-live="polite">
                        <div class="admin-live-map-loader-inner">
                            <i class="fa-solid fa-earth-africa fa-spin" aria-hidden="true"></i>
                            <span><?= htmlspecialchars(admin_t('livemap_map_loading', $locale)) ?></span>
                        </div>
                    </div>

                    <div class="admin-live-map-empty" id="mapEmpty" hidden>
                        <div class="admin-live-map-empty-card">
                            <i class="fa-solid fa-location-crosshairs" aria-hidden="true"></i>
                            <strong><?= htmlspecialchars(admin_t('livemap_empty_map', $locale)) ?></strong>
                            <p><?= htmlspecialchars(admin_t('livemap_empty_map_hint', $locale)) ?></p>
                        </div>
                    </div>

                    <aside class="admin-live-map-vehicle-detail" id="vehicleDetailPanel" hidden aria-live="polite">
                        <header class="admin-live-map-vehicle-detail-head">
                            <div>
                                <span class="admin-live-map-vehicle-detail-kicker"><?= htmlspecialchars(admin_t('livemap_vehicle_info', $locale)) ?></span>
                                <h3 class="admin-tracking-code" id="vehicleDetailRegistration">—</h3>
                            </div>
                            <button type="button" class="admin-live-map-vehicle-detail-close" id="vehicleDetailClose" aria-label="Close">&times;</button>
                        </header>
                        <div class="admin-live-map-vehicle-detail-body" id="vehicleDetailBody"></div>
                    </aside>

                    <div class="admin-live-map-hud" id="mapHud" hidden>
                        <span class="admin-live-map-hud-label"><?= htmlspecialchars(admin_t('livemap_driver', $locale)) ?></span>
                        <span class="admin-tracking-code" id="hudRegistration">—</span>
                        <span class="admin-live-map-hud-sep" aria-hidden="true"></span>
                        <span class="admin-live-map-hud-speed" id="hudSpeed">—</span>
                    </div>

                    <div class="admin-live-map-status" id="mapStatus" aria-live="polite">
                        <span id="mapStatusText"><?= htmlspecialchars(admin_t('livemap_map_loading', $locale)) ?></span>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>

<script>
    window.__COLISTRAK_LIVEMAP__ = {
        apiUrl: <?= json_encode(Auth::url('api/fleet_locations.php')) ?>,
        locale: <?= json_encode($locale) ?>,
        center: <?= json_encode($mapCenter) ?>,
        labels: <?= json_encode($labels, JSON_UNESCAPED_UNICODE) ?>,
        maptilerKey: <?= json_encode($maptilerKey) ?>,
        agencies: <?= json_encode($mapAgencies, JSON_UNESCAPED_UNICODE) ?>,
        vehicleTypeLabels: <?= json_encode($vehicleTypeLabels, JSON_UNESCAPED_UNICODE) ?>,
        vehicleStatusLabels: <?= json_encode($vehicleStatusLabels, JSON_UNESCAPED_UNICODE) ?>,
    };
</script>
<script src="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js" crossorigin=""></script>
<script src="../assets/js/theme.js"></script>
<script src="../assets/js/admin.js"></script>
<script src="../assets/js/admin-live-map.js"></script>
</body>
</html>
