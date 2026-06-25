<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$section = $_GET['section'] ?? 'profile';
$section = in_array($section, ['profile', 'history', 'payments', 'statistics', 'loyalty'], true) ? $section : 'profile';
$customerId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$titles = [
    'profile'    => ['customers_profile_title', 'customers_profile_subtitle'],
    'history'    => ['customers_history_title', 'customers_history_subtitle'],
    'payments'   => ['customers_payments_title', 'customers_payments_subtitle'],
    'statistics' => ['customers_stats_title', 'customers_stats_subtitle'],
    'loyalty'    => ['customers_loyalty_title', 'customers_loyalty_subtitle'],
];
$listActions = [
    'profile'    => 'profile',
    'history'    => 'history',
    'payments'   => 'payments',
    'statistics' => 'statistics',
    'loyalty'    => 'loyalty',
];
$subnavKeys = [
    'profile'    => '',
    'history'    => 'history',
    'payments'   => 'payments',
    'statistics' => 'statistics',
    'loyalty'    => 'loyalty',
];

$ctx = customers_page_init($titles[$section]);
$locale = $ctx['locale'];
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale) ?>">
<head>
    <?php customers_render_head($ctx, admin_t($titles[$section][0], $locale)); ?>
</head>
<body>
<div class="admin-shell">
    <?php admin_render_sidebar('customers', $locale, 1); ?>
    <div class="admin-main">
        <?php admin_render_command_bar($ctx['userName'], $locale, $ctx['agencyName'], 1); ?>
        <?php admin_render_customers_subnav($subnavKeys[$section], $locale, $customerId); ?>

        <header class="admin-page-header">
            <div>
                <h1><?= htmlspecialchars(admin_t($titles[$section][0], $locale)) ?></h1>
                <p><?= htmlspecialchars(admin_t($titles[$section][1], $locale)) ?></p>
            </div>
            <div class="admin-parcels-header-actions">
                <div class="admin-form-group" style="margin:0;min-width:220px;">
                    <label class="sr-only" for="profileCustomerSelect"><?= htmlspecialchars(admin_t('customers_select', $locale)) ?></label>
                    <select id="profileCustomerSelect"></select>
                </div>
                <?php if ($customerId > 0 && $ctx['canManage']): ?>
                    <a href="edit.php?id=<?= $customerId ?>" class="admin-parcels-secondary">
                        <i class="fa-solid fa-pen"></i>
                        <?= htmlspecialchars(admin_t('customers_edit', $locale)) ?>
                    </a>
                <?php endif; ?>
                <button type="button" class="admin-parcels-secondary" id="customersRefreshBtn">
                    <i class="fa-solid fa-rotate"></i>
                    <?= htmlspecialchars(admin_t('customers_refresh', $locale)) ?>
                </button>
            </div>
        </header>

        <div class="admin-content admin-vehicles-content">
            <?php if (!$ctx['moduleEnabled']): ?>
                <div class="admin-parcels-banner is-error" role="status"><?= htmlspecialchars(admin_t('customers_module_off', $locale)) ?></div>
            <?php else: ?>
                <div class="admin-parcels-banner" id="customersBanner" hidden role="status"></div>
                <div id="profileContent">
                    <div class="admin-parcels-loading">
                        <i class="fa-solid fa-spinner fa-spin"></i>
                        <?= htmlspecialchars(admin_t('customers_loading', $locale)) ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php customers_render_script_config($ctx, [
    'page' => $section,
    'listAction' => $listActions[$section],
    'profileAction' => 'profile',
    'initialCustomerId' => $customerId,
]); ?>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/theme.js"></script>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/admin.js"></script>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/admin-customers.js"></script>
</body>
</html>
