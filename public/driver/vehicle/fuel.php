<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/_bootstrap.php';
require_once dirname(__DIR__, 3) . '/app/Services/DriverVehicleService.php';

use App\Services\DriverVehicleService;

$ctx = driver_page_init();
$locale = $ctx['locale'];
$assets = $ctx['assetsPrefix'];
$mission = $ctx['mission'] ?? null;
$db = Database::connect();
$driverId = (int) $ctx['driverId'];
$vehicleId = (int) ($ctx['vehicleId'] ?? 0);

$vehicle = DriverVehicleService::resolveVehicle($db, $driverId, $vehicleId > 0 ? $vehicleId : null);
$fuelTypes = array_map(static function (array $item) use ($locale): array {
    return [
        'id' => $item['id'],
        'icon' => $item['icon'],
        'label' => $locale === 'en' ? $item['label_en'] : $item['label_fr'],
    ];
}, DriverVehicleService::fuelTypes());
$history = $vehicle ? DriverVehicleService::recentFuelLogs($db, (int) $vehicle['id']) : [];
$stats = $vehicle ? DriverVehicleService::fuelStats($db, (int) $vehicle['id']) : ['total' => 0, 'liters' => 0.0, 'cost' => 0.0, 'last_at' => null];
$suggestedOdometer = $vehicle ? DriverVehicleService::suggestedOdometer($db, (int) $vehicle['id']) : null;
$moduleReady = DriverVehicleService::hasFuelTable($db);

$labelKeys = [
    'vehicle_fuel', 'fuel_subtitle', 'fuel_liters', 'fuel_cost', 'fuel_type', 'fuel_station', 'fuel_station_ph',
    'fuel_notes', 'fuel_notes_ph', 'fuel_save', 'fuel_saved', 'fuel_error', 'fuel_module_pending',
    'fuel_stats_fills', 'fuel_stats_liters', 'fuel_stats_cost', 'fuel_section_fill', 'fuel_section_history',
    'insp_quick', 'insp_odometer', 'insp_odometer_hint', 'insp_mission', 'insp_no_vehicle', 'insp_no_vehicle_hint',
    'vehicle_inspection', 'vehicle_maintenance', 'menu_support', 'nav_home',
];
$labels = [];
foreach ($labelKeys as $key) {
    $labels[$key] = driver_t($key, $locale);
}

$ctx['bodyClass'] = 'drv-body-vehicle';
$ctx['headExtraCss'] = array_merge($ctx['headExtraCss'] ?? [], [$assets . 'css/driver-vehicle.css']);

