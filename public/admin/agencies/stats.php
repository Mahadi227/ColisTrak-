<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = agencies_page_init(['agencies_stats_subtitle', 'agencies_nav_stats']);
$locale = $ctx['locale'];
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale) ?>">
<head>
    <?php agencies_render_head($ctx, admin_t('agencies_nav_stats', $locale)); ?>
</head>
<body>
<div class="admin-shell">
    <?php admin_render_sidebar('agencies_stats', $locale, 1); ?>

    <div class="admin-main">
        <?php admin_render_command_bar($ctx['userName'], $locale, $ctx['agencyName']); ?>
        <?php admin_render_agencies_subnav('stats', $locale, $ctx['canManage']); ?>

        <header class="admin-page-header">
            <div>
                <h1><?= htmlspecialchars(admin_t('agencies_nav_stats', $locale)) ?></h1>
                <p><?= htmlspecialchars(admin_t('agencies_stats_subtitle', $locale)) ?></p>
            </div>
            <div class="admin-parcels-header-actions">
                <button type="button" class="admin-parcels-secondary" id="statsRefreshBtn">
                    <i class="fa-solid fa-rotate"></i>
                    <?= htmlspecialchars(admin_t('agencies_refresh', $locale)) ?>
                </button>
            </div>
        </header>

        <div class="admin-content admin-agencies-content">
            <div class="admin-parcels-banner" id="agenciesBanner" hidden role="status"></div>

            <section class="admin-metric-strip admin-agencies-network-kpis" id="statsKpis">
                <div class="admin-metric-cell">
                    <label><?= htmlspecialchars(admin_t('agencies_kpi_hubs', $locale)) ?></label>
                    <strong id="kpiHubs">—</strong>
                </div>
                <div class="admin-metric-cell">
                    <label><?= htmlspecialchars(admin_t('agencies_kpi_branches', $locale)) ?></label>
                    <strong id="kpiBranches">—</strong>
                </div>
                <div class="admin-metric-cell">
                    <label><?= htmlspecialchars(admin_t('agencies_staff', $locale)) ?></label>
                    <strong class="is-ok" id="kpiStaff">—</strong>
                </div>
                <div class="admin-metric-cell">
                    <label><?= htmlspecialchars(admin_t('agencies_kpi_total', $locale)) ?></label>
                    <strong id="kpiTotal">—</strong>
                </div>
            </section>

            <section class="admin-metric-strip admin-agencies-network-kpis" id="statsOpsKpis">
                <div class="admin-metric-cell">
                    <label><?= htmlspecialchars(admin_t('agencies_kpi_parcels', $locale)) ?></label>
                    <strong id="kpiParcels">—</strong>
                </div>
                <div class="admin-metric-cell">
                    <label><?= htmlspecialchars(admin_t('agencies_kpi_missions', $locale)) ?></label>
                    <strong id="kpiMissions">—</strong>
                </div>
                <div class="admin-metric-cell">
                    <label><?= htmlspecialchars(admin_t('agencies_kpi_revenue', $locale)) ?></label>
                    <strong class="is-ok" id="kpiRevenue">—</strong>
                </div>
                <div class="admin-metric-cell">
                    <label><?= htmlspecialchars(admin_t('agencies_kpi_incidents', $locale)) ?></label>
                    <strong class="is-alert" id="kpiIncidents">—</strong>
                </div>
            </section>

            <section class="admin-panel" id="statsBreakdown">
                <header class="admin-panel-head">
                    <h2><?= htmlspecialchars(admin_t('agencies_directory', $locale)) ?></h2>
                </header>
                <div class="admin-parcels-table-wrap" id="statsTableWrap">
                    <div class="admin-parcels-loading">
                        <i class="fa-solid fa-spinner fa-spin"></i>
                        <?= htmlspecialchars(admin_t('agencies_loading', $locale)) ?>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>

<?php agencies_render_script_config($ctx, ['page' => 'stats']); ?>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/theme.js"></script>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/admin.js"></script>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/admin-agencies-stats.js"></script>
</body>
</html>
