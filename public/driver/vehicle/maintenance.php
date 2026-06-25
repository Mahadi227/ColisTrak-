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
$issueTypes = array_map(static function (array $item) use ($locale): array {
    return [
        'id' => $item['id'],
        'icon' => $item['icon'],
        'label' => $locale === 'en' ? $item['label_en'] : $item['label_fr'],
    ];
}, DriverVehicleService::maintenanceIssueTypes());
$history = $vehicle ? DriverVehicleService::recentMaintenanceLogs($db, (int) $vehicle['id']) : [];
$stats = $vehicle ? DriverVehicleService::maintenanceStats($db, (int) $vehicle['id']) : ['total' => 0, 'pending' => 0, 'last_at' => null];
$suggestedOdometer = $vehicle ? DriverVehicleService::suggestedOdometer($db, (int) $vehicle['id']) : null;
$moduleReady = DriverVehicleService::hasMaintenanceTable($db);

$statusLabels = [
    'scheduled' => driver_t('maint_status_scheduled', $locale),
    'completed' => driver_t('maint_status_completed', $locale),
    'cancelled' => driver_t('maint_status_cancelled', $locale),
];

$labelKeys = [
    'vehicle_maintenance', 'maint_subtitle', 'maint_issue', 'maint_description', 'maint_description_ph',
    'maint_save', 'maint_saved', 'maint_error', 'maint_module_pending', 'maint_stats_total', 'maint_stats_pending',
    'maint_stats_last', 'maint_section_report', 'maint_section_history', 'maint_support_hint', 'insp_quick',
    'insp_odometer', 'insp_odometer_hint', 'insp_mission', 'insp_no_vehicle', 'insp_no_vehicle_hint',
    'vehicle_inspection', 'vehicle_fuel', 'menu_support', 'nav_home',
];
$labels = [];
foreach ($labelKeys as $key) {
    $labels[$key] = driver_t($key, $locale);
}

$ctx['bodyClass'] = 'drv-body-vehicle';
$ctx['headExtraCss'] = array_merge($ctx['headExtraCss'] ?? [], [$assets . 'css/driver-vehicle.css']);

