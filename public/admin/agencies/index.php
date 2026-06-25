<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = agencies_page_init(['agencies_title', 'agencies_subtitle', 'agencies_new']);
$locale = $ctx['locale'];
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale) ?>">
<head>
    <?php agencies_render_head($ctx, admin_t('agencies_title', $locale)); ?>
</head>
<body>
<div class="admin-shell">
    <?php admin_render_sidebar('agencies', $locale, 1); ?>

    <div class="admin-main">
        <?php admin_render_command_bar($ctx['userName'], $locale, $ctx['agencyName']); ?>

        <?php admin_render_agencies_subnav('agencies', $locale, $ctx['canManage']); ?>

        <header class="admin-page-header">
            <div>
                <h1><?= htmlspecialchars(admin_t('agencies_title', $locale)) ?></h1>
                <p><?= htmlspecialchars(admin_t('agencies_subtitle', $locale)) ?></p>
            </div>
            <div class="admin-parcels-header-actions">
                <span class="admin-scope-tag">
                    <i class="fa-solid fa-building"></i>
                    <?= htmlspecialchars($ctx['agencyName'] ?: admin_t('global_scope', $locale)) ?>
                </span>
                <button type="button" class="admin-parcels-secondary" id="agenciesRefreshBtn">
                    <i class="fa-solid fa-rotate"></i>
                    <?= htmlspecialchars(admin_t('agencies_refresh', $locale)) ?>
                </button>
                <?php if ($ctx['canManage']): ?>
                    <a href="create.php" class="admin-parcels-primary">
                        <i class="fa-solid fa-plus"></i>
                        <?= htmlspecialchars(admin_t('agencies_new', $locale)) ?>
                    </a>
                <?php endif; ?>
            </div>
        </header>

        <div class="admin-content admin-agencies-content">
            <section class="admin-metric-strip admin-agencies-network-kpis">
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

            <div class="admin-parcels-banner" id="agenciesBanner" hidden role="status"></div>

            <div class="admin-agencies-grid">
                <aside class="admin-panel admin-agencies-rail">
                    <header class="admin-panel-head">
                        <h2><?= htmlspecialchars(admin_t('agencies_directory', $locale)) ?></h2>
                    </header>
                    <div class="admin-agencies-rail-list" id="agencyList">
                        <div class="admin-parcels-loading">
                            <i class="fa-solid fa-spinner fa-spin"></i>
                            <?= htmlspecialchars(admin_t('agencies_loading', $locale)) ?>
                        </div>
                    </div>
                </aside>

                <section class="admin-panel admin-agencies-detail">
                    <header class="admin-panel-head">
                        <div>
                            <h2 id="detailTitle"><?= htmlspecialchars(admin_t('agencies_detail', $locale)) ?></h2>
                            <p class="admin-parcels-hint" id="detailSubtitle"><?= htmlspecialchars(admin_t('agencies_select', $locale)) ?></p>
                        </div>
                        <div class="admin-agencies-detail-actions" id="detailActions" hidden>
                            <?php if ($ctx['canManage']): ?>
                                <a href="#" class="admin-parcels-secondary admin-agencies-action-edit" id="detailEditLink">
                                    <i class="fa-solid fa-pen"></i>
                                    <?= htmlspecialchars(admin_t('agencies_view_edit', $locale)) ?>
                                </a>
                            <?php endif; ?>
                            <a href="#" class="admin-parcels-secondary admin-agencies-action-employees" id="detailEmployeesLink">
                                <i class="fa-solid fa-users"></i>
                                <?= htmlspecialchars(admin_t('agencies_view_employees', $locale)) ?>
                            </a>
                        </div>
                    </header>

                    <div class="admin-agencies-detail-body" id="detailBody">
                        <div class="admin-agencies-placeholder">
                            <i class="fa-solid fa-hand-pointer" aria-hidden="true"></i>
                            <p><?= htmlspecialchars(admin_t('agencies_select', $locale)) ?></p>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>
</div>

<?php agencies_render_script_config($ctx, ['page' => 'list']); ?>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/theme.js"></script>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/admin.js"></script>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/admin-agencies.js"></script>
</body>
</html>
