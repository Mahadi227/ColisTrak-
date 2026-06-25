<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = routes_page_init(['route_net_title', 'route_net_subtitle']);
$locale = $ctx['locale'];
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale) ?>">
<head>
    <?php routes_render_head($ctx, admin_t('route_net_title', $locale)); ?>
</head>
<body>
<div class="admin-shell">
    <?php admin_render_sidebar('route_network', $locale, 1); ?>
    <div class="admin-main">
        <?php admin_render_command_bar($ctx['userName'], $locale, $ctx['agencyName'], 1); ?>
        <?php admin_render_routes_subnav('routes', $locale); ?>

        <header class="admin-page-header">
            <div>
                <h1><?= htmlspecialchars(admin_t('route_net_title', $locale)) ?></h1>
                <p><?= htmlspecialchars(admin_t('route_net_subtitle', $locale)) ?></p>
            </div>
            <div class="admin-parcels-header-actions">
                <button type="button" class="admin-parcels-secondary" id="routeNetRefreshBtn">
                    <i class="fa-solid fa-rotate"></i>
                    <?= htmlspecialchars(admin_t('route_net_refresh', $locale)) ?>
                </button>
                <?php if ($ctx['canManage']): ?>
                    <button type="button" class="admin-parcels-primary" id="routeNetPrimaryBtn">
                        <i class="fa-solid fa-plus"></i>
                        <?= htmlspecialchars(admin_t('route_net_new', $locale)) ?>
                    </button>
                <?php endif; ?>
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
<div class="admin-drawer" id="routeDrawer" role="dialog" aria-labelledby="routeDrawerTitle" aria-modal="true">
    <div class="admin-drawer-backdrop" data-drawer-close="routeDrawer"></div>
    <aside class="admin-drawer-panel">
        <header class="admin-drawer-head">
            <div>
                <p class="admin-drawer-eyebrow"><?= htmlspecialchars(admin_t('route_net_nav_routes', $locale)) ?></p>
                <h2 id="routeDrawerTitle"><?= htmlspecialchars(admin_t('route_net_new', $locale)) ?></h2>
                <p id="routeDrawerSubtitle"><?= htmlspecialchars(admin_t('route_net_form_subtitle_new', $locale)) ?></p>
            </div>
            <button type="button" class="admin-drawer-close" data-drawer-close="routeDrawer" aria-label="<?= htmlspecialchars(admin_t('cancel', $locale)) ?>">&times;</button>
        </header>

        <div class="admin-drawer-preview" id="routePreview">
            <div class="admin-drawer-preview-icon"><i class="fa-solid fa-route"></i></div>
            <div class="admin-drawer-preview-body">
                <strong id="routePreviewCode"><?= htmlspecialchars(admin_t('route_net_route_code', $locale)) ?></strong>
                <span id="routePreviewMeta">—</span>
            </div>
            <span class="admin-status-pill is-delivered" id="routePreviewStatus"><?= htmlspecialchars(admin_route_status_label('active', $locale)) ?></span>
        </div>

        <form id="routeForm" class="admin-drawer-body">
            <input type="hidden" name="id" id="routeId" value="">
            <p class="admin-drawer-hint"><?= htmlspecialchars(admin_t('route_net_form_hint', $locale)) ?></p>

            <section class="admin-drawer-section">
                <h3><?= htmlspecialchars(admin_t('route_net_form_identity', $locale)) ?></h3>
                <div class="admin-form-grid">
                    <div class="admin-form-group">
                        <label for="routeCode"><?= htmlspecialchars(admin_t('route_net_route_code', $locale)) ?> *</label>
                        <input type="text" name="route_code" id="routeCode" required autocomplete="off">
                    </div>
                    <div class="admin-form-group">
                        <label for="routeName"><?= htmlspecialchars(admin_t('route_net_route_name', $locale)) ?> *</label>
                        <input type="text" name="name" id="routeName" required>
                    </div>
                    <div class="admin-form-group">
                        <label for="routeStatus"><?= htmlspecialchars(admin_t('route_net_status', $locale)) ?></label>
                        <select name="status" id="routeStatus">
                            <?php foreach (admin_route_statuses() as $status): ?>
                                <option value="<?= htmlspecialchars($status) ?>"><?= htmlspecialchars(admin_route_status_label($status, $locale)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </section>

            <section class="admin-drawer-section">
                <h3><?= htmlspecialchars(admin_t('route_net_form_cities', $locale)) ?></h3>
                <div class="admin-form-grid">
                    <div class="admin-form-group">
                        <label for="routeOrigin"><?= htmlspecialchars(admin_t('route_net_origin', $locale)) ?> *</label>
                        <select name="origin_city_id" id="routeOrigin" required></select>
                    </div>
                    <div class="admin-form-group">
                        <label for="routeDestination"><?= htmlspecialchars(admin_t('route_net_destination', $locale)) ?> *</label>
                        <select name="destination_city_id" id="routeDestination" required></select>
                    </div>
                </div>
            </section>

            <section class="admin-drawer-section">
                <h3><?= htmlspecialchars(admin_t('route_net_form_metrics', $locale)) ?></h3>
                <div class="admin-form-grid">
                    <div class="admin-form-group">
                        <label for="routeDistance"><?= htmlspecialchars(admin_t('route_net_distance_km', $locale)) ?></label>
                        <input type="number" name="distance_km" id="routeDistance" min="0" step="0.1">
                    </div>
                    <div class="admin-form-group">
                        <label for="routeDuration"><?= htmlspecialchars(admin_t('route_net_duration_min', $locale)) ?></label>
                        <input type="number" name="duration_min" id="routeDuration" min="0" step="1">
                    </div>
                    <div class="admin-form-group admin-form-span-2">
                        <label for="routeRoadType"><?= htmlspecialchars(admin_t('route_net_road_type', $locale)) ?></label>
                        <select name="road_type" id="routeRoadType">
                            <?php foreach (admin_route_road_types() as $type): ?>
                                <option value="<?= htmlspecialchars($type) ?>"><?= htmlspecialchars(admin_route_road_type_label($type, $locale)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="admin-form-group admin-form-span-2">
                        <label for="routeNotes"><?= htmlspecialchars(admin_t('route_net_notes', $locale)) ?></label>
                        <textarea name="notes" id="routeNotes" rows="2"></textarea>
                    </div>
                </div>
            </section>
        </form>

        <footer class="admin-drawer-foot">
            <button type="button" class="admin-parcels-secondary" data-drawer-close="routeDrawer"><?= htmlspecialchars(admin_t('cancel', $locale)) ?></button>
            <button type="submit" form="routeForm" class="admin-parcels-primary" id="routeSubmitBtn">
                <i class="fa-solid fa-check"></i>
                <?= htmlspecialchars(admin_t('route_net_save', $locale)) ?>
            </button>
        </footer>
    </aside>
</div>
<?php endif; ?>

<?php routes_render_script_config($ctx, ['page' => 'routes', 'listAction' => 'routes_list', 'saveAction' => 'route_save']); ?>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/theme.js"></script>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/admin.js"></script>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/admin-routes.js"></script>
</body>
</html>
