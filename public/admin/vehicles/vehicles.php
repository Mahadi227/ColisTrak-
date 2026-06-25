<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$section = ($_GET['section'] ?? 'fleet') === 'insurance' ? 'insurance' : 'fleet';
$isInsurance = $section === 'insurance';

$ctx = vehicles_page_init([
    $isInsurance ? 'vehicles_insurance_title' : 'vehicles_title',
    $isInsurance ? 'vehicles_insurance_subtitle' : 'vehicles_subtitle',
]);
$locale = $ctx['locale'];
$subnavKey = $isInsurance ? 'insurance' : 'fleet';
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale) ?>">
<head>
    <?php vehicles_render_head($ctx, admin_t($isInsurance ? 'vehicles_insurance_title' : 'vehicles_title', $locale)); ?>
</head>
<body>
<div class="admin-shell">
    <?php admin_render_sidebar('vehicles', $locale, 1); ?>
    <div class="admin-main">
        <?php admin_render_command_bar($ctx['userName'], $locale, $ctx['agencyName'], 1); ?>
        <?php admin_render_vehicles_subnav($subnavKey, $locale); ?>

        <header class="admin-page-header">
            <div>
                <h1><?= htmlspecialchars(admin_t($isInsurance ? 'vehicles_insurance_title' : 'vehicles_title', $locale)) ?></h1>
                <p><?= htmlspecialchars(admin_t($isInsurance ? 'vehicles_insurance_subtitle' : 'vehicles_subtitle', $locale)) ?></p>
            </div>
            <div class="admin-parcels-header-actions">
                <nav class="admin-vehicles-inline-tabs" aria-label="<?= htmlspecialchars(admin_t('vehicles_nav_utility', $locale)) ?>">
                    <a href="vehicles.php" class="<?= !$isInsurance ? 'is-active' : '' ?>"><?= htmlspecialchars(admin_t('vehicles_tab_fleet', $locale)) ?></a>
                    <a href="vehicles.php?section=insurance" class="<?= $isInsurance ? 'is-active' : '' ?>"><?= htmlspecialchars(admin_t('vehicles_tab_insurance', $locale)) ?></a>
                </nav>
                <?php if ($ctx['canManage']): ?>
                    <button type="button" class="admin-parcels-primary" id="vehiclesPrimaryBtn">
                        <i class="fa-solid fa-plus"></i>
                        <span id="vehiclesPrimaryLabel"><?= htmlspecialchars(admin_t($isInsurance ? 'vehicles_insurance_add' : 'vehicles_new', $locale)) ?></span>
                    </button>
                <?php endif; ?>
                <button type="button" class="admin-parcels-secondary" id="vehiclesRefreshBtn">
                    <i class="fa-solid fa-rotate"></i>
                    <?= htmlspecialchars(admin_t('vehicles_refresh', $locale)) ?>
                </button>
            </div>
        </header>

        <div class="admin-content admin-vehicles-content">
            <section class="admin-metric-strip" id="vehiclesKpis"></section>
            <div class="admin-parcels-banner" id="vehiclesBanner" hidden role="status"></div>
            <div class="admin-parcels-table-wrap" id="vehiclesTableWrap">
                <div class="admin-parcels-loading">
                    <i class="fa-solid fa-spinner fa-spin"></i>
                    <?= htmlspecialchars(admin_t('vehicles_loading', $locale)) ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($ctx['canManage']): ?>
