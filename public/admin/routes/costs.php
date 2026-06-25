<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = routes_page_init(['route_net_costs_title', 'route_net_costs_subtitle']);
$locale = $ctx['locale'];
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale) ?>">
<head>
    <?php routes_render_head($ctx, admin_t('route_net_costs_title', $locale)); ?>
</head>
<body>
<div class="admin-shell">
    <?php admin_render_sidebar('route_network', $locale, 1); ?>
    <div class="admin-main">
        <?php admin_render_command_bar($ctx['userName'], $locale, $ctx['agencyName'], 1); ?>
        <?php admin_render_routes_subnav('costs', $locale); ?>

        <header class="admin-page-header">
            <div>
                <h1><?= htmlspecialchars(admin_t('route_net_costs_title', $locale)) ?></h1>
                <p><?= htmlspecialchars(admin_t('route_net_costs_subtitle', $locale)) ?></p>
            </div>
            <div class="admin-parcels-header-actions">
                <button type="button" class="admin-parcels-secondary" id="routeNetRefreshBtn">
                    <i class="fa-solid fa-rotate"></i>
                    <?= htmlspecialchars(admin_t('route_net_refresh', $locale)) ?>
                </button>
                <?php if ($ctx['canManage']): ?>
                    <button type="button" class="admin-parcels-primary" id="routeNetPrimaryBtn">
                        <i class="fa-solid fa-plus"></i>
                        <?= htmlspecialchars(admin_t('route_net_cost_new', $locale)) ?>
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
<div class="admin-drawer" id="costDrawer" role="dialog" aria-labelledby="costDrawerTitle" aria-modal="true">
    <div class="admin-drawer-backdrop" data-drawer-close="costDrawer"></div>
    <aside class="admin-drawer-panel">
        <header class="admin-drawer-head">
            <div>
                <p class="admin-drawer-eyebrow"><?= htmlspecialchars(admin_t('route_net_nav_costs', $locale)) ?></p>
                <h2 id="costDrawerTitle"><?= htmlspecialchars(admin_t('route_net_cost_new', $locale)) ?></h2>
                <p id="costDrawerSubtitle"><?= htmlspecialchars(admin_t('route_net_cost_form_subtitle_new', $locale)) ?></p>
            </div>
            <button type="button" class="admin-drawer-close" data-drawer-close="costDrawer" aria-label="<?= htmlspecialchars(admin_t('cancel', $locale)) ?>">&times;</button>
        </header>

        <div class="admin-drawer-preview" id="costPreview">
            <div class="admin-drawer-preview-icon"><i class="fa-solid fa-coins"></i></div>
            <div class="admin-drawer-preview-body">
                <strong id="costPreviewLabel"><?= htmlspecialchars(admin_t('route_net_cost_label', $locale)) ?></strong>
                <span id="costPreviewMeta">—</span>
            </div>
            <span class="admin-status-pill is-delivered" id="costPreviewAmount">—</span>
        </div>

        <form id="costForm" class="admin-drawer-body">
            <input type="hidden" name="id" id="costId" value="">
            <p class="admin-drawer-hint"><?= htmlspecialchars(admin_t('route_net_form_hint', $locale)) ?></p>

            <section class="admin-drawer-section">
                <h3><?= htmlspecialchars(admin_t('route_net_form_identity', $locale)) ?></h3>
                <div class="admin-form-grid">
                    <div class="admin-form-group admin-form-span-2">
                        <label for="costRoute"><?= htmlspecialchars(admin_t('route_net_cost_route', $locale)) ?> *</label>
                        <select name="route_id" id="costRoute" required></select>
                    </div>
                    <div class="admin-form-group">
                        <label for="costType"><?= htmlspecialchars(admin_t('route_net_cost_type', $locale)) ?></label>
                        <select name="cost_type" id="costType">
                            <?php foreach (admin_route_cost_types() as $type): ?>
                                <option value="<?= htmlspecialchars($type) ?>"><?= htmlspecialchars(admin_route_cost_type_label($type, $locale)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="admin-form-group">
                        <label for="costLabel"><?= htmlspecialchars(admin_t('route_net_cost_label', $locale)) ?> *</label>
                        <input type="text" name="label" id="costLabel" required>
                    </div>
                    <div class="admin-form-group">
                        <label for="costAmount"><?= htmlspecialchars(admin_t('route_net_cost_amount', $locale)) ?> *</label>
                        <input type="number" name="amount" id="costAmount" min="0" step="0.01" required>
                    </div>
                    <div class="admin-form-group">
                        <label for="costCurrency"><?= htmlspecialchars(admin_t('route_net_cost_currency', $locale)) ?></label>
                        <input type="text" name="currency_code" id="costCurrency" value="XOF" maxlength="3">
                    </div>
                    <div class="admin-form-group admin-form-span-2">
                        <label for="costNotes"><?= htmlspecialchars(admin_t('route_net_notes', $locale)) ?></label>
                        <textarea name="notes" id="costNotes" rows="2"></textarea>
                    </div>
                </div>
            </section>
        </form>

        <footer class="admin-drawer-foot">
            <button type="button" class="admin-parcels-secondary" data-drawer-close="costDrawer"><?= htmlspecialchars(admin_t('cancel', $locale)) ?></button>
            <button type="submit" form="costForm" class="admin-parcels-primary" id="costSubmitBtn">
                <i class="fa-solid fa-check"></i>
                <?= htmlspecialchars(admin_t('route_net_save', $locale)) ?>
            </button>
        </footer>
    </aside>
</div>
<?php endif; ?>

<?php routes_render_script_config($ctx, ['page' => 'costs', 'listAction' => 'costs_list', 'saveAction' => 'cost_save']); ?>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/theme.js"></script>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/admin.js"></script>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/admin-routes.js"></script>
</body>
</html>
