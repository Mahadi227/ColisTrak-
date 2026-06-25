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
$checklist = array_map(static function (array $item) use ($locale): array {
    return [
        'id' => $item['id'],
        'icon' => $item['icon'],
        'label' => $locale === 'en' ? $item['label_en'] : $item['label_fr'],
    ];
}, DriverVehicleService::inspectionChecklist());
$checklistTotal = count($checklist);
$history = $vehicle ? DriverVehicleService::recentInspections($db, (int) $vehicle['id']) : [];
$todayInspection = $vehicle ? DriverVehicleService::todayInspection($db, (int) $vehicle['id'], $driverId) : null;
$suggestedOdometer = $vehicle ? DriverVehicleService::suggestedOdometer($db, (int) $vehicle['id']) : null;
$stats = $vehicle ? DriverVehicleService::inspectionStats($db, (int) $vehicle['id']) : ['total' => 0, 'last_at' => null];
$moduleReady = DriverVehicleService::hasInspectionTable($db);

$labelKeys = [
    'vehicle_inspection', 'insp_subtitle', 'insp_progress', 'insp_odometer', 'insp_notes', 'insp_notes_ph',
    'insp_save', 'insp_saved', 'insp_error', 'insp_no_vehicle', 'insp_no_vehicle_hint', 'insp_history',
    'insp_all_ok', 'insp_issues', 'insp_quick', 'insp_check_all', 'insp_module_pending',
    'insp_today_done', 'insp_today_pending', 'insp_today_done_hint', 'insp_stats_total', 'insp_stats_last',
    'insp_mission', 'insp_incomplete_confirm', 'insp_odometer_hint', 'insp_section_checklist',
    'insp_section_details', 'insp_section_history', 'insp_sticky_label',
    'vehicle_fuel', 'vehicle_maintenance', 'menu_support', 'vehicle', 'save', 'back', 'nav_home',
];
$labels = [];
foreach ($labelKeys as $key) {
    $labels[$key] = driver_t($key, $locale);
}

$ctx['bodyClass'] = 'drv-body-vehicle';
$ctx['headExtraCss'] = array_merge($ctx['headExtraCss'] ?? [], [$assets . 'css/driver-vehicle.css']);