<div class="admin-drawer" id="vehicleDrawer" role="dialog" aria-labelledby="vehicleDrawerTitle" aria-modal="true">
    <div class="admin-drawer-backdrop" data-drawer-close="vehicleDrawer"></div>
    <aside class="admin-drawer-panel">
        <header class="admin-drawer-head">
            <div>
                <p class="admin-drawer-eyebrow"><?= htmlspecialchars(admin_t('vehicles_tab_fleet', $locale)) ?></p>
                <h2 id="vehicleDrawerTitle"><?= htmlspecialchars(admin_t('vehicles_new', $locale)) ?></h2>
                <p id="vehicleDrawerSubtitle"><?= htmlspecialchars(admin_t('vehicles_form_subtitle_new', $locale)) ?></p>
            </div>
            <button type="button" class="admin-drawer-close" data-drawer-close="vehicleDrawer" aria-label="<?= htmlspecialchars(admin_t('cancel', $locale)) ?>">&times;</button>
        </header>

        <div class="admin-drawer-preview" id="vehiclePreview">
            <div class="admin-drawer-preview-icon" id="vehiclePreviewIcon"><i class="fa-solid fa-truck"></i></div>
            <div class="admin-drawer-preview-body">
                <strong id="vehiclePreviewReg"><?= htmlspecialchars(admin_t('vehicles_registration_ph', $locale)) ?></strong>
                <span id="vehiclePreviewMeta">—</span>
            </div>
            <span class="admin-status-pill is-delivered" id="vehiclePreviewStatus"><?= htmlspecialchars(admin_vehicle_status_label('available', $locale)) ?></span>
        </div>

        <form id="vehicleForm" class="admin-drawer-body">
            <input type="hidden" name="id" id="vehicleId" value="">
            <p class="admin-drawer-hint"><?= htmlspecialchars(admin_t('vehicles_form_hint', $locale)) ?></p>

            <section class="admin-drawer-section">
                <h3><?= htmlspecialchars(admin_t('vehicles_form_identity', $locale)) ?></h3>
                <div class="admin-form-grid">
                    <div class="admin-form-group admin-form-span-2">
                        <label for="vehicleRegistration"><?= htmlspecialchars(admin_t('vehicles_registration', $locale)) ?> *</label>
                        <input type="text" name="registration_number" id="vehicleRegistration" placeholder="<?= htmlspecialchars(admin_t('vehicles_registration_ph', $locale)) ?>" required autocomplete="off">
                    </div>
                    <div class="admin-form-group admin-form-span-2">
                        <label for="vehicleBrand"><?= htmlspecialchars(admin_t('vehicles_brand', $locale)) ?></label>
                        <input type="text" name="brand" id="vehicleBrand" placeholder="<?= htmlspecialchars(admin_t('vehicles_brand_ph', $locale)) ?>">
                    </div>
                </div>
            </section>

            <section class="admin-drawer-section">
                <h3><?= htmlspecialchars(admin_t('vehicles_form_type', $locale)) ?></h3>
                <div class="admin-vehicle-type-picker" id="vehicleTypePicker">
                    <?php
                    $typeIcons = ['truck' => 'fa-truck', 'van' => 'fa-shuttle-van', 'motorcycle' => 'fa-motorcycle'];
                    foreach (admin_vehicle_types() as $i => $type):
                    ?>
                        <button type="button" class="admin-vehicle-type-option<?= $i === 0 ? ' is-active' : '' ?>" data-type="<?= htmlspecialchars($type) ?>">
                            <i class="fa-solid <?= htmlspecialchars($typeIcons[$type] ?? 'fa-truck') ?>"></i>
                            <span><?= htmlspecialchars(admin_vehicle_type_label($type, $locale)) ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
                <input type="hidden" name="vehicle_type" id="vehicleTypeInput" value="truck">
            </section>

            <section class="admin-drawer-section">
                <h3><?= htmlspecialchars(admin_t('vehicles_form_assignment', $locale)) ?></h3>
                <div class="admin-form-grid">
                    <div class="admin-form-group admin-form-span-2">
                        <label for="vehicleAgencySelect"><?= htmlspecialchars(admin_t('vehicles_agency', $locale)) ?> *</label>
                        <select name="agency_id" id="vehicleAgencySelect" required></select>
                    </div>
                </div>
            </section>

            <section class="admin-drawer-section">
                <h3><?= htmlspecialchars(admin_t('vehicles_form_specs', $locale)) ?></h3>
                <div class="admin-form-grid">
                    <div class="admin-form-group">
                        <label for="vehicleCapacityKg"><?= htmlspecialchars(admin_t('vehicles_capacity_kg', $locale)) ?></label>
                        <input type="number" name="capacity_kg" id="vehicleCapacityKg" step="0.01" min="0" placeholder="0">
                    </div>
                    <div class="admin-form-group">
                        <label for="vehicleCapacityM3"><?= htmlspecialchars(admin_t('vehicles_capacity_m3', $locale)) ?></label>
                        <input type="number" name="capacity_m3" id="vehicleCapacityM3" step="0.01" min="0" placeholder="0">
                    </div>
                    <div class="admin-form-group">
                        <label for="vehicleOdometer"><?= htmlspecialchars(admin_t('vehicles_odometer', $locale)) ?></label>
                        <input type="number" name="odometer_km" id="vehicleOdometer" min="0" placeholder="0">
                    </div>
                    <div class="admin-form-group">
                        <label for="vehicleStatus"><?= htmlspecialchars(admin_t('vehicles_status', $locale)) ?></label>
                        <select name="status" id="vehicleStatus">
                            <?php foreach (admin_vehicle_statuses() as $status): ?>
                                <option value="<?= htmlspecialchars($status) ?>"<?= $status === 'available' ? ' selected' : '' ?>>
                                    <?= htmlspecialchars(admin_vehicle_status_label($status, $locale)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </section>
        </form>

        <footer class="admin-drawer-foot">
            <button type="button" class="admin-parcels-secondary" data-drawer-close="vehicleDrawer"><?= htmlspecialchars(admin_t('cancel', $locale)) ?></button>
            <button type="submit" form="vehicleForm" class="admin-parcels-primary" id="vehicleSubmitBtn">
                <i class="fa-solid fa-check"></i>
                <?= htmlspecialchars(admin_t('vehicles_save', $locale)) ?>
            </button>
        </footer>
    </aside>
</div>

<div class="admin-drawer" id="insuranceDrawer" role="dialog" aria-labelledby="insuranceDrawerTitle" aria-modal="true">
    <div class="admin-drawer-backdrop" data-drawer-close="insuranceDrawer"></div>
    <aside class="admin-drawer-panel">
        <header class="admin-drawer-head">
            <div>
                <p class="admin-drawer-eyebrow"><?= htmlspecialchars(admin_t('vehicles_tab_insurance', $locale)) ?></p>
                <h2 id="insuranceDrawerTitle"><?= htmlspecialchars(admin_t('vehicles_insurance_add', $locale)) ?></h2>
                <p id="insuranceDrawerSubtitle"><?= htmlspecialchars(admin_t('vehicles_insurance_form_subtitle_new', $locale)) ?></p>
            </div>
            <button type="button" class="admin-drawer-close" data-drawer-close="insuranceDrawer" aria-label="<?= htmlspecialchars(admin_t('cancel', $locale)) ?>">&times;</button>
        </header>

        <div class="admin-drawer-preview" id="insurancePreview">
            <div class="admin-drawer-preview-icon"><i class="fa-solid fa-shield-halved"></i></div>
            <div class="admin-drawer-preview-body">
                <strong id="insurancePreviewProvider"><?= htmlspecialchars(admin_t('vehicles_insurance_provider_ph', $locale)) ?></strong>
                <span id="insurancePreviewMeta">—</span>
            </div>
            <span class="admin-status-pill is-delivered" id="insurancePreviewStatus"><?= htmlspecialchars(admin_t('vehicles_kpi_ins_active', $locale)) ?></span>
        </div>

        <form id="insuranceForm" class="admin-drawer-body">
            <input type="hidden" name="id" id="insuranceId" value="">
            <input type="hidden" name="coverage_type" id="insuranceCoverageInput" value="comprehensive">
            <input type="hidden" name="currency_code" value="XOF">
            <p class="admin-drawer-hint"><?= htmlspecialchars(admin_t('vehicles_form_hint', $locale)) ?></p>

            <section class="admin-drawer-section">
                <h3><?= htmlspecialchars(admin_t('vehicles_insurance_form_vehicle', $locale)) ?></h3>
                <div class="admin-form-grid">
                    <div class="admin-form-group admin-form-span-2">
                        <label for="insuranceVehicleSelect"><?= htmlspecialchars(admin_t('transport_vehicle', $locale)) ?> *</label>
                        <select name="vehicle_id" id="insuranceVehicleSelect" required></select>
                    </div>
                </div>
            </section>

            <section class="admin-drawer-section">
                <h3><?= htmlspecialchars(admin_t('vehicles_insurance_form_policy', $locale)) ?></h3>
                <div class="admin-form-grid">
                    <div class="admin-form-group admin-form-span-2">
                        <label for="insuranceProvider"><?= htmlspecialchars(admin_t('vehicles_insurance_provider', $locale)) ?> *</label>
                        <input type="text" name="provider" id="insuranceProvider" placeholder="<?= htmlspecialchars(admin_t('vehicles_insurance_provider_ph', $locale)) ?>" required>
                    </div>
                    <div class="admin-form-group admin-form-span-2">
                        <label for="insurancePolicy"><?= htmlspecialchars(admin_t('vehicles_insurance_policy', $locale)) ?> *</label>
                        <input type="text" name="policy_number" id="insurancePolicy" placeholder="<?= htmlspecialchars(admin_t('vehicles_insurance_policy_ph', $locale)) ?>" required>
                    </div>
                </div>
            </section>

            <section class="admin-drawer-section">
                <h3><?= htmlspecialchars(admin_t('vehicles_insurance_form_coverage', $locale)) ?></h3>
                <div class="admin-vehicle-type-picker admin-coverage-picker" id="insuranceCoveragePicker">
                    <?php
                    $coverageIcons = ['comprehensive' => 'fa-shield', 'liability' => 'fa-file-contract', 'third_party' => 'fa-users'];
                    foreach (admin_vehicle_coverage_types() as $i => $cov):
                    ?>
                        <button type="button" class="admin-vehicle-type-option<?= $i === 0 ? ' is-active' : '' ?>" data-coverage="<?= htmlspecialchars($cov) ?>">
                            <i class="fa-solid <?= htmlspecialchars($coverageIcons[$cov] ?? 'fa-shield') ?>"></i>
                            <span><?= htmlspecialchars(admin_vehicle_coverage_label($cov, $locale)) ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
                <div class="admin-form-grid admin-coverage-premium">
                    <div class="admin-form-group admin-form-span-2">
                        <label for="insurancePremium"><?= htmlspecialchars(admin_t('vehicles_insurance_premium', $locale)) ?> (XOF)</label>
                        <input type="number" name="premium_amount" id="insurancePremium" step="0.01" min="0" placeholder="0">
                    </div>
                </div>
            </section>

            <section class="admin-drawer-section">
                <h3><?= htmlspecialchars(admin_t('vehicles_insurance_form_validity', $locale)) ?></h3>
                <div class="admin-form-grid">
                    <div class="admin-form-group">
                        <label for="insuranceStart"><?= htmlspecialchars(admin_t('vehicles_insurance_start', $locale)) ?> *</label>
                        <input type="date" name="start_date" id="insuranceStart" required>
                    </div>
                    <div class="admin-form-group">
                        <label for="insuranceEnd"><?= htmlspecialchars(admin_t('vehicles_insurance_end', $locale)) ?> *</label>
                        <input type="date" name="end_date" id="insuranceEnd" required>
                    </div>
                </div>
                <p class="admin-drawer-hint" id="insuranceDurationHint"></p>
            </section>
        </form>

        <footer class="admin-drawer-foot">
            <button type="button" class="admin-parcels-secondary" data-drawer-close="insuranceDrawer"><?= htmlspecialchars(admin_t('cancel', $locale)) ?></button>
            <button type="submit" form="insuranceForm" class="admin-parcels-primary" id="insuranceSubmitBtn">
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
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/admin-vehicles.js"></script>
</body>
</html>
