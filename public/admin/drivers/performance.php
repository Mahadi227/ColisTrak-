<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$section = $_GET['section'] ?? 'performance';
$section = in_array($section, ['performance', 'deliveries', 'availability'], true) ? $section : 'performance';

$titles = [
    'performance'  => ['drivers_perf_title', 'drivers_perf_subtitle'],
    'deliveries'   => ['drivers_deliveries_title', 'drivers_deliveries_subtitle'],
    'availability' => ['drivers_avail_title', 'drivers_avail_subtitle'],
];
$listActions = [
    'performance'  => 'performance',
    'deliveries'   => 'deliveries',
    'availability' => 'availability_list',
];

$ctx = drivers_page_init($titles[$section]);
$locale = $ctx['locale'];
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale) ?>">
<head>
    <?php drivers_render_head($ctx, admin_t($titles[$section][0], $locale)); ?>
</head>
<body>
<div class="admin-shell">
    <?php admin_render_sidebar('drivers', $locale, 1); ?>
    <div class="admin-main">
        <?php admin_render_command_bar($ctx['userName'], $locale, $ctx['agencyName'], 1); ?>
        <?php admin_render_drivers_subnav($section === 'performance' ? 'performance' : $section, $locale); ?>

        <header class="admin-page-header">
            <div>
                <h1><?= htmlspecialchars(admin_t($titles[$section][0], $locale)) ?></h1>
                <p><?= htmlspecialchars(admin_t($titles[$section][1], $locale)) ?></p>
            </div>
            <div class="admin-parcels-header-actions">
                <nav class="admin-vehicles-inline-tabs" aria-label="<?= htmlspecialchars(admin_t('drivers_nav_utility', $locale)) ?>">
                    <a href="performance.php" class="<?= $section === 'performance' ? 'is-active' : '' ?>"><?= htmlspecialchars(admin_t('drivers_nav_performance', $locale)) ?></a>
                    <a href="performance.php?section=deliveries" class="<?= $section === 'deliveries' ? 'is-active' : '' ?>"><?= htmlspecialchars(admin_t('drivers_nav_deliveries', $locale)) ?></a>
                    <a href="performance.php?section=availability" class="<?= $section === 'availability' ? 'is-active' : '' ?>"><?= htmlspecialchars(admin_t('drivers_nav_availability', $locale)) ?></a>
                </nav>
                <button type="button" class="admin-parcels-secondary" id="driversRefreshBtn">
                    <i class="fa-solid fa-rotate"></i>
                    <?= htmlspecialchars(admin_t('drivers_refresh', $locale)) ?>
                </button>
            </div>
        </header>

        <div class="admin-content admin-vehicles-content">
            <section class="admin-metric-strip" id="driversKpis"></section>
            <div class="admin-parcels-banner" id="driversBanner" hidden role="status"></div>
            <div class="admin-parcels-table-wrap" id="driversTableWrap">
                <div class="admin-parcels-loading">
                    <i class="fa-solid fa-spinner fa-spin"></i>
                    <?= htmlspecialchars(admin_t('drivers_loading', $locale)) ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($ctx['canManage'] && $section === 'availability'): ?>
<div class="admin-drawer" id="availDrawer" role="dialog" aria-labelledby="availDrawerTitle" aria-modal="true">
    <div class="admin-drawer-backdrop" data-drawer-close="availDrawer"></div>
    <aside class="admin-drawer-panel">
        <header class="admin-drawer-head">
            <div>
                <p class="admin-drawer-eyebrow"><?= htmlspecialchars(admin_t('drivers_nav_availability', $locale)) ?></p>
                <h2 id="availDrawerTitle"><?= htmlspecialchars(admin_t('drivers_avail_edit', $locale)) ?></h2>
                <p id="availDrawerSubtitle"><?= htmlspecialchars(admin_t('drivers_avail_form_subtitle', $locale)) ?></p>
            </div>
            <button type="button" class="admin-drawer-close" data-drawer-close="availDrawer" aria-label="<?= htmlspecialchars(admin_t('cancel', $locale)) ?>">&times;</button>
        </header>

        <div class="admin-drawer-preview" id="availPreview">
            <div class="admin-drawer-preview-icon"><i class="fa-solid fa-user"></i></div>
            <div class="admin-drawer-preview-body">
                <strong id="availPreviewName">—</strong>
                <span id="availPreviewMeta">—</span>
            </div>
            <span class="admin-status-pill is-delivered" id="availPreviewStatus"><?= htmlspecialchars(admin_driver_availability_label('available', $locale)) ?></span>
        </div>

        <form id="availForm" class="admin-drawer-body">
            <input type="hidden" name="driver_id" id="availDriverId" value="">
            <section class="admin-drawer-section">
                <h3><?= htmlspecialchars(admin_t('drivers_avail_status', $locale)) ?></h3>
                <div class="admin-vehicle-type-picker" id="availStatusPicker">
                    <?php foreach (admin_driver_availability_statuses() as $i => $status): ?>
                        <button type="button" class="admin-vehicle-type-option<?= $i === 0 ? ' is-active' : '' ?>" data-avail-status="<?= htmlspecialchars($status) ?>">
                            <i class="fa-solid <?= $status === 'available' ? 'fa-circle-check' : ($status === 'on_mission' ? 'fa-truck-fast' : ($status === 'off_duty' ? 'fa-moon' : 'fa-ban')) ?>"></i>
                            <span><?= htmlspecialchars(admin_driver_availability_label($status, $locale)) ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
                <input type="hidden" name="availability_status" id="availStatusInput" value="available">
            </section>
            <section class="admin-drawer-section">
                <div class="admin-form-group admin-form-span-2">
                    <label for="availNotes"><?= htmlspecialchars(admin_t('drivers_avail_notes', $locale)) ?></label>
                    <textarea name="notes" id="availNotes" rows="3"></textarea>
                </div>
            </section>
        </form>

        <footer class="admin-drawer-foot">
            <button type="button" class="admin-parcels-secondary" data-drawer-close="availDrawer"><?= htmlspecialchars(admin_t('cancel', $locale)) ?></button>
            <button type="submit" form="availForm" class="admin-parcels-primary" id="availSubmitBtn">
                <i class="fa-solid fa-check"></i>
                <?= htmlspecialchars(admin_t('drivers_save', $locale)) ?>
            </button>
        </footer>
    </aside>
</div>
<?php endif; ?>

<?php drivers_render_script_config($ctx, [
    'page' => $section,
    'listAction' => $listActions[$section],
    'saveAction' => 'availability',
]); ?>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/theme.js"></script>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/admin.js"></script>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/admin-drivers.js"></script>
</body>
</html>
