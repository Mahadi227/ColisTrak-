<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/Core/Auth.php';
require_once __DIR__ . '/../includes/admin_layout.php';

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

$slotStatusLabels = [];
foreach (admin_warehouse_slot_statuses() as $status) {
    $slotStatusLabels[$status] = admin_warehouse_status_label($status, $locale);
}

$labels = [];
foreach ([
    'warehouse_loading', 'warehouse_empty', 'warehouse_refresh', 'warehouse_error',
    'warehouse_kpi_slots', 'warehouse_kpi_available', 'warehouse_kpi_occupied',
    'warehouse_kpi_reserved', 'warehouse_kpi_damaged', 'warehouse_filter_status',
    'warehouse_filter_warehouse', 'warehouse_filter_agency', 'warehouse_filter_all',
    'warehouse_slot_manage', 'warehouse_slot_status', 'warehouse_slot_assign',
    'warehouse_slot_unassign', 'warehouse_slot_tracking_ph', 'warehouse_slot_update',
    'warehouse_slot_assign_btn', 'warehouse_parcels_in_slot', 'warehouse_no_parcels',
    'warehouse_processing', 'warehouse_no_warehouse', 'warehouse_provision',
    'warehouse_provision_hint', 'warehouse_warehouses_count',
    'cancel', 'parcels_filter_all',
] as $key) {
    $labels[$key] = admin_t($key, $locale);
}

$canManage = admin_can_manage_warehouses();
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale) ?>">
<head>
    <?php admin_render_head(admin_t('warehouse_title', $locale), $locale); ?>