driver_render_head(driver_t('vehicle_fuel', $locale), $ctx);
driver_render_header($ctx, ['back' => driver_url('vehicle/inspection.php'), 'title' => driver_t('vehicle_fuel', $locale), 'showGps' => false]);
?>
<main class="drv-main drv-insp-main">
    <p class="drv-insp-lead"><?= htmlspecialchars(driver_t('fuel_subtitle', $locale)) ?></p>

    <?php if (!$vehicle): ?>
    <section class="drv-card drv-insp-empty">
        <i class="fa-solid fa-gas-pump" aria-hidden="true"></i>
        <strong><?= htmlspecialchars(driver_t('insp_no_vehicle', $locale)) ?></strong>
        <p><?= htmlspecialchars(driver_t('insp_no_vehicle_hint', $locale)) ?></p>
        <a href="<?= htmlspecialchars(driver_url('dashboard.php')) ?>" class="drv-btn drv-btn-primary">
            <i class="fa-solid fa-house"></i> <?= htmlspecialchars(driver_t('nav_home', $locale)) ?>
        </a>
    </section>
    <?php else: ?>

    <section class="drv-card drv-insp-hero is-fuel">
        <div class="drv-insp-hero-icon is-fuel" aria-hidden="true"><i class="fa-solid fa-gas-pump"></i></div>
        <div class="drv-insp-hero-body">
            <h2 class="drv-insp-vehicle-reg"><?= htmlspecialchars($vehicle['registration_number']) ?></h2>
            <p class="drv-insp-vehicle-meta">
                <?= htmlspecialchars(ucfirst($vehicle['vehicle_type'])) ?>
                · <?= htmlspecialchars(ucfirst($vehicle['status'])) ?>
            </p>
            <?php if ($mission): ?>
            <p class="drv-insp-mission-chip">
                <i class="fa-solid fa-route" aria-hidden="true"></i>
                <?= htmlspecialchars(driver_t('insp_mission', $locale)) ?>:
                <strong><?= htmlspecialchars($mission['reference'] ?? '') ?></strong>
            </p>
            <?php endif; ?>
        </div>
    </section>

    <div class="drv-insp-stats">
        <div class="drv-insp-stat">
            <span><?= htmlspecialchars(driver_t('fuel_stats_fills', $locale)) ?></span>
            <strong><?= (int) $stats['total'] ?></strong>
        </div>
        <div class="drv-insp-stat">
            <span><?= htmlspecialchars(driver_t('fuel_stats_liters', $locale)) ?></span>
            <strong><?= number_format($stats['liters'], 1, ',', ' ') ?></strong>
        </div>
        <div class="drv-insp-stat">
            <span><?= htmlspecialchars(driver_t('fuel_stats_cost', $locale)) ?></span>
            <strong><?= number_format($stats['cost'], 0, ',', ' ') ?></strong>
        </div>
    </div>

    <section class="drv-card drv-insp-quick">
        <header class="drv-insp-section-head">
            <i class="fa-solid fa-bolt" aria-hidden="true"></i>
            <h2><?= htmlspecialchars(driver_t('insp_quick', $locale)) ?></h2>
        </header>
        <div class="drv-insp-quick-grid is-triple">
            <a href="<?= htmlspecialchars(driver_url('vehicle/inspection.php')) ?>" class="drv-insp-quick-link">
                <span class="drv-insp-quick-icon is-maint"><i class="fa-solid fa-clipboard-check" aria-hidden="true"></i></span>
                <span><?= htmlspecialchars(driver_t('vehicle_inspection', $locale)) ?></span>
            </a>
            <a href="<?= htmlspecialchars(driver_url('vehicle/maintenance.php')) ?>" class="drv-insp-quick-link">
                <span class="drv-insp-quick-icon is-maint"><i class="fa-solid fa-wrench" aria-hidden="true"></i></span>
                <span><?= htmlspecialchars(driver_t('vehicle_maintenance', $locale)) ?></span>
            </a>
            <a href="<?= htmlspecialchars(driver_url('support/index.php')) ?>" class="drv-insp-quick-link">
                <span class="drv-insp-quick-icon is-support"><i class="fa-solid fa-headset" aria-hidden="true"></i></span>
                <span><?= htmlspecialchars(driver_t('menu_support', $locale)) ?></span>
            </a>
        </div>
    </section>

    <details class="drv-insp-panel drv-card" open>
        <summary class="drv-insp-panel-summary">
            <span class="drv-insp-panel-title">
                <span class="drv-insp-panel-icon is-fuel"><i class="fa-solid fa-gas-pump" aria-hidden="true"></i></span>
                <span class="drv-insp-panel-label"><?= htmlspecialchars(driver_t('fuel_section_fill', $locale)) ?></span>
            </span>
            <i class="fa-solid fa-chevron-down drv-insp-chevron" aria-hidden="true"></i>
        </summary>
        <div class="drv-insp-panel-body">
            <div class="drv-field">
                <label><?= htmlspecialchars(driver_t('fuel_type', $locale)) ?></label>
                <div class="drv-veh-type-picker" id="fuelTypePicker">
                    <?php foreach ($fuelTypes as $i => $type): ?>
                    <button type="button" class="drv-veh-type-btn<?= $i === 0 ? ' is-active' : '' ?>" data-fuel-type="<?= htmlspecialchars($type['id']) ?>">
                        <i class="fa-solid <?= htmlspecialchars($type['icon']) ?>" aria-hidden="true"></i>
                        <span><?= htmlspecialchars($type['label']) ?></span>
                    </button>
                    <?php endforeach; ?>
                </div>
                <input type="hidden" id="fuelTypeInput" value="<?= htmlspecialchars($fuelTypes[0]['id'] ?? 'diesel') ?>">
            </div>
            <div class="drv-veh-form-grid">
                <div class="drv-field">
                    <label for="fuelLiters"><?= htmlspecialchars(driver_t('fuel_liters', $locale)) ?></label>
                    <input type="number" id="fuelLiters" class="drv-input" min="0" step="0.1" inputmode="decimal" placeholder="0">
                </div>
                <div class="drv-field">
                    <label for="fuelCost"><?= htmlspecialchars(driver_t('fuel_cost', $locale)) ?></label>
                    <input type="number" id="fuelCost" class="drv-input" min="0" inputmode="numeric" placeholder="0">
                </div>
            </div>
            <div class="drv-field">
                <label for="fuelOdometer"><?= htmlspecialchars(driver_t('insp_odometer', $locale)) ?></label>
                <?php if ($suggestedOdometer !== null): ?>
                <p class="drv-insp-field-hint"><?= htmlspecialchars(str_replace(':km', number_format($suggestedOdometer, 0, ',', ' '), driver_t('insp_odometer_hint', $locale))) ?></p>
                <?php endif; ?>
                <input type="number" id="fuelOdometer" class="drv-input" min="0" inputmode="numeric" placeholder="<?= $suggestedOdometer !== null ? (string) $suggestedOdometer : '0' ?>">
            </div>
            <div class="drv-field">
                <label for="fuelStation"><?= htmlspecialchars(driver_t('fuel_station', $locale)) ?></label>
                <input type="text" id="fuelStation" class="drv-input" placeholder="<?= htmlspecialchars(driver_t('fuel_station_ph', $locale)) ?>">
            </div>
            <div class="drv-field">
                <label for="fuelNotes"><?= htmlspecialchars(driver_t('fuel_notes', $locale)) ?></label>
                <textarea id="fuelNotes" class="drv-textarea" rows="2" placeholder="<?= htmlspecialchars(driver_t('fuel_notes_ph', $locale)) ?>"></textarea>
            </div>
            <?php if (!$moduleReady): ?>
            <p class="drv-insp-note is-warning">
                <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                <?= htmlspecialchars(driver_t('fuel_module_pending', $locale)) ?>
            </p>
            <?php endif; ?>
            <p class="drv-insp-feedback" id="fuelFeedback" hidden></p>
        </div>
    </details>

    <?php if ($history): ?>
    <details class="drv-insp-panel drv-card" open>
        <summary class="drv-insp-panel-summary">
            <span class="drv-insp-panel-title">
                <span class="drv-insp-panel-icon"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i></span>
                <span class="drv-insp-panel-label"><?= htmlspecialchars(driver_t('fuel_section_history', $locale)) ?></span>
            </span>
            <span class="drv-insp-panel-meta"><?= count($history) ?></span>
            <i class="fa-solid fa-chevron-down drv-insp-chevron" aria-hidden="true"></i>
        </summary>
        <div class="drv-insp-panel-body">
            <ul class="drv-insp-history-list">
                <?php foreach ($history as $entry): ?>
                <li class="drv-insp-history-item is-ok">
                    <div class="drv-insp-history-main">
                        <strong><?= htmlspecialchars(date('d/m/Y H:i', strtotime($entry['logged_at']))) ?></strong>
                        <span>
                            <?= number_format($entry['liters'], 1, ',', ' ') ?> L
                            <?php if ($entry['cost_amount'] !== null): ?>
                            · <?= number_format($entry['cost_amount'], 0, ',', ' ') ?> FCFA
                            <?php endif; ?>
                            <?php if ($entry['odometer_km']): ?>
                            · <?= number_format((int) $entry['odometer_km'], 0, ',', ' ') ?> km
                            <?php endif; ?>
                        </span>
                        <?php if ($entry['station_name'] !== ''): ?>
                        <em><?= htmlspecialchars($entry['station_name']) ?></em>
                        <?php endif; ?>
                    </div>
                    <span class="drv-insp-history-badge"><?= htmlspecialchars(ucfirst($entry['fuel_type'])) ?></span>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </details>
    <?php endif; ?>

    <div class="drv-insp-sticky" id="fuelStickyBar">
        <div class="drv-insp-sticky-info">
            <span class="drv-insp-sticky-label"><?= htmlspecialchars(driver_t('fuel_liters', $locale)) ?></span>
            <strong id="fuelStickyLiters">0 L</strong>
        </div>
        <button type="button" class="drv-btn drv-btn-primary drv-insp-submit" id="fuelSubmitBtn" <?= $moduleReady ? '' : 'disabled' ?>>
            <i class="fa-solid fa-gas-pump" aria-hidden="true"></i>
            <?= htmlspecialchars(driver_t('fuel_save', $locale)) ?>
        </button>
    </div>

    <?php endif; ?>
</main>
<?php
driver_render_bottom_nav('more');
if ($vehicle):
?>
<script>
    window.__DRIVER_FUEL__ = {
        vehicleId: <?= (int) $vehicle['id'] ?>,
        suggestedOdometer: <?= json_encode($suggestedOdometer) ?>,
        saveApi: <?= json_encode(Auth::url('api/driver_portal.php?action=vehicle_fuel_save')) ?>,
        labels: <?= json_encode($labels, JSON_UNESCAPED_UNICODE) ?>,
    };
</script>
<?php
driver_render_scripts($ctx, ['scripts' => ['driver-vehicle-fuel.js']]);
else:
driver_render_scripts($ctx);
endif;
