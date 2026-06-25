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
$db = Database::connect();

$userName = $_SESSION['name'] ?? 'User';
$agencyName = null;

if ($scope['agency_id']) {
    $stmtAg = $db->prepare('SELECT name FROM agencies WHERE id = ? LIMIT 1');
    $stmtAg->execute([$scope['agency_id']]);
    $agencyName = $stmtAg->fetchColumn() ?: null;
}

$vehicleSql = 'SELECT id, registration_number, type FROM vehicles';
$vehicleParams = [];
if ($scope['agency_id']) {
    $vehicleSql .= ' WHERE agency_id = ?';
    $vehicleParams[] = $scope['agency_id'];
}
$vehicleSql .= ' ORDER BY registration_number ASC';
$stmtVehicles = $db->prepare($vehicleSql);
$stmtVehicles->execute($vehicleParams);
$vehicles = $stmtVehicles->fetchAll() ?: [];
$mapAgencies = admin_agencies_for_map($db, $locale);

$initialVehicleId = isset($_GET['vehicle_id']) ? (int) $_GET['vehicle_id'] : 0;
$initialDate = trim((string) ($_GET['date'] ?? date('Y-m-d')));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $initialDate)) {
    $initialDate = date('Y-m-d');
}

$labelKeys = [
    'routes_title', 'routes_subtitle', 'routes_query', 'routes_vehicle', 'routes_date',
    'routes_load', 'routes_loading', 'routes_stats', 'routes_points', 'routes_start',
    'routes_end', 'routes_max_speed', 'routes_avg_speed', 'routes_duration', 'routes_distance',
    'routes_empty', 'routes_empty_hint', 'routes_no_data', 'routes_error', 'routes_replay', 'routes_fit',
    'routes_select_vehicle', 'routes_panel_open', 'routes_panel_close',
    'routes_map_loading', 'routes_map_ready', 'routes_km', 'routes_speed',
    'routes_today', 'routes_yesterday', 'routes_quick_dates',
    'livemap_style_streets', 'livemap_style_satellite', 'livemap_style_hybrid', 'livemap_layer_view',
    'livemap_agencies', 'livemap_agency_hub', 'livemap_agency_branch', 'livemap_agency_partner',
    'livemap_vehicles_layer', 'livemap_parked', 'livemap_vehicle_info', 'livemap_driver',
    'livemap_no_mission', 'livemap_speed_label', 'livemap_speed',
    'livemap_fullscreen', 'livemap_exit_fullscreen', 'livemap_actions',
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

$mapCenter = ['lat' => 7.539989, 'lng' => -5.547080, 'zoom' => 6];
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale) ?>">
<head>
    <?php admin_render_head(admin_t('routes_title', $locale), $locale); ?>
    <link rel="stylesheet" href="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css" crossorigin="">
