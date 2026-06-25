<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/Core/Auth.php';
require_once __DIR__ . '/../includes/admin_layout.php';

$auth = new Auth();
$auth->requireLogin();

$locale = admin_locale();
$db = Database::connect();
$scope = admin_agency_scope();

$userName = $_SESSION['name'] ?? 'User';
$agencyName = null;

if ($scope['agency_id']) {
    $stmtAg = $db->prepare('SELECT name FROM agencies WHERE id = ? LIMIT 1');
    $stmtAg->execute([$scope['agency_id']]);
    $agencyName = $stmtAg->fetchColumn() ?: null;
}

$defaultAgencyId = $scope['agency_id'] ?? null;
$initialStatus = trim((string) ($_GET['status'] ?? ''));

$missionStatusLabels = [];
foreach (admin_mission_statuses() as $status) {
    $missionStatusLabels[$status] = admin_mission_status_label($status, $locale);
}

$vehicleStatusLabels = [
    'available'      => admin_vehicle_status_label('available', $locale),
    'in_transit'     => admin_vehicle_status_label('in_transit', $locale),
    'maintenance'    => admin_vehicle_status_label('maintenance', $locale),
    'out_of_service' => admin_vehicle_status_label('out_of_service', $locale),
];

$labels = [];
foreach ([
    'transport_loading', 'transport_empty', 'transport_fleet_empty', 'transport_refresh',
    'transport_create_submit', 'transport_processing', 'transport_error',
    'transport_pending', 'transport_loaded', 'transport_add', 'transport_remove',
    'transport_start', 'transport_complete', 'transport_parcels_count',
    'transport_open_manifest', 'transport_kpi_scheduled', 'transport_kpi_progress',
    'transport_kpi_completed', 'transport_kpi_fleet', 'parcels_filter_all',
] as $key) {
    $labels[$key] = admin_t($key, $locale);
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale) ?>">
<head>
    <?php admin_render_head(admin_t('transport_title', $locale), $locale); ?>
