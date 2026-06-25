<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = agencies_page_init(['agencies_performance_subtitle', 'agencies_nav_performance']);
$locale = $ctx['locale'];
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale) ?>">
<head>
    <?php agencies_render_head($ctx, admin_t('agencies_nav_performance', $locale)); ?>
</head>
<body>
<div class="admin-shell">
    <?php admin_render_sidebar('agencies_performance', $locale, 1); ?>

    <div class="admin-main">
        <?php admin_render_command_bar($ctx['userName'], $locale, $ctx['agencyName']); ?>
        <?php admin_render_agencies_subnav('performance', $locale, $ctx['canManage']); ?>

        <header class="admin-page-header">
            <div>
                <h1><?= htmlspecialchars(admin_t('agencies_nav_performance', $locale)) ?></h1>
                <p><?= htmlspecialchars(admin_t('agencies_performance_subtitle', $locale)) ?></p>
            </div>
            <div class="admin-parcels-header-actions">
                <button type="button" class="admin-parcels-secondary" id="performanceRefreshBtn">
                    <i class="fa-solid fa-rotate"></i>
                    <?= htmlspecialchars(admin_t('agencies_refresh', $locale)) ?>
                </button>
            </div>
        </header>

        <div class="admin-content">
            <div class="admin-parcels-banner" id="agenciesBanner" hidden role="status"></div>

            <section class="admin-panel">
                <header class="admin-panel-head">
                    <h2><?= htmlspecialchars(admin_t('agencies_nav_performance', $locale)) ?></h2>
                </header>
                <div class="admin-parcels-table-wrap" id="performanceTableWrap">
                    <div class="admin-parcels-loading">
                        <i class="fa-solid fa-spinner fa-spin"></i>
                        <?= htmlspecialchars(admin_t('agencies_loading', $locale)) ?>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>

<?php agencies_render_script_config($ctx, ['page' => 'performance']); ?>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/theme.js"></script>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/admin.js"></script>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/admin-agencies-performance.js"></script>
</body>
</html>
