<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$section = ($_GET['section'] ?? 'fuel') === 'mileage' ? 'mileage' : 'fuel';
$isMileage = $section === 'mileage';

$ctx = vehicles_page_init([
    $isMileage ? 'vehicles_mileage_title' : 'vehicles_fuel_title',
    $isMileage ? 'vehicles_mileage_subtitle' : 'vehicles_fuel_subtitle',
]);
$locale = $ctx['locale'];
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale) ?>">
<head>
    <?php vehicles_render_head($ctx, admin_t($isMileage ? 'vehicles_mileage_title' : 'vehicles_fuel_title', $locale)); ?>
</head>
<body>
<div class="admin-shell">
    <?php admin_render_sidebar('vehicles', $locale, 1); ?>
    <div class="admin-main">
        <?php admin_render_command_bar($ctx['userName'], $locale, $ctx['agencyName'], 1); ?>
        <?php admin_render_vehicles_subnav($isMileage ? 'mileage' : 'fuel', $locale); ?>

        <header class="admin-page-header">
            <div>
                <h1><?= htmlspecialchars(admin_t($isMileage ? 'vehicles_mileage_title' : 'vehicles_fuel_title', $locale)) ?></h1>
                <p><?= htmlspecialchars(admin_t($isMileage ? 'vehicles_mileage_subtitle' : 'vehicles_fuel_subtitle', $locale)) ?></p>
            </div>
            <div class="admin-parcels-header-actions">
                <nav class="admin-vehicles-inline-tabs">
                    <a href="fuel.php" class="<?= !$isMileage ? 'is-active' : '' ?>"><?= htmlspecialchars(admin_t('vehicles_tab_fuel', $locale)) ?></a>
                    <a href="fuel.php?section=mileage" class="<?= $isMileage ? 'is-active' : '' ?>"><?= htmlspecialchars(admin_t('vehicles_tab_mileage', $locale)) ?></a>
                </nav>
                <?php if ($ctx['canManage']): ?>
                    <button type="button" class="admin-parcels-primary" id="fuelPrimaryBtn">
                        <i class="fa-solid fa-plus"></i>
                        <?= htmlspecialchars(admin_t($isMileage ? 'vehicles_mileage_add' : 'vehicles_fuel_add', $locale)) ?>
                    </button>
                <?php endif; ?>
                <button type="button" class="admin-parcels-secondary" id="fuelRefreshBtn">
                    <i class="fa-solid fa-rotate"></i>
                    <?= htmlspecialchars(admin_t('vehicles_refresh', $locale)) ?>
                </button>
            </div>
        </header>

        <div class="admin-content admin-vehicles-content">
            <section class="admin-metric-strip" id="fuelKpis"></section>
            <div class="admin-parcels-banner" id="vehiclesBanner" hidden role="status"></div>
            <div class="admin-parcels-table-wrap" id="fuelTableWrap">
                <div class="admin-parcels-loading">
                    <i class="fa-solid fa-spinner fa-spin"></i>
                    <?= htmlspecialchars(admin_t('vehicles_loading', $locale)) ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($ctx['canManage']): ?>
