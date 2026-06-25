<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = customers_page_init(['customers_title', 'customers_subtitle']);
$locale = $ctx['locale'];
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale) ?>">
<head>
    <?php customers_render_head($ctx, admin_t('customers_title', $locale)); ?>
</head>
<body>
<div class="admin-shell">
    <?php admin_render_sidebar('customers', $locale, 1); ?>
    <div class="admin-main">
        <?php admin_render_command_bar($ctx['userName'], $locale, $ctx['agencyName'], 1); ?>
        <?php admin_render_customers_subnav('', $locale); ?>

        <header class="admin-page-header">
            <div>
                <h1><?= htmlspecialchars(admin_t('customers_title', $locale)) ?></h1>
                <p><?= htmlspecialchars(admin_t('customers_subtitle', $locale)) ?></p>
            </div>
            <div class="admin-parcels-header-actions">
                <input type="search" id="customersSearch" class="admin-parcels-search" placeholder="<?= htmlspecialchars(admin_t('customer_search_ph', $locale)) ?>">
                <button type="button" class="admin-parcels-secondary" id="customersRefreshBtn">
                    <i class="fa-solid fa-rotate"></i>
                    <?= htmlspecialchars(admin_t('customers_refresh', $locale)) ?>
                </button>
                <?php if ($ctx['canManage'] && $ctx['moduleEnabled']): ?>
                    <a href="create.php" class="admin-parcels-primary">
                        <i class="fa-solid fa-plus"></i>
                        <?= htmlspecialchars(admin_t('customers_new', $locale)) ?>
                    </a>
                <?php endif; ?>
            </div>
        </header>

        <div class="admin-content admin-vehicles-content">
            <?php if (!$ctx['moduleEnabled']): ?>
                <div class="admin-parcels-banner is-error" role="status"><?= htmlspecialchars(admin_t('customers_module_off', $locale)) ?></div>
            <?php else: ?>
                <section class="admin-metric-strip" id="customersKpis"></section>
                <div class="admin-parcels-banner" id="customersBanner" hidden role="status"></div>
                <div class="admin-parcels-table-wrap" id="customersTableWrap">
                    <div class="admin-parcels-loading">
                        <i class="fa-solid fa-spinner fa-spin"></i>
                        <?= htmlspecialchars(admin_t('customers_loading', $locale)) ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php customers_render_script_config($ctx, ['page' => 'customers', 'listAction' => 'list']); ?>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/theme.js"></script>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/admin.js"></script>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/admin-customers.js"></script>
</body>
</html>
