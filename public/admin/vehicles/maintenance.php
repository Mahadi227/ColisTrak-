<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = vehicles_page_init(['vehicles_maint_title', 'vehicles_maint_subtitle']);
$locale = $ctx['locale'];
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale) ?>">
<head>
    <?php vehicles_render_head($ctx, admin_t('vehicles_maint_title', $locale)); ?>
</head>
<body>
<div class="admin-shell">
    <?php admin_render_sidebar('vehicles', $locale, 1); ?>
    <div class="admin-main">
        <?php admin_render_command_bar($ctx['userName'], $locale, $ctx['agencyName'], 1); ?>
        <?php admin_render_vehicles_subnav('maintenance', $locale); ?>

        <header class="admin-page-header">
            <div>
                <h1><?= htmlspecialchars(admin_t('vehicles_maint_title', $locale)) ?></h1>
                <p><?= htmlspecialchars(admin_t('vehicles_maint_subtitle', $locale)) ?></p>
            </div>
            <div class="admin-parcels-header-actions">
                <button type="button" class="admin-parcels-secondary" id="maintRefreshBtn">
                    <i class="fa-solid fa-rotate"></i>
                    <?= htmlspecialchars(admin_t('vehicles_refresh', $locale)) ?>
                </button>
                <?php if ($ctx['canManage']): ?>
                    <button type="button" class="admin-parcels-primary" id="maintAddBtn">
                        <i class="fa-solid fa-plus"></i>
                        <?= htmlspecialchars(admin_t('vehicles_maint_add', $locale)) ?>
                    </button>
                <?php endif; ?>
            </div>
        </header>

        <div class="admin-content admin-vehicles-content">
            <section class="admin-metric-strip" id="maintKpis"></section>
            <div class="admin-parcels-banner" id="vehiclesBanner" hidden role="status"></div>
            <div class="admin-parcels-table-wrap" id="maintTableWrap">
                <div class="admin-parcels-loading">
                    <i class="fa-solid fa-spinner fa-spin"></i>
                    <?= htmlspecialchars(admin_t('vehicles_loading', $locale)) ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($ctx['canManage']): ?>