<div class="admin-drawer" id="fuelDrawer" role="dialog" aria-labelledby="fuelDrawerTitle" aria-modal="true">
    <div class="admin-drawer-backdrop" data-drawer-close="fuelDrawer"></div>
    <aside class="admin-drawer-panel">
        <header class="admin-drawer-head">
            <div>
                <p class="admin-drawer-eyebrow"><?= htmlspecialchars(admin_t('vehicles_tab_fuel', $locale)) ?></p>
                <h2 id="fuelDrawerTitle"><?= htmlspecialchars(admin_t('vehicles_fuel_add', $locale)) ?></h2>
                <p id="fuelDrawerSubtitle"><?= htmlspecialchars(admin_t('vehicles_fuel_form_subtitle_new', $locale)) ?></p>
            </div>
            <button type="button" class="admin-drawer-close" data-drawer-close="fuelDrawer" aria-label="<?= htmlspecialchars(admin_t('cancel', $locale)) ?>">&times;</button>
        </header>

        <div class="admin-drawer-preview" id="fuelPreview">
            <div class="admin-drawer-preview-icon" id="fuelPreviewIcon"><i class="fa-solid fa-gas-pump"></i></div>
            <div class="admin-drawer-preview-body">
                <strong id="fuelPreviewLiters">0 L</strong>
                <span id="fuelPreviewMeta">—</span>
            </div>
            <span class="admin-status-pill is-delivered" id="fuelPreviewCost">—</span>
        </div>

        <form id="fuelForm" class="admin-drawer-body">
            <input type="hidden" name="id" id="fuelId" value="">
            <input type="hidden" name="fuel_type" id="fuelTypeInput" value="diesel">
            <input type="hidden" name="currency_code" value="XOF">
            <p class="admin-drawer-hint"><?= htmlspecialchars(admin_t('vehicles_form_hint', $locale)) ?></p>

            <section class="admin-drawer-section">
                <h3><?= htmlspecialchars(admin_t('vehicles_fuel_form_vehicle', $locale)) ?></h3>
                <div class="admin-form-grid">
                    <div class="admin-form-group admin-form-span-2">
                        <label for="fuelVehicleSelect"><?= htmlspecialchars(admin_t('transport_vehicle', $locale)) ?> *</label>
                        <select name="vehicle_id" id="fuelVehicleSelect" required></select>
                    </div>
                </div>
            </section>

            <section class="admin-drawer-section">
                <h3><?= htmlspecialchars(admin_t('vehicles_fuel_form_fill', $locale)) ?></h3>
                <div class="admin-vehicle-type-picker admin-fuel-type-picker" id="fuelTypePicker">
                    <?php
                    $fuelIcons = ['diesel' => 'fa-gas-pump', 'gasoline' => 'fa-gas-pump', 'electric' => 'fa-bolt'];
                    foreach (admin_vehicle_fuel_types() as $i => $type):
                    ?>
                        <button type="button" class="admin-vehicle-type-option<?= $i === 0 ? ' is-active' : '' ?>" data-fuel-type="<?= htmlspecialchars($type) ?>">
                            <i class="fa-solid <?= htmlspecialchars($fuelIcons[$type] ?? 'fa-gas-pump') ?>"></i>
                            <span><?= htmlspecialchars(admin_vehicle_fuel_type_label($type, $locale)) ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
                <div class="admin-form-grid admin-coverage-premium">
                    <div class="admin-form-group">
                        <label for="fuelLiters"><?= htmlspecialchars(admin_t('vehicles_fuel_liters', $locale)) ?> *</label>
                        <input type="number" name="liters" id="fuelLiters" step="0.01" min="0.01" placeholder="0" required>
                    </div>
                    <div class="admin-form-group">
                        <label for="fuelCost"><?= htmlspecialchars(admin_t('vehicles_fuel_cost', $locale)) ?> (XOF)</label>
                        <input type="number" name="cost_amount" id="fuelCost" step="0.01" min="0" placeholder="0">
                    </div>
                    <div class="admin-form-group admin-form-span-2">
                        <label for="fuelStation"><?= htmlspecialchars(admin_t('vehicles_fuel_station', $locale)) ?></label>
                        <input type="text" name="station_name" id="fuelStation" placeholder="<?= htmlspecialchars(admin_t('vehicles_fuel_station_ph', $locale)) ?>">
                    </div>
                </div>
            </section>

            <section class="admin-drawer-section">
                <h3><?= htmlspecialchars(admin_t('vehicles_fuel_form_datetime', $locale)) ?></h3>
                <div class="admin-form-grid">
                    <div class="admin-form-group">
                        <label for="fuelLoggedAt"><?= htmlspecialchars(admin_t('vehicles_fuel_date', $locale)) ?> *</label>
                        <input type="datetime-local" name="logged_at" id="fuelLoggedAt" required>
                    </div>
                    <div class="admin-form-group">
                        <label for="fuelOdometer"><?= htmlspecialchars(admin_t('vehicles_odometer', $locale)) ?></label>
                        <input type="number" name="odometer_km" id="fuelOdometer" min="0" placeholder="0">
                    </div>
                </div>
            </section>
        </form>

        <footer class="admin-drawer-foot">
            <button type="button" class="admin-parcels-secondary" data-drawer-close="fuelDrawer"><?= htmlspecialchars(admin_t('cancel', $locale)) ?></button>
            <button type="submit" form="fuelForm" class="admin-parcels-primary" id="fuelSubmitBtn">
                <i class="fa-solid fa-check"></i>
                <?= htmlspecialchars(admin_t('vehicles_save', $locale)) ?>
            </button>
        </footer>
    </aside>
</div>

