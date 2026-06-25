<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = drivers_page_init(['drivers_profile_title', 'drivers_profile_subtitle']);
$locale = $ctx['locale'];
$driverId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale) ?>">
<head>
    <?php drivers_render_head($ctx, admin_t('drivers_profile_title', $locale)); ?>
</head>
<body>
<div class="admin-shell">
    <?php admin_render_sidebar('drivers', $locale, 1); ?>
    <div class="admin-main">
        <?php admin_render_command_bar($ctx['userName'], $locale, $ctx['agencyName'], 1); ?>
        <?php admin_render_drivers_subnav('', $locale); ?>

        <header class="admin-page-header">
            <div>
                <h1><?= htmlspecialchars(admin_t('drivers_profile_title', $locale)) ?></h1>
                <p><?= htmlspecialchars(admin_t('drivers_profile_subtitle', $locale)) ?></p>
            </div>
            <div class="admin-parcels-header-actions">
                <?php drivers_render_module_tabs('profile', $locale); ?>
                <div class="admin-form-group" style="margin:0;min-width:220px;">
                    <label class="sr-only" for="profileDriverSelect"><?= htmlspecialchars(admin_t('drivers_select', $locale)) ?></label>
                    <select id="profileDriverSelect"></select>
                </div>
                <button type="button" class="admin-parcels-secondary" id="driversRefreshBtn">
                    <i class="fa-solid fa-rotate"></i>
                    <?= htmlspecialchars(admin_t('drivers_refresh', $locale)) ?>
                </button>
            </div>
        </header>

        <div class="admin-content admin-vehicles-content">
            <div class="admin-parcels-banner" id="driversBanner" hidden role="status"></div>
            <div id="profileContent">
                <div class="admin-parcels-loading">
                    <i class="fa-solid fa-spinner fa-spin"></i>
                    <?= htmlspecialchars(admin_t('drivers_loading', $locale)) ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php drivers_render_script_config($ctx, [
    'page' => 'profile',
    'listAction' => 'list',
    'profileAction' => 'profile',
    'initialDriverId' => $driverId,
]); ?>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/theme.js"></script>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/admin.js"></script>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/admin-drivers.js"></script>
</body>
</html>