</head>
<body class="admin-route-body">
<div class="admin-shell admin-route-shell">
    <?php admin_render_sidebar('routes', $locale); ?>

    <div class="admin-main admin-route-main">
        <?php admin_render_command_bar($userName, $locale, $agencyName); ?>

        <header class="admin-page-header admin-route-header">
            <div>
                <h1><?= htmlspecialchars(admin_t('routes_title', $locale)) ?></h1>
                <p><?= htmlspecialchars(admin_t('routes_subtitle', $locale)) ?></p>
            </div>
            <div class="admin-parcels-header-actions">
                <span class="admin-scope-tag">
                    <i class="fa-solid fa-building"></i>
                    <?= htmlspecialchars($agencyName ?: admin_t('global_scope', $locale)) ?>
                </span>
            </div>
        </header>

        <div class="admin-route-workspace">
            <section class="admin-route-stage" aria-label="<?= htmlspecialchars(admin_t('routes_title', $locale)) ?>">
                <header class="admin-live-map-deck admin-route-deck">
                    <button type="button" class="admin-live-map-fleet-toggle" id="routePanelToggle" aria-expanded="true" aria-controls="routePanel" title="<?= htmlspecialchars(admin_t('routes_panel_open', $locale)) ?>">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        <span><?= htmlspecialchars(admin_t('routes_query', $locale)) ?></span>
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
                        </div>
                    </div>

                    <div class="admin-live-map-deck-sep" aria-hidden="true"></div>

                    <div class="admin-live-map-deck-block admin-live-map-deck-toggles">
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
                    </div>

                    <div class="admin-live-map-deck-spacer"></div>

                    <div class="admin-live-map-deck-block admin-live-map-deck-actions">
                        <span class="admin-live-map-deck-label admin-live-map-deck-label--actions"><?= htmlspecialchars(admin_t('livemap_actions', $locale)) ?></span>
                        <div class="admin-live-map-action-group">
                            <button type="button" class="admin-live-map-icon-btn" id="routeReplayBtn" title="<?= htmlspecialchars(admin_t('routes_replay', $locale)) ?>" disabled>
                                <i class="fa-solid fa-play" aria-hidden="true"></i>
                            </button>
                            <button type="button" class="admin-live-map-icon-btn" id="routeFitBtn" title="<?= htmlspecialchars(admin_t('routes_fit', $locale)) ?>" disabled>
                                <i class="fa-solid fa-expand" aria-hidden="true"></i>
                            </button>
                            <button type="button" class="admin-live-map-icon-btn" id="fullscreenBtn" title="<?= htmlspecialchars(admin_t('livemap_fullscreen', $locale)) ?>" aria-pressed="false" aria-label="<?= htmlspecialchars(admin_t('livemap_fullscreen', $locale)) ?>">
                                <i class="fa-solid fa-maximize" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                </header>

                <div class="admin-route-metric-wrap" id="routeMetrics" hidden>
                    <header class="admin-route-metric-head">
                        <span class="admin-route-metric-title">
                            <i class="fa-solid fa-chart-line" aria-hidden="true"></i>
                            <?= htmlspecialchars(admin_t('routes_stats', $locale)) ?>
                        </span>
                        <span class="admin-route-metric-vehicle admin-tracking-code" id="routeStatsVehicle">—</span>
                    </header>
                    <div class="admin-route-metric-strip">
                        <div class="admin-metric-cell">
                            <label><?= htmlspecialchars(admin_t('routes_points', $locale)) ?></label>
                            <strong id="metricPoints">—</strong>
                        </div>
                        <div class="admin-metric-cell">
                            <label><?= htmlspecialchars(admin_t('routes_distance', $locale)) ?></label>
                            <strong id="metricDistance">—</strong>
                        </div>
                        <div class="admin-metric-cell">
                            <label><?= htmlspecialchars(admin_t('routes_duration', $locale)) ?></label>
                            <strong id="metricDuration">—</strong>
                        </div>
                        <div class="admin-metric-cell">
                            <label><?= htmlspecialchars(admin_t('routes_max_speed', $locale)) ?></label>
                            <strong class="is-ok" id="metricMaxSpeed">—</strong>
                        </div>
                        <div class="admin-metric-cell">
                            <label><?= htmlspecialchars(admin_t('routes_avg_speed', $locale)) ?></label>
                            <strong id="metricAvgSpeed">—</strong>
                        </div>
                        <div class="admin-metric-cell">
                            <label><?= htmlspecialchars(admin_t('routes_start', $locale)) ?></label>
                            <strong id="metricStart">—</strong>
                        </div>
                        <div class="admin-metric-cell">
                            <label><?= htmlspecialchars(admin_t('routes_end', $locale)) ?></label>
                            <strong id="metricEnd">—</strong>
                        </div>
                    </div>
                </div>

                <div class="admin-route-viewport admin-live-map-viewport">
                    <aside class="admin-route-panel is-open" id="routePanel" aria-label="<?= htmlspecialchars(admin_t('routes_query', $locale)) ?>">
                        <header class="admin-live-map-fleet-panel-head">
                            <div class="admin-live-map-fleet-panel-title">
                                <i class="fa-solid fa-route" aria-hidden="true"></i>
                                <h2><?= htmlspecialchars(admin_t('routes_query', $locale)) ?></h2>
                            </div>
                            <button type="button" class="admin-live-map-fleet-panel-close" id="routePanelClose" title="<?= htmlspecialchars(admin_t('routes_panel_close', $locale)) ?>" aria-label="<?= htmlspecialchars(admin_t('routes_panel_close', $locale)) ?>">
                                <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
                            </button>
                        </header>

                        <form class="admin-route-form" id="routeQueryForm">
                            <div class="admin-route-field">
                                <label for="vehicleSelect"><?= htmlspecialchars(admin_t('routes_vehicle', $locale)) ?></label>
                                <select id="vehicleSelect" class="admin-parcels-select" required>
                                    <option value=""><?= htmlspecialchars(admin_t('routes_select_vehicle', $locale)) ?></option>
                                    <?php foreach ($vehicles as $v): ?>
                                        <?php $typeLabel = admin_vehicle_type_label((string) $v['type'], $locale); ?>
                                        <option value="<?= (int) $v['id'] ?>" <?= $initialVehicleId === (int) $v['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($v['registration_number']) ?> · <?= htmlspecialchars($typeLabel) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="admin-route-field">
                                <label for="dateSelect"><?= htmlspecialchars(admin_t('routes_date', $locale)) ?></label>
                                <input type="date" id="dateSelect" class="admin-parcels-select" value="<?= htmlspecialchars($initialDate) ?>" required>
                                <div class="admin-route-quick-dates" role="group" aria-label="<?= htmlspecialchars(admin_t('routes_quick_dates', $locale)) ?>">
                                    <button type="button" class="admin-route-quick-date" data-date-offset="0"><?= htmlspecialchars(admin_t('routes_today', $locale)) ?></button>
                                    <button type="button" class="admin-route-quick-date" data-date-offset="-1"><?= htmlspecialchars(admin_t('routes_yesterday', $locale)) ?></button>
                                </div>
                            </div>
                            <button type="submit" class="admin-parcels-primary admin-route-submit" id="loadRouteBtn">
                                <i class="fa-solid fa-map-location-dot" aria-hidden="true"></i>
                                <?= htmlspecialchars(admin_t('routes_load', $locale)) ?>
                            </button>
                        </form>

                        <div class="admin-route-banner" id="routeBanner" hidden role="status"></div>
                    </aside>

                    <div class="admin-live-map-fleet-backdrop" id="routeBackdrop" hidden aria-hidden="true"></div>

                    <div id="routeMap" class="admin-live-map-canvas" role="application" aria-label="<?= htmlspecialchars(admin_t('routes_title', $locale)) ?>"></div>

                    <div class="admin-live-map-loader" id="mapLoader" aria-live="polite">
                        <div class="admin-live-map-loader-inner">
                            <i class="fa-solid fa-earth-africa fa-spin" aria-hidden="true"></i>
                            <span><?= htmlspecialchars(admin_t('routes_map_loading', $locale)) ?></span>
                        </div>
                    </div>

                    <div class="admin-route-empty" id="routeEmpty">
                        <div class="admin-live-map-empty-card">
                            <i class="fa-solid fa-route" aria-hidden="true"></i>
                            <strong><?= htmlspecialchars(admin_t('routes_empty', $locale)) ?></strong>
                            <p><?= htmlspecialchars(admin_t('routes_empty_hint', $locale)) ?></p>
                        </div>
                    </div>

                    <div class="admin-live-map-status" id="mapStatus" aria-live="polite">
                        <span id="mapStatusText"><?= htmlspecialchars(admin_t('routes_map_loading', $locale)) ?></span>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>

<script>
    window.__COLISTRAK_ROUTE__ = {
        apiUrl: <?= json_encode(Auth::url('api/vehicle_route.php')) ?>,
        fleetApiUrl: <?= json_encode(Auth::url('api/fleet_locations.php')) ?>,
        locale: <?= json_encode($locale) ?>,
        center: <?= json_encode($mapCenter) ?>,
        labels: <?= json_encode($labels, JSON_UNESCAPED_UNICODE) ?>,
        maptilerKey: <?= json_encode($maptilerKey) ?>,
        autoLoad: <?= json_encode($initialVehicleId > 0) ?>,
        agencies: <?= json_encode($mapAgencies, JSON_UNESCAPED_UNICODE) ?>,
        vehicleTypeLabels: <?= json_encode($vehicleTypeLabels, JSON_UNESCAPED_UNICODE) ?>,
        vehicleStatusLabels: <?= json_encode($vehicleStatusLabels, JSON_UNESCAPED_UNICODE) ?>,
    };
</script>
<script src="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js" crossorigin=""></script>
<script src="../assets/js/theme.js"></script>
<script src="../assets/js/admin.js"></script>
<script src="../assets/js/admin-route-history.js"></script>
</body>
</html>