driver_render_head(driver_t('vehicle_inspection', $locale), $ctx);
driver_render_header($ctx, ['back' => driver_url('profile.php'), 'title' => driver_t('vehicle_inspection', $locale), 'showGps' => false]);
?>
<main class="drv-main drv-insp-main">
    <p class="drv-insp-lead"><?= htmlspecialchars(driver_t('insp_subtitle', $locale)) ?></p>

    <?php if (!$vehicle): ?>
    <section class="drv-card drv-insp-empty">
        <i class="fa-solid fa-truck-front" aria-hidden="true"></i>
        <strong><?= htmlspecialchars(driver_t('insp_no_vehicle', $locale)) ?></strong>
        <p><?= htmlspecialchars(driver_t('insp_no_vehicle_hint', $locale)) ?></p>
        <a href="<?= htmlspecialchars(driver_url('dashboard.php')) ?>" class="drv-btn drv-btn-primary">
            <i class="fa-solid fa-house"></i> <?= htmlspecialchars(driver_t('nav_home', $locale)) ?>
        </a>
    </section>
    <?php else: ?>

    <?php if ($todayInspection): ?>
    <div class="drv-insp-banner is-done" role="status">
        <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
        <div>
            <strong><?= htmlspecialchars(driver_t('insp_today_done', $locale)) ?></strong>
            <span><?= htmlspecialchars(str_replace(':time', date('H:i', strtotime($todayInspection['inspected_at'])), driver_t('insp_today_done_hint', $locale))) ?></span>
        </div>
    </div>
    <?php else: ?>
    <div class="drv-insp-banner is-pending" role="status">
        <i class="fa-solid fa-clock" aria-hidden="true"></i>
        <div>
            <strong><?= htmlspecialchars(driver_t('insp_today_pending', $locale)) ?></strong>
            <span><?= htmlspecialchars(driver_t('insp_subtitle', $locale)) ?></span>
        </div>
    </div>
    <?php endif; ?>

    <section class="drv-card drv-insp-hero">
        <div class="drv-insp-hero-icon" aria-hidden="true"><i class="fa-solid fa-clipboard-check"></i></div>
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
        <div class="drv-insp-ring" id="inspProgressRing" aria-hidden="true">
            <svg viewBox="0 0 36 36"><path class="drv-insp-ring-bg" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831"/><path class="drv-insp-ring-fill" id="inspProgressArc" stroke-dasharray="0, 100" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831"/></svg>
            <span class="drv-insp-ring-text" id="inspProgressText">0/<?= $checklistTotal ?></span>
        </div>
    </section>

    <div class="drv-insp-stats">
        <div class="drv-insp-stat">
            <span><?= htmlspecialchars(driver_t('insp_stats_total', $locale)) ?></span>
            <strong><?= (int) $stats['total'] ?></strong>
        </div>
        <div class="drv-insp-stat">
            <span><?= htmlspecialchars(driver_t('insp_stats_last', $locale)) ?></span>
            <strong><?= $stats['last_at'] ? htmlspecialchars(date('d/m H:i', strtotime((string) $stats['last_at']))) : '—' ?></strong>
        </div>
        <div class="drv-insp-stat">
            <span><?= htmlspecialchars(driver_t('insp_odometer', $locale)) ?></span>
            <strong><?= $suggestedOdometer !== null ? number_format($suggestedOdometer, 0, ',', ' ') : '—' ?></strong>
        </div>
    </div>

    <section class="drv-card drv-insp-quick">
        <header class="drv-insp-section-head">
            <i class="fa-solid fa-bolt" aria-hidden="true"></i>
            <h2><?= htmlspecialchars(driver_t('insp_quick', $locale)) ?></h2>
        </header>
        <div class="drv-insp-quick-grid is-triple">
            <a href="<?= htmlspecialchars(driver_url('vehicle/fuel.php')) ?>" class="drv-insp-quick-link">
                <span class="drv-insp-quick-icon is-fuel"><i class="fa-solid fa-gas-pump" aria-hidden="true"></i></span>
                <span><?= htmlspecialchars(driver_t('vehicle_fuel', $locale)) ?></span>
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
                <span class="drv-insp-panel-icon"><i class="fa-solid fa-list-check" aria-hidden="true"></i></span>
                <span class="drv-insp-panel-label"><?= htmlspecialchars(driver_t('insp_section_checklist', $locale)) ?></span>
            </span>
            <span class="drv-insp-panel-meta" id="inspPanelProgress">0/<?= $checklistTotal ?></span>
            <i class="fa-solid fa-chevron-down drv-insp-chevron" aria-hidden="true"></i>
        </summary>
        <div class="drv-insp-panel-body">
            <div class="drv-insp-form-head">
                <button type="button" class="drv-insp-check-all" id="inspCheckAllBtn">
                    <i class="fa-solid fa-check-double" aria-hidden="true"></i>
                    <?= htmlspecialchars(driver_t('insp_check_all', $locale)) ?>
                </button>
            </div>
            <div class="drv-insp-checklist" id="inspChecklist">
                <?php foreach ($checklist as $item): ?>
                <label class="drv-insp-item" data-check-id="<?= htmlspecialchars($item['id']) ?>">
                    <input type="checkbox" class="drv-insp-checkbox" data-check="<?= htmlspecialchars($item['id']) ?>">
                    <span class="drv-insp-item-icon" aria-hidden="true"><i class="fa-solid <?= htmlspecialchars($item['icon']) ?>"></i></span>
                    <span class="drv-insp-item-label"><?= htmlspecialchars($item['label']) ?></span>
                    <span class="drv-insp-item-status" aria-hidden="true"><i class="fa-solid fa-circle-check"></i></span>
                </label>
                <?php endforeach; ?>
            </div>
        </div>
    </details>

    <details class="drv-insp-panel drv-card" open>
        <summary class="drv-insp-panel-summary">
            <span class="drv-insp-panel-title">
                <span class="drv-insp-panel-icon"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></span>
                <span class="drv-insp-panel-label"><?= htmlspecialchars(driver_t('insp_section_details', $locale)) ?></span>
            </span>
            <i class="fa-solid fa-chevron-down drv-insp-chevron" aria-hidden="true"></i>
        </summary>
        <div class="drv-insp-panel-body">
            <div class="drv-field">
                <label for="inspOdometer"><?= htmlspecialchars(driver_t('insp_odometer', $locale)) ?></label>
                <?php if ($suggestedOdometer !== null): ?>
                <p class="drv-insp-field-hint"><?= htmlspecialchars(str_replace(':km', number_format($suggestedOdometer, 0, ',', ' '), driver_t('insp_odometer_hint', $locale))) ?></p>
                <?php endif; ?>
                <input
                    type="number"
                    id="inspOdometer"
                    class="drv-input"
                    min="0"
                    inputmode="numeric"
                    placeholder="<?= $suggestedOdometer !== null ? (string) $suggestedOdometer : '0' ?>"
                    value="<?= $todayInspection && $todayInspection['odometer_km'] ? (int) $todayInspection['odometer_km'] : '' ?>"
                >
            </div>
            <div class="drv-field">
                <label for="inspNotes"><?= htmlspecialchars(driver_t('insp_notes', $locale)) ?></label>
                <textarea id="inspNotes" class="drv-textarea" rows="3" placeholder="<?= htmlspecialchars(driver_t('insp_notes_ph', $locale)) ?>"><?= htmlspecialchars($todayInspection['notes'] ?? '') ?></textarea>
            </div>
            <?php if (!$moduleReady): ?>
            <p class="drv-insp-note is-warning">
                <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                <?= htmlspecialchars(driver_t('insp_module_pending', $locale)) ?>
            </p>
            <?php endif; ?>
            <p class="drv-insp-feedback" id="inspFeedback" hidden></p>
        </div>
    </details>

    <?php if ($history): ?>
    <details class="drv-insp-panel drv-card">
        <summary class="drv-insp-panel-summary">
            <span class="drv-insp-panel-title">
                <span class="drv-insp-panel-icon"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i></span>
                <span class="drv-insp-panel-label"><?= htmlspecialchars(driver_t('insp_section_history', $locale)) ?></span>
            </span>
            <span class="drv-insp-panel-meta"><?= count($history) ?></span>
            <i class="fa-solid fa-chevron-down drv-insp-chevron" aria-hidden="true"></i>
        </summary>
        <div class="drv-insp-panel-body">
            <ul class="drv-insp-history-list" id="inspHistoryList">
                <?php foreach ($history as $entry): ?>
                <li class="drv-insp-history-item <?= !empty($entry['all_ok']) ? 'is-ok' : 'is-issue' ?>">
                    <div class="drv-insp-history-main">
                        <strong><?= htmlspecialchars(date('d/m/Y H:i', strtotime($entry['inspected_at']))) ?></strong>
                        <span>
                            <?= (int) $entry['passed_count'] ?>/<?= (int) $entry['total_count'] ?>
                            <?php if (!empty($entry['odometer_km'])): ?>
                            · <?= number_format((int) $entry['odometer_km'], 0, ',', ' ') ?> km
                            <?php endif; ?>
                        </span>
                        <?php if (!empty($entry['notes'])): ?>
                        <em><?= htmlspecialchars($entry['notes']) ?></em>
                        <?php endif; ?>
                    </div>
                    <span class="drv-insp-history-badge">
                        <?= htmlspecialchars(!empty($entry['all_ok']) ? driver_t('insp_all_ok', $locale) : driver_t('insp_issues', $locale)) ?>
                    </span>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </details>
    <?php endif; ?>

    <div class="drv-insp-sticky" id="inspStickyBar">
        <div class="drv-insp-sticky-info">
            <span class="drv-insp-sticky-label"><?= htmlspecialchars(driver_t('insp_sticky_label', $locale)) ?></span>
            <strong id="inspStickyProgress">0/<?= $checklistTotal ?></strong>
        </div>
        <button type="button" class="drv-btn drv-btn-primary drv-insp-submit" id="inspSubmitBtn" <?= $moduleReady ? '' : 'disabled' ?>>
            <i class="fa-solid fa-clipboard-check" aria-hidden="true"></i>
            <?= htmlspecialchars(driver_t('insp_save', $locale)) ?>
        </button>
    </div>

    <?php endif; ?>
</main>
<?php
driver_render_bottom_nav('more');
if ($vehicle):
?>
<script>
    window.__DRIVER_INSPECTION__ = {
        vehicleId: <?= (int) $vehicle['id'] ?>,
        totalChecks: <?= $checklistTotal ?>,
        suggestedOdometer: <?= json_encode($suggestedOdometer) ?>,
        saveApi: <?= json_encode(Auth::url('api/driver_portal.php?action=vehicle_inspection_save')) ?>,
        labels: <?= json_encode($labels, JSON_UNESCAPED_UNICODE) ?>,
    };
</script>
<?php
driver_render_scripts($ctx, ['scripts' => ['driver-vehicle-inspection.js']]);
else:
driver_render_scripts($ctx);
endif;