driver_render_head(driver_t('vehicle_maintenance', $locale), $ctx);
driver_render_header($ctx, ['back' => driver_url('vehicle/inspection.php'), 'title' => driver_t('vehicle_maintenance', $locale), 'showGps' => false]);
?>
<main class="drv-main drv-insp-main">
    <p class="drv-insp-lead"><?= htmlspecialchars(driver_t('maint_subtitle', $locale)) ?></p>

    <?php if (!$vehicle): ?>
    <section class="drv-card drv-insp-empty">
        <i class="fa-solid fa-wrench" aria-hidden="true"></i>
        <strong><?= htmlspecialchars(driver_t('insp_no_vehicle', $locale)) ?></strong>
        <p><?= htmlspecialchars(driver_t('insp_no_vehicle_hint', $locale)) ?></p>
        <a href="<?= htmlspecialchars(driver_url('dashboard.php')) ?>" class="drv-btn drv-btn-primary">
            <i class="fa-solid fa-house"></i> <?= htmlspecialchars(driver_t('nav_home', $locale)) ?>
        </a>
    </section>
    <?php else: ?>

    <?php if ((int) $stats['pending'] > 0): ?>
    <div class="drv-insp-banner is-pending" role="status">
        <i class="fa-solid fa-clock" aria-hidden="true"></i>
        <div>
            <strong><?= (int) $stats['pending'] ?> <?= htmlspecialchars(driver_t('maint_stats_pending', $locale)) ?></strong>
            <span><?= htmlspecialchars(driver_t('maint_support_hint', $locale)) ?></span>
        </div>
    </div>
    <?php endif; ?>

    <section class="drv-card drv-insp-hero is-maint">
        <div class="drv-insp-hero-icon is-maint" aria-hidden="true"><i class="fa-solid fa-wrench"></i></div>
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
            <span><?= htmlspecialchars(driver_t('maint_stats_total', $locale)) ?></span>
            <strong><?= (int) $stats['total'] ?></strong>
        </div>
        <div class="drv-insp-stat">
            <span><?= htmlspecialchars(driver_t('maint_stats_pending', $locale)) ?></span>
            <strong><?= (int) $stats['pending'] ?></strong>
        </div>
        <div class="drv-insp-stat">
            <span><?= htmlspecialchars(driver_t('maint_stats_last', $locale)) ?></span>
            <strong><?= $stats['last_at'] ? htmlspecialchars(date('d/m/Y', strtotime((string) $stats['last_at']))) : '—' ?></strong>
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
            <a href="<?= htmlspecialchars(driver_url('vehicle/fuel.php')) ?>" class="drv-insp-quick-link">
                <span class="drv-insp-quick-icon is-fuel"><i class="fa-solid fa-gas-pump" aria-hidden="true"></i></span>
                <span><?= htmlspecialchars(driver_t('vehicle_fuel', $locale)) ?></span>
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
                <span class="drv-insp-panel-icon is-maint"><i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i></span>
                <span class="drv-insp-panel-label"><?= htmlspecialchars(driver_t('maint_section_report', $locale)) ?></span>
            </span>
            <i class="fa-solid fa-chevron-down drv-insp-chevron" aria-hidden="true"></i>
        </summary>
        <div class="drv-insp-panel-body">
            <div class="drv-field">
                <label><?= htmlspecialchars(driver_t('maint_issue', $locale)) ?></label>
                <div class="drv-veh-issue-grid" id="maintIssuePicker">
                    <?php foreach ($issueTypes as $i => $issue): ?>
                    <button type="button" class="drv-veh-issue-btn<?= $i === 0 ? ' is-active' : '' ?>" data-issue-type="<?= htmlspecialchars($issue['id']) ?>">
                        <span class="drv-veh-issue-icon"><i class="fa-solid <?= htmlspecialchars($issue['icon']) ?>" aria-hidden="true"></i></span>
                        <span><?= htmlspecialchars($issue['label']) ?></span>
                    </button>
                    <?php endforeach; ?>
                </div>
                <input type="hidden" id="maintIssueInput" value="<?= htmlspecialchars($issueTypes[0]['id'] ?? 'mechanical') ?>">
            </div>
            <div class="drv-field">
                <label for="maintDescription"><?= htmlspecialchars(driver_t('maint_description', $locale)) ?></label>
                <textarea id="maintDescription" class="drv-textarea" rows="4" placeholder="<?= htmlspecialchars(driver_t('maint_description_ph', $locale)) ?>"></textarea>
            </div>
            <div class="drv-field">
                <label for="maintOdometer"><?= htmlspecialchars(driver_t('insp_odometer', $locale)) ?></label>
                <?php if ($suggestedOdometer !== null): ?>
                <p class="drv-insp-field-hint"><?= htmlspecialchars(str_replace(':km', number_format($suggestedOdometer, 0, ',', ' '), driver_t('insp_odometer_hint', $locale))) ?></p>
                <?php endif; ?>
                <input type="number" id="maintOdometer" class="drv-input" min="0" inputmode="numeric" placeholder="<?= $suggestedOdometer !== null ? (string) $suggestedOdometer : '0' ?>">
            </div>
            <p class="drv-insp-note">
                <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                <?= htmlspecialchars(driver_t('maint_support_hint', $locale)) ?>
                <a href="<?= htmlspecialchars(driver_url('support/index.php')) ?>"><?= htmlspecialchars(driver_t('menu_support', $locale)) ?></a>
            </p>
            <?php if (!$moduleReady): ?>
            <p class="drv-insp-note is-warning">
                <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                <?= htmlspecialchars(driver_t('maint_module_pending', $locale)) ?>
            </p>
            <?php endif; ?>
            <p class="drv-insp-feedback" id="maintFeedback" hidden></p>
        </div>
    </details>

    <?php if ($history): ?>
    <details class="drv-insp-panel drv-card">
        <summary class="drv-insp-panel-summary">
            <span class="drv-insp-panel-title">
                <span class="drv-insp-panel-icon"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i></span>
                <span class="drv-insp-panel-label"><?= htmlspecialchars(driver_t('maint_section_history', $locale)) ?></span>
            </span>
            <span class="drv-insp-panel-meta"><?= count($history) ?></span>
            <i class="fa-solid fa-chevron-down drv-insp-chevron" aria-hidden="true"></i>
        </summary>
        <div class="drv-insp-panel-body">
            <ul class="drv-insp-history-list">
                <?php foreach ($history as $entry): ?>
                <?php
                $isPending = $entry['status'] === 'scheduled';
                $statusLabel = $statusLabels[$entry['status']] ?? ucfirst($entry['status']);
                ?>
                <li class="drv-insp-history-item <?= $isPending ? 'is-issue' : 'is-ok' ?>">
                    <div class="drv-insp-history-main">
                        <strong><?= htmlspecialchars($entry['title']) ?></strong>
                        <span>
                            <?= htmlspecialchars(date('d/m/Y', strtotime($entry['performed_at']))) ?>
                            <?php if ($entry['odometer_km']): ?>
                            · <?= number_format((int) $entry['odometer_km'], 0, ',', ' ') ?> km
                            <?php endif; ?>
                        </span>
                        <?php if ($entry['description'] !== ''): ?>
                        <em><?= htmlspecialchars($entry['description']) ?></em>
                        <?php endif; ?>
                    </div>
                    <span class="drv-insp-history-badge"><?= htmlspecialchars($statusLabel) ?></span>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </details>
    <?php endif; ?>

    <div class="drv-insp-sticky" id="maintStickyBar">
        <a href="<?= htmlspecialchars(driver_url('support/index.php')) ?>" class="drv-btn drv-btn-secondary drv-veh-support-btn">
            <i class="fa-solid fa-headset" aria-hidden="true"></i>
        </a>
        <button type="button" class="drv-btn drv-btn-primary drv-insp-submit" id="maintSubmitBtn" <?= $moduleReady ? '' : 'disabled' ?>>
            <i class="fa-solid fa-wrench" aria-hidden="true"></i>
            <?= htmlspecialchars(driver_t('maint_save', $locale)) ?>
        </button>
    </div>

    <?php endif; ?>
</main>
<?php
driver_render_bottom_nav('more');
if ($vehicle):
?>
<script>
    window.__DRIVER_MAINTENANCE__ = {
        vehicleId: <?= (int) $vehicle['id'] ?>,
        suggestedOdometer: <?= json_encode($suggestedOdometer) ?>,
        saveApi: <?= json_encode(Auth::url('api/driver_portal.php?action=vehicle_maintenance_save')) ?>,
        labels: <?= json_encode($labels, JSON_UNESCAPED_UNICODE) ?>,
    };
</script>
<?php
driver_render_scripts($ctx, ['scripts' => ['driver-vehicle-maintenance.js']]);
else:
driver_render_scripts($ctx);
endif;