<div class="admin-drawer" id="mileageDrawer" role="dialog" aria-labelledby="mileageDrawerTitle" aria-modal="true">
    <div class="admin-drawer-backdrop" data-drawer-close="mileageDrawer"></div>
    <aside class="admin-drawer-panel">
        <header class="admin-drawer-head">
            <div>
                <p class="admin-drawer-eyebrow"><?= htmlspecialchars(admin_t('vehicles_tab_mileage', $locale)) ?></p>
                <h2 id="mileageDrawerTitle"><?= htmlspecialchars(admin_t('vehicles_mileage_add', $locale)) ?></h2>
                <p id="mileageDrawerSubtitle"><?= htmlspecialchars(admin_t('vehicles_mileage_form_subtitle_new', $locale)) ?></p>
            </div>
            <button type="button" class="admin-drawer-close" data-drawer-close="mileageDrawer" aria-label="<?= htmlspecialchars(admin_t('cancel', $locale)) ?>">&times;</button>
        </header>

        <div class="admin-drawer-preview" id="mileagePreview">
            <div class="admin-drawer-preview-icon" id="mileagePreviewIcon"><i class="fa-solid fa-gauge-high"></i></div>
            <div class="admin-drawer-preview-body">
                <strong id="mileagePreviewKm">0 km</strong>
                <span id="mileagePreviewMeta">—</span>
            </div>
            <span class="admin-status-pill is-delivered" id="mileagePreviewDelta">—</span>
        </div>

        <form id="mileageForm" class="admin-drawer-body">
            <input type="hidden" name="id" id="mileageId" value="">
            <input type="hidden" name="source" id="mileageSourceInput" value="manual">
            <p class="admin-drawer-hint"><?= htmlspecialchars(admin_t('vehicles_form_hint', $locale)) ?></p>

            <section class="admin-drawer-section">
                <h3><?= htmlspecialchars(admin_t('vehicles_mileage_form_vehicle', $locale)) ?></h3>
                <div class="admin-form-grid">
                    <div class="admin-form-group admin-form-span-2">
                        <label for="mileageVehicleSelect"><?= htmlspecialchars(admin_t('transport_vehicle', $locale)) ?> *</label>
                        <select name="vehicle_id" id="mileageVehicleSelect" required></select>
                    </div>
                </div>
            </section>

            <section class="admin-drawer-section">
                <h3><?= htmlspecialchars(admin_t('vehicles_mileage_form_reading', $locale)) ?></h3>
                <div class="admin-form-grid">
                    <div class="admin-form-group">
                        <label for="mileageOdometer"><?= htmlspecialchars(admin_t('vehicles_mileage_km', $locale)) ?> *</label>
                        <input type="number" name="odometer_km" id="mileageOdometer" min="1" placeholder="0" required>
                    </div>
                    <div class="admin-form-group">
                        <label for="mileageRecordedAt"><?= htmlspecialchars(admin_t('vehicles_mileage_date', $locale)) ?> *</label>
                        <input type="datetime-local" name="recorded_at" id="mileageRecordedAt" required>
                    </div>
                    <div class="admin-form-group admin-form-span-2">
                        <label for="mileageNotes"><?= htmlspecialchars(admin_t('vehicles_notes', $locale)) ?></label>
                        <input type="text" name="notes" id="mileageNotes" placeholder="<?= htmlspecialchars(admin_t('vehicles_mileage_notes_ph', $locale)) ?>">
                    </div>
                </div>
                <p class="admin-drawer-hint" id="mileageLastHint"></p>
            </section>

            <section class="admin-drawer-section">
                <h3><?= htmlspecialchars(admin_t('vehicles_mileage_source', $locale)) ?></h3>
                <div class="admin-vehicle-type-picker admin-mileage-source-picker" id="mileageSourcePicker">
                    <?php
                    $sourceIcons = ['manual' => 'fa-keyboard', 'fuel' => 'fa-gas-pump', 'maintenance' => 'fa-wrench', 'gps' => 'fa-satellite'];
                    foreach (admin_vehicle_mileage_sources() as $i => $source):
                    ?>
                        <button type="button" class="admin-vehicle-type-option<?= $i === 0 ? ' is-active' : '' ?>" data-mileage-source="<?= htmlspecialchars($source) ?>">
                            <i class="fa-solid <?= htmlspecialchars($sourceIcons[$source] ?? 'fa-circle') ?>"></i>
                            <span><?= htmlspecialchars(admin_vehicle_mileage_source_label($source, $locale)) ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </section>
        </form>

        <footer class="admin-drawer-foot">
            <button type="button" class="admin-parcels-secondary" data-drawer-close="mileageDrawer"><?= htmlspecialchars(admin_t('cancel', $locale)) ?></button>
            <button type="submit" form="mileageForm" class="admin-parcels-primary" id="mileageSubmitBtn">
                <i class="fa-solid fa-check"></i>
                <?= htmlspecialchars(admin_t('vehicles_save', $locale)) ?>
            </button>
        </footer>
    </aside>
</div>
<?php endif; ?>

<?php vehicles_render_script_config($ctx, ['page' => $section]); ?>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/theme.js"></script>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/admin.js"></script>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/admin-vehicles-fuel.js"></script>
</body>
</html>