</head>
<body>
<div class="admin-shell">
    <?php admin_render_sidebar('transport', $locale); ?>

    <div class="admin-main">
        <?php admin_render_command_bar($userName, $locale, $agencyName); ?>

        <header class="admin-page-header">
            <div>
                <h1><?= htmlspecialchars(admin_t('transport_title', $locale)) ?></h1>
                <p><?= htmlspecialchars(admin_t('transport_subtitle', $locale)) ?></p>
            </div>
            <div class="admin-parcels-header-actions">
                <span class="admin-scope-tag">
                    <i class="fa-solid fa-building"></i>
                    <?= htmlspecialchars($agencyName ?: admin_t('global_scope', $locale)) ?>
                </span>
                <button type="button" class="admin-parcels-primary" data-modal-open="missionModal">
                    <i class="fa-solid fa-plus"></i>
                    <?= htmlspecialchars(admin_t('transport_new_mission', $locale)) ?>
                </button>
            </div>
        </header>

        <div class="admin-content admin-transport-content">
            <section class="admin-metric-strip admin-transport-kpis">
                <div class="admin-metric-cell">
                    <label><?= htmlspecialchars(admin_t('transport_kpi_scheduled', $locale)) ?></label>
                    <strong id="kpiScheduled">—</strong>
                </div>
                <div class="admin-metric-cell">
                    <label><?= htmlspecialchars(admin_t('transport_kpi_progress', $locale)) ?></label>
                    <strong class="is-ok" id="kpiProgress">—</strong>
                </div>
                <div class="admin-metric-cell">
                    <label><?= htmlspecialchars(admin_t('transport_kpi_completed', $locale)) ?></label>
                    <strong id="kpiCompleted">—</strong>
                </div>
                <div class="admin-metric-cell">
                    <label><?= htmlspecialchars(admin_t('transport_kpi_fleet', $locale)) ?></label>
                    <strong id="kpiFleet">—</strong>
                </div>
            </section>

            <section class="admin-parcels-toolbar">
                <div class="admin-parcels-toolbar-left">
                    <select id="missionStatusFilter" class="admin-parcels-select" aria-label="<?= htmlspecialchars(admin_t('transport_filter_status', $locale)) ?>">
                        <option value=""><?= htmlspecialchars(admin_t('parcels_filter_all', $locale)) ?></option>
                        <?php foreach (admin_mission_statuses() as $status): ?>
                            <option value="<?= htmlspecialchars($status) ?>" <?= $initialStatus === $status ? 'selected' : '' ?>>
                                <?= htmlspecialchars(admin_mission_status_label($status, $locale)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="button" class="admin-parcels-secondary" id="transportRefreshBtn">
                        <i class="fa-solid fa-rotate"></i>
                        <?= htmlspecialchars(admin_t('transport_refresh', $locale)) ?>
                    </button>
                </div>
            </section>

            <section class="admin-transport-grid">
                <article class="admin-panel admin-transport-missions">
                    <div class="admin-panel-head">
                        <h2><?= htmlspecialchars(admin_t('transport_missions', $locale)) ?></h2>
                    </div>
                    <div class="admin-transport-mission-list" id="missionList">
                        <div class="admin-parcels-loading">
                            <i class="fa-solid fa-spinner fa-spin"></i>
                            <?= htmlspecialchars(admin_t('transport_loading', $locale)) ?>
                        </div>
                    </div>
                </article>

                <article class="admin-panel admin-transport-fleet">
                    <div class="admin-panel-head">
                        <h2><?= htmlspecialchars(admin_t('transport_fleet', $locale)) ?></h2>
                    </div>
                    <div class="admin-transport-fleet-list" id="fleetList">
                        <div class="admin-parcels-loading">
                            <i class="fa-solid fa-spinner fa-spin"></i>
                            <?= htmlspecialchars(admin_t('transport_loading', $locale)) ?>
                        </div>
                    </div>
                </article>
            </section>
        </div>
    </div>
</div>

<!-- Create mission modal -->
<div class="admin-modal" id="missionModal" role="dialog" aria-labelledby="missionModalTitle">
    <div class="admin-modal-panel">
        <header class="admin-modal-head">
            <h2 id="missionModalTitle"><?= htmlspecialchars(admin_t('transport_create_mission', $locale)) ?></h2>
            <button type="button" class="admin-modal-close" data-modal-close="missionModal" aria-label="Close">&times;</button>
        </header>
        <form id="createMissionForm" class="admin-modal-body">
            <div class="admin-form-grid admin-form-grid-single">
                <div class="admin-form-group">
                    <label for="selVehicle"><?= htmlspecialchars(admin_t('transport_vehicle', $locale)) ?></label>
                    <select name="vehicle_id" id="selVehicle" required></select>
                </div>
                <div class="admin-form-group">
                    <label for="selDriver"><?= htmlspecialchars(admin_t('transport_driver', $locale)) ?></label>
                    <select name="driver_id" id="selDriver" required></select>
                </div>
                <div class="admin-form-group">
                    <label for="selOrigin"><?= htmlspecialchars(admin_t('transport_origin', $locale)) ?></label>
                    <select name="origin_agency_id" id="selOrigin" required></select>
                </div>
                <div class="admin-form-group">
                    <label for="selDest"><?= htmlspecialchars(admin_t('transport_destination', $locale)) ?></label>
                    <select name="destination_agency_id" id="selDest" required></select>
                </div>
            </div>
            <footer class="admin-modal-foot">
                <button type="button" class="admin-parcels-secondary" data-modal-close="missionModal"><?= htmlspecialchars(admin_t('cancel', $locale)) ?></button>
                <button type="submit" class="admin-parcels-primary" id="createMissionBtn">
                    <?= htmlspecialchars(admin_t('transport_create_submit', $locale)) ?>
                </button>
            </footer>
        </form>
    </div>
</div>

<!-- Manifest modal -->
<div class="admin-modal" id="manifestModal" role="dialog" aria-labelledby="manifestModalTitle">
    <div class="admin-modal-panel admin-modal-panel-wide">
        <header class="admin-modal-head">
            <div>
                <h2 id="manifestModalTitle"><?= htmlspecialchars(admin_t('transport_manifest', $locale)) ?></h2>
                <p class="admin-parcels-hint"><span class="admin-tracking-code" id="manifestRef">—</span></p>
            </div>
            <button type="button" class="admin-modal-close" data-modal-close="manifestModal" aria-label="Close">&times;</button>
        </header>
        <div class="admin-modal-body admin-transport-manifest-grid">
            <section>
                <h3 class="admin-transport-manifest-title is-pending"><?= htmlspecialchars(admin_t('transport_pending', $locale)) ?></h3>
                <div class="admin-transport-manifest-list" id="pendingList"></div>
            </section>
            <section>
                <h3 class="admin-transport-manifest-title is-loaded">
                    <?= htmlspecialchars(admin_t('transport_loaded', $locale)) ?>
                    <span id="manifestStats">0</span>
                </h3>
                <div class="admin-transport-manifest-list" id="loadedList"></div>
                <div class="admin-transport-manifest-actions" id="manifestActions">
                    <button type="button" class="admin-parcels-secondary" id="startMissionBtn">
                        <i class="fa-solid fa-play"></i>
                        <?= htmlspecialchars(admin_t('transport_start', $locale)) ?>
                    </button>
                    <button type="button" class="admin-parcels-primary" id="completeMissionBtn">
                        <i class="fa-solid fa-check-double"></i>
                        <?= htmlspecialchars(admin_t('transport_complete', $locale)) ?>
                    </button>
                </div>
            </section>
        </div>
    </div>
</div>

<script>
    window.__COLISTRAK_TRANSPORT__ = {
        apiUrl: <?= json_encode(Auth::url('api/transport_manager.php')) ?>,
        locale: <?= json_encode($locale) ?>,
        defaultAgencyId: <?= json_encode($defaultAgencyId) ?>,
        initialStatus: <?= json_encode($initialStatus) ?>,
        labels: <?= json_encode($labels, JSON_UNESCAPED_UNICODE) ?>,
        missionStatusLabels: <?= json_encode($missionStatusLabels, JSON_UNESCAPED_UNICODE) ?>,
        vehicleStatusLabels: <?= json_encode($vehicleStatusLabels, JSON_UNESCAPED_UNICODE) ?>,
    };
</script>
<script src="../assets/js/theme.js"></script>
<script src="../assets/js/admin.js"></script>
<script src="../assets/js/admin-transport.js"></script>
</body>
</html>
