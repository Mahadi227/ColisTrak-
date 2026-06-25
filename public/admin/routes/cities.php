<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = routes_page_init(['route_net_cities_title', 'route_net_cities_subtitle']);
$locale = $ctx['locale'];
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale) ?>">
<head>
    <?php routes_render_head($ctx, admin_t('route_net_cities_title', $locale)); ?>
</head>
<body>
<div class="admin-shell">
    <?php admin_render_sidebar('route_network', $locale, 1); ?>
    <div class="admin-main">
        <?php admin_render_command_bar($ctx['userName'], $locale, $ctx['agencyName'], 1); ?>
        <?php admin_render_routes_subnav('cities', $locale); ?>

        <header class="admin-page-header">
            <div>
                <h1><?= htmlspecialchars(admin_t('route_net_cities_title', $locale)) ?></h1>
                <p><?= htmlspecialchars(admin_t('route_net_cities_subtitle', $locale)) ?></p>
            </div>
            <div class="admin-parcels-header-actions">
                <button type="button" class="admin-parcels-secondary" id="routeNetRefreshBtn">
                    <i class="fa-solid fa-rotate"></i>
                    <?= htmlspecialchars(admin_t('route_net_refresh', $locale)) ?>
                </button>
                <?php if ($ctx['canManage']): ?>
                    <button type="button" class="admin-parcels-primary" id="routeNetPrimaryBtn">
                        <i class="fa-solid fa-plus"></i>
                        <?= htmlspecialchars(admin_t('route_net_city_new', $locale)) ?>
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
<div class="admin-drawer" id="cityDrawer" role="dialog" aria-labelledby="cityDrawerTitle" aria-modal="true">
    <div class="admin-drawer-backdrop" data-drawer-close="cityDrawer"></div>
    <aside class="admin-drawer-panel">
        <header class="admin-drawer-head">
            <div>
                <p class="admin-drawer-eyebrow"><?= htmlspecialchars(admin_t('route_net_nav_cities', $locale)) ?></p>
                <h2 id="cityDrawerTitle"><?= htmlspecialchars(admin_t('route_net_city_new', $locale)) ?></h2>
                <p id="cityDrawerSubtitle"><?= htmlspecialchars(admin_t('route_net_city_form_subtitle_new', $locale)) ?></p>
            </div>
            <button type="button" class="admin-drawer-close" data-drawer-close="cityDrawer" aria-label="<?= htmlspecialchars(admin_t('cancel', $locale)) ?>">&times;</button>
        </header>

        <div class="admin-drawer-preview" id="cityPreview">
            <div class="admin-drawer-preview-icon"><i class="fa-solid fa-city"></i></div>
            <div class="admin-drawer-preview-body">
                <strong id="cityPreviewName"><?= htmlspecialchars(admin_t('route_net_city_name', $locale)) ?></strong>
                <span id="cityPreviewMeta">—</span>
            </div>
            <span class="admin-status-pill is-delivered" id="cityPreviewStatus"><?= htmlspecialchars(admin_t('route_net_status_active', $locale)) ?></span>
        </div>

        <form id="cityForm" class="admin-drawer-body">
            <input type="hidden" name="id" id="cityId" value="">
            <p class="admin-drawer-hint"><?= htmlspecialchars(admin_t('route_net_form_hint', $locale)) ?></p>

            <section class="admin-drawer-section">
                <h3><?= htmlspecialchars(admin_t('route_net_form_identity', $locale)) ?></h3>
                <div class="admin-form-grid">
                    <div class="admin-form-group admin-form-span-2">
                        <label for="cityName"><?= htmlspecialchars(admin_t('route_net_city_name', $locale)) ?> *</label>
                        <input type="text" name="name" id="cityName" required>
                    </div>
                    <div class="admin-form-group">
                        <label for="cityCode"><?= htmlspecialchars(admin_t('route_net_city_code', $locale)) ?> *</label>
                        <input type="text" name="code" id="cityCode" required autocomplete="off">
                    </div>
                    <div class="admin-form-group">
                        <label for="cityRegion"><?= htmlspecialchars(admin_t('route_net_city_region', $locale)) ?></label>
                        <input type="text" name="region" id="cityRegion">
                    </div>
                    <div class="admin-form-group">
                        <label for="cityCountry"><?= htmlspecialchars(admin_t('route_net_city_country', $locale)) ?></label>
                        <input type="text" name="country_code" id="cityCountry" value="CI" maxlength="2">
                    </div>
                    <div class="admin-form-group">
                        <label for="cityLat"><?= htmlspecialchars(admin_t('route_net_city_lat', $locale)) ?></label>
                        <input type="number" name="latitude" id="cityLat" step="any">
                    </div>
                    <div class="admin-form-group">
                        <label for="cityLng"><?= htmlspecialchars(admin_t('route_net_city_lng', $locale)) ?></label>
                        <input type="number" name="longitude" id="cityLng" step="any">
                    </div>
                    <div class="admin-form-group admin-form-span-2">
                        <label class="admin-checkbox-label">
                            <input type="checkbox" name="is_active" id="cityActive" value="1" checked>
                            <?= htmlspecialchars(admin_t('route_net_city_active', $locale)) ?>
                        </label>
                    </div>
                </div>
            </section>
        </form>

        <footer class="admin-drawer-foot">
            <button type="button" class="admin-parcels-secondary" data-drawer-close="cityDrawer"><?= htmlspecialchars(admin_t('cancel', $locale)) ?></button>
            <button type="submit" form="cityForm" class="admin-parcels-primary" id="citySubmitBtn">
                <i class="fa-solid fa-check"></i>
                <?= htmlspecialchars(admin_t('route_net_save', $locale)) ?>
            </button>
        </footer>
    </aside>
</div>
<?php endif; ?>

<?php routes_render_script_config($ctx, ['page' => 'cities', 'listAction' => 'cities_list', 'saveAction' => 'city_save']); ?>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/theme.js"></script>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/admin.js"></script>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/admin-routes.js"></script>
</body>
</html>
