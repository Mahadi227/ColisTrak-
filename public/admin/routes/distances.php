<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = routes_page_init(['route_net_distances_title', 'route_net_distances_subtitle']);
$locale = $ctx['locale'];
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale) ?>">
<head>
    <?php routes_render_head($ctx, admin_t('route_net_distances_title', $locale)); ?>
</head>
<body>
<div class="admin-shell">
    <?php admin_render_sidebar('route_network', $locale, 1); ?>
    <div class="admin-main">
        <?php admin_render_command_bar($ctx['userName'], $locale, $ctx['agencyName'], 1); ?>
        <?php admin_render_routes_subnav('distances', $locale); ?>

        <header class="admin-page-header">
            <div>
                <h1><?= htmlspecialchars(admin_t('route_net_distances_title', $locale)) ?></h1>
                <p><?= htmlspecialchars(admin_t('route_net_distances_subtitle', $locale)) ?></p>
            </div>
            <div class="admin-parcels-header-actions">
                <button type="button" class="admin-parcels-secondary" id="routeNetRefreshBtn">
                    <i class="fa-solid fa-rotate"></i>
                    <?= htmlspecialchars(admin_t('route_net_refresh', $locale)) ?>
                </button>
            </div>
        </header>

        <div class="admin-content admin-vehicles-content">
            <section class="admin-metric-strip" id="routeNetKpis"></section>
            <div class="admin-parcels-banner" id="routeNetBanner" hidden role="status"></div>
            <div class="admin-parcels-table-wrap" id="routeNetTableWrap">
                <div class="admin-parcels-loading">
                    <i class="fa-solid fa-spinner fa-spin"></i>
                    <?= htmlspecialchars(admin_t('route_net_loading', $locale)) ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($ctx['canManage']): ?>
<div class="admin-drawer" id="distanceDrawer" role="dialog" aria-labelledby="distanceDrawerTitle" aria-modal="true">
    <div class="admin-drawer-backdrop" data-drawer-close="distanceDrawer"></div>
    <aside class="admin-drawer-panel">
        <header class="admin-drawer-head">
            <div>
                <p class="admin-drawer-eyebrow"><?= htmlspecialchars(admin_t('route_net_nav_distances', $locale)) ?></p>
                <h2 id="distanceDrawerTitle"><?= htmlspecialchars(admin_t('route_net_distance_edit', $locale)) ?></h2>
                <p id="distanceDrawerSubtitle"><?= htmlspecialchars(admin_t('route_net_distance_form_subtitle', $locale)) ?></p>
            </div>
            <button type="button" class="admin-drawer-close" data-drawer-close="distanceDrawer" aria-label="<?= htmlspecialchars(admin_t('cancel', $locale)) ?>">&times;</button>
        </header>

        <div class="admin-drawer-preview" id="distancePreview">
            <div class="admin-drawer-preview-icon"><i class="fa-solid fa-ruler"></i></div>
            <div class="admin-drawer-preview-body">
                <strong id="distancePreviewCode">—</strong>
                <span id="distancePreviewMeta">—</span>
            </div>
            <span class="admin-status-pill is-delivered" id="distancePreviewKm">—</span>
        </div>

        <form id="distanceForm" class="admin-drawer-body">
            <input type="hidden" name="id" id="distanceId" value="">
            <p class="admin-drawer-hint"><?= htmlspecialchars(admin_t('route_net_form_hint', $locale)) ?></p>

            <section class="admin-drawer-section">
                <h3><?= htmlspecialchars(admin_t('route_net_form_metrics', $locale)) ?></h3>
                <div class="admin-form-grid">
                    <div class="admin-form-group admin-form-span-2">
                        <label><?= htmlspecialchars(admin_t('route_net_col_route', $locale)) ?></label>
                        <input type="text" id="distanceRouteLabel" readonly disabled>
                    </div>
                    <div class="admin-form-group">
                        <label for="distanceKm"><?= htmlspecialchars(admin_t('route_net_distance_km', $locale)) ?> *</label>
                        <input type="number" name="distance_km" id="distanceKm" min="0" step="0.1" required>
                    </div>
                    <div class="admin-form-group">
                        <label for="distanceMin"><?= htmlspecialchars(admin_t('route_net_duration_min', $locale)) ?></label>
                        <input type="number" name="duration_min" id="distanceMin" min="0" step="1">
                    </div>
                    <div class="admin-form-group admin-form-span-2">
                        <label for="distanceRoadType"><?= htmlspecialchars(admin_t('route_net_road_type', $locale)) ?></label>
                        <select name="road_type" id="distanceRoadType">
                            <?php foreach (admin_route_road_types() as $type): ?>
                                <option value="<?= htmlspecialchars($type) ?>"><?= htmlspecialchars(admin_route_road_type_label($type, $locale)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </section>
        </form>

        <footer class="admin-drawer-foot">
            <button type="button" class="admin-parcels-secondary" data-drawer-close="distanceDrawer"><?= htmlspecialchars(admin_t('cancel', $locale)) ?></button>
            <button type="submit" form="distanceForm" class="admin-parcels-primary" id="distanceSubmitBtn">
                <i class="fa-solid fa-check"></i>
                <?= htmlspecialchars(admin_t('route_net_save', $locale)) ?>
            </button>
        </footer>
    </aside>
</div>
<?php endif; ?>

<?php routes_render_script_config($ctx, ['page' => 'distances', 'listAction' => 'distances_list', 'saveAction' => 'distance_save']); ?>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/theme.js"></script>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/admin.js"></script>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/admin-routes.js"></script>
</body>
</html>