<div class="admin-drawer" id="maintDrawer" role="dialog" aria-labelledby="maintDrawerTitle" aria-modal="true">
    <div class="admin-drawer-backdrop" data-drawer-close="maintDrawer"></div>
    <aside class="admin-drawer-panel">
        <header class="admin-drawer-head">
            <div>
                <p class="admin-drawer-eyebrow"><?= htmlspecialchars(admin_t('vehicles_nav_maintenance', $locale)) ?></p>
                <h2 id="maintDrawerTitle"><?= htmlspecialchars(admin_t('vehicles_maint_add', $locale)) ?></h2>
                <p id="maintDrawerSubtitle"><?= htmlspecialchars(admin_t('vehicles_maint_form_subtitle_new', $locale)) ?></p>
            </div>
            <button type="button" class="admin-drawer-close" data-drawer-close="maintDrawer" aria-label="<?= htmlspecialchars(admin_t('cancel', $locale)) ?>">&times;</button>
        </header>

        <div class="admin-drawer-preview" id="maintPreview">
            <div class="admin-drawer-preview-icon" id="maintPreviewIcon"><i class="fa-solid fa-oil-can"></i></div>
            <div class="admin-drawer-preview-body">
                <strong id="maintPreviewTitle"><?= htmlspecialchars(admin_t('vehicles_maint_name_ph', $locale)) ?></strong>
                <span id="maintPreviewMeta">—</span>
            </div>
            <span class="admin-status-pill is-delivered" id="maintPreviewStatus"><?= htmlspecialchars(admin_t('vehicles_maint_status_completed', $locale)) ?></span>
        </div>

        <form id="maintForm" class="admin-drawer-body">
            <input type="hidden" name="id" id="maintId" value="">
            <input type="hidden" name="maintenance_type" id="maintTypeInput" value="service">
            <input type="hidden" name="status" id="maintStatusInput" value="completed">
            <input type="hidden" name="currency_code" value="XOF">
            <p class="admin-drawer-hint"><?= htmlspecialchars(admin_t('vehicles_form_hint', $locale)) ?></p>

            <section class="admin-drawer-section">
                <h3><?= htmlspecialchars(admin_t('vehicles_maint_form_intervention', $locale)) ?></h3>
                <div class="admin-form-grid">
                    <div class="admin-form-group admin-form-span-2">
                        <label for="maintVehicleSelect"><?= htmlspecialchars(admin_t('transport_vehicle', $locale)) ?> *</label>
                        <select name="vehicle_id" id="maintVehicleSelect" required></select>
                    </div>
                    <div class="admin-form-group admin-form-span-2">
                        <label for="maintTitle"><?= htmlspecialchars(admin_t('vehicles_maint_name', $locale)) ?> *</label>
                        <input type="text" name="title" id="maintTitle" placeholder="<?= htmlspecialchars(admin_t('vehicles_maint_name_ph', $locale)) ?>" required>
                    </div>
                </div>
            </section>

            <section class="admin-drawer-section">
                <h3><?= htmlspecialchars(admin_t('vehicles_maint_type', $locale)) ?></h3>
                <div class="admin-vehicle-type-picker admin-maint-type-picker" id="maintTypePicker">
                    <?php
                    $maintIcons = ['service' => 'fa-oil-can', 'repair' => 'fa-screwdriver-wrench', 'inspection' => 'fa-clipboard-check', 'tires' => 'fa-circle'];
                    foreach (admin_vehicle_maintenance_types() as $i => $type):
                    ?>
                        <button type="button" class="admin-vehicle-type-option<?= $i === 0 ? ' is-active' : '' ?>" data-maint-type="<?= htmlspecialchars($type) ?>">
                            <i class="fa-solid <?= htmlspecialchars($maintIcons[$type] ?? 'fa-wrench') ?>"></i>
                            <span><?= htmlspecialchars(admin_vehicle_maintenance_type_label($type, $locale)) ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="admin-drawer-section">
                <h3><?= htmlspecialchars(admin_t('vehicles_maint_form_details', $locale)) ?></h3>
                <div class="admin-form-grid">
                    <div class="admin-form-group admin-form-span-2">
                        <label for="maintVendor"><?= htmlspecialchars(admin_t('vehicles_maint_vendor', $locale)) ?></label>
                        <input type="text" name="vendor" id="maintVendor">
                    </div>
                    <div class="admin-form-group">
                        <label for="maintCost"><?= htmlspecialchars(admin_t('vehicles_maint_cost', $locale)) ?> (XOF)</label>
                        <input type="number" name="cost_amount" id="maintCost" step="0.01" min="0" placeholder="0">
                    </div>
                    <div class="admin-form-group">
                        <label for="maintOdometer"><?= htmlspecialchars(admin_t('vehicles_odometer', $locale)) ?></label>
                        <input type="number" name="odometer_km" id="maintOdometer" min="0" placeholder="0">
                    </div>
                    <div class="admin-form-group admin-form-span-2">
                        <label for="maintPerformed"><?= htmlspecialchars(admin_t('vehicles_maint_date', $locale)) ?> *</label>
                        <input type="date" name="performed_at" id="maintPerformed" required>
                    </div>
                </div>
            </section>

            <section class="admin-drawer-section">
                <h3><?= htmlspecialchars(admin_t('vehicles_maint_form_schedule', $locale)) ?></h3>
                <div class="admin-form-grid">
                    <div class="admin-form-group">
                        <label for="maintNextDate"><?= htmlspecialchars(admin_t('vehicles_maint_next_date', $locale)) ?></label>
                        <input type="date" name="next_due_date" id="maintNextDate">
                    </div>
                    <div class="admin-form-group">
                        <label for="maintNextKm"><?= htmlspecialchars(admin_t('vehicles_maint_next_km', $locale)) ?></label>
                        <input type="number" name="next_due_km" id="maintNextKm" min="0" placeholder="0">
                    </div>
                </div>
            </section>
        </form>

        <footer class="admin-drawer-foot">
            <button type="button" class="admin-parcels-secondary" data-drawer-close="maintDrawer"><?= htmlspecialchars(admin_t('cancel', $locale)) ?></button>
            <button type="submit" form="maintForm" class="admin-parcels-primary" id="maintSubmitBtn">
                <i class="fa-solid fa-check"></i>
                <?= htmlspecialchars(admin_t('vehicles_save', $locale)) ?>
            </button>
        </footer>
    </aside>
</div>
<?php endif; ?>

<?php vehicles_render_script_config($ctx, ['page' => 'maintenance']); ?>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/theme.js"></script>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/admin.js"></script>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/admin-vehicles-maintenance.js"></script>
</body>
</html>