</head>
<body>
<div class="admin-shell">
    <?php admin_render_sidebar('warehouse', $locale); ?>

    <div class="admin-main">
        <?php admin_render_command_bar($userName, $locale, $agencyName); ?>

        <header class="admin-page-header">
            <div>
                <h1><?= htmlspecialchars(admin_t('warehouse_title', $locale)) ?></h1>
                <p><?= htmlspecialchars(admin_t('warehouse_subtitle', $locale)) ?></p>
            </div>
            <div class="admin-parcels-header-actions">
                <span class="admin-scope-tag">
                    <i class="fa-solid fa-building"></i>
                    <?= htmlspecialchars($agencyName ?: admin_t('global_scope', $locale)) ?>
                </span>
                <button type="button" class="admin-parcels-secondary" id="warehouseRefreshBtn">
                    <i class="fa-solid fa-rotate"></i>
                    <?= htmlspecialchars(admin_t('warehouse_refresh', $locale)) ?>
                </button>
            </div>
        </header>

        <div class="admin-content admin-warehouse-content">
            <section class="admin-metric-strip admin-warehouse-kpis">
                <div class="admin-metric-cell">
                    <label><?= htmlspecialchars(admin_t('warehouse_kpi_slots', $locale)) ?></label>
                    <strong id="kpiSlots">—</strong>
                </div>
                <div class="admin-metric-cell">
                    <label><?= htmlspecialchars(admin_t('warehouse_kpi_available', $locale)) ?></label>
                    <strong class="is-ok" id="kpiAvailable">—</strong>
                </div>
                <div class="admin-metric-cell">
                    <label><?= htmlspecialchars(admin_t('warehouse_kpi_occupied', $locale)) ?></label>
                    <strong id="kpiOccupied">—</strong>
                </div>
                <div class="admin-metric-cell">
                    <label><?= htmlspecialchars(admin_t('warehouse_kpi_reserved', $locale)) ?></label>
                    <strong id="kpiReserved">—</strong>
                </div>
                <div class="admin-metric-cell">
                    <label><?= htmlspecialchars(admin_t('warehouse_kpi_damaged', $locale)) ?></label>
                    <strong class="is-alert" id="kpiDamaged">—</strong>
                </div>
            </section>

            <section class="admin-parcels-toolbar">
                <div class="admin-parcels-toolbar-left">
                    <select id="agencyFilter" class="admin-parcels-select" aria-label="<?= htmlspecialchars(admin_t('warehouse_filter_agency', $locale)) ?>">
                        <option value=""><?= htmlspecialchars(admin_t('warehouse_filter_all', $locale)) ?></option>
                    </select>
                    <select id="warehouseFilter" class="admin-parcels-select" aria-label="<?= htmlspecialchars(admin_t('warehouse_filter_warehouse', $locale)) ?>">
                        <option value=""><?= htmlspecialchars(admin_t('warehouse_filter_all', $locale)) ?></option>
                    </select>
                    <select id="statusFilter" class="admin-parcels-select" aria-label="<?= htmlspecialchars(admin_t('warehouse_filter_status', $locale)) ?>">
                        <option value=""><?= htmlspecialchars(admin_t('parcels_filter_all', $locale)) ?></option>
                        <?php foreach (admin_warehouse_slot_statuses() as $status): ?>
                            <option value="<?= htmlspecialchars($status) ?>">
                                <?= htmlspecialchars(admin_warehouse_status_label($status, $locale)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </section>

            <div class="admin-parcels-banner" id="warehouseBanner" hidden role="status"></div>

            <section class="admin-warehouse-grid" id="warehouseGrid">
                <div class="admin-parcels-loading">
                    <i class="fa-solid fa-spinner fa-spin"></i>
                    <?= htmlspecialchars(admin_t('warehouse_loading', $locale)) ?>
                </div>
            </section>
        </div>
    </div>
</div>

<div class="admin-modal" id="slotModal" role="dialog" aria-labelledby="slotModalTitle">
    <div class="admin-modal-panel">
        <header class="admin-modal-head">
            <div>
                <h2 id="slotModalTitle"><?= htmlspecialchars(admin_t('warehouse_slot_manage', $locale)) ?></h2>
                <p class="admin-parcels-hint" id="slotModalSubtitle">—</p>
            </div>
            <button type="button" class="admin-modal-close" data-modal-close="slotModal" aria-label="Close">&times;</button>
        </header>
        <div class="admin-modal-body">
            <div class="admin-form-grid">
                <div class="admin-form-group admin-form-span-2">
                    <label for="slotStatusSelect"><?= htmlspecialchars(admin_t('warehouse_slot_status', $locale)) ?></label>
                    <select id="slotStatusSelect" class="admin-parcels-select">
                        <?php foreach (['available', 'reserved', 'damaged'] as $status): ?>
                            <option value="<?= htmlspecialchars($status) ?>">
                                <?= htmlspecialchars(admin_warehouse_status_label($status, $locale)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <button type="button" class="admin-parcels-primary admin-warehouse-full-btn" id="updateSlotBtn">
                <?= htmlspecialchars(admin_t('warehouse_slot_update', $locale)) ?>
            </button>

            <div class="admin-warehouse-modal-sep"></div>

            <p class="admin-warehouse-modal-label"><?= htmlspecialchars(admin_t('warehouse_parcels_in_slot', $locale)) ?></p>
            <div class="admin-warehouse-slot-parcels" id="slotParcelsList"></div>

            <div class="admin-form-grid" style="margin-top: 1rem;">
                <div class="admin-form-group admin-form-span-2">
                    <label for="assignParcelInput"><?= htmlspecialchars(admin_t('warehouse_slot_assign', $locale)) ?></label>
                    <input type="text" id="assignParcelInput" class="admin-parcels-select" placeholder="<?= htmlspecialchars(admin_t('warehouse_slot_tracking_ph', $locale)) ?>">
                </div>
            </div>
            <button type="button" class="admin-parcels-primary admin-warehouse-full-btn" id="assignParcelBtn">
                <?= htmlspecialchars(admin_t('warehouse_slot_assign_btn', $locale)) ?>
            </button>
        </div>
        <footer class="admin-modal-foot">
            <button type="button" class="admin-parcels-secondary" data-modal-close="slotModal"><?= htmlspecialchars(admin_t('cancel', $locale)) ?></button>
        </footer>
    </div>
</div>

<script>
    window.__COLISTRAK_WAREHOUSE__ = {
        apiUrl: <?= json_encode(Auth::url('api/warehouse_manager.php')) ?>,
        locale: <?= json_encode($locale) ?>,
        labels: <?= json_encode($labels, JSON_UNESCAPED_UNICODE) ?>,
        slotStatusLabels: <?= json_encode($slotStatusLabels, JSON_UNESCAPED_UNICODE) ?>,
        canManage: <?= json_encode($canManage) ?>,
    };
</script>
<script src="../assets/js/theme.js"></script>
<script src="../assets/js/admin.js"></script>
<script src="../assets/js/admin-warehouse.js"></script>
</body>
</html>
