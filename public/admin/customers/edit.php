<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = customers_page_init(['customers_edit_title', 'customers_edit_subtitle']);
$locale = $ctx['locale'];
$customerId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$customer = null;
if ($customerId > 0 && $ctx['moduleEnabled']) {
    $customer = (new CustomerService())->findByIdAdmin($customerId);
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale) ?>">
<head>
    <?php customers_render_head($ctx, admin_t('customers_edit_title', $locale)); ?>
</head>
<body>
<div class="admin-shell">
    <?php admin_render_sidebar('customers', $locale, 1); ?>
    <div class="admin-main">
        <?php admin_render_command_bar($ctx['userName'], $locale, $ctx['agencyName'], 1); ?>
        <?php admin_render_customers_subnav('', $locale, $customerId); ?>

        <header class="admin-page-header">
            <div>
                <h1><?= htmlspecialchars(admin_t('customers_edit_title', $locale)) ?></h1>
                <p><?= htmlspecialchars(admin_t('customers_edit_subtitle', $locale)) ?></p>
            </div>
            <div class="admin-parcels-header-actions">
                <a href="customers.php" class="admin-parcels-secondary">
                    <i class="fa-solid fa-arrow-left"></i>
                    <?= htmlspecialchars(admin_t('customers_title', $locale)) ?>
                </a>
                <?php if ($customerId > 0): ?>
                    <a href="profile.php?id=<?= $customerId ?>" class="admin-parcels-secondary">
                        <i class="fa-solid fa-user"></i>
                        <?= htmlspecialchars(admin_t('customers_view_profile', $locale)) ?>
                    </a>
                <?php endif; ?>
            </div>
        </header>

        <div class="admin-content admin-vehicles-content">
            <?php if (!$ctx['moduleEnabled']): ?>
                <div class="admin-parcels-banner is-error" role="status"><?= htmlspecialchars(admin_t('customers_module_off', $locale)) ?></div>
            <?php elseif ($ctx['canManage']): ?>
                <div class="admin-parcels-banner" id="customersBanner" hidden role="status"></div>
                <form id="customerForm" class="admin-drawer-body" style="max-width:720px;">
                    <input type="hidden" name="id" id="customerId" value="<?= $customerId ?>">
                    <p class="admin-drawer-hint"><?= htmlspecialchars(admin_t('customers_form_hint', $locale)) ?></p>
                    <?php if ($customer): ?>
                        <?php customers_render_form_fields($ctx, $locale, $customer); ?>
                    <?php elseif ($customerId > 0): ?>
                        <div class="admin-parcels-empty"><?= htmlspecialchars(admin_t('customers_empty', $locale)) ?></div>
                    <?php else: ?>
                        <div class="admin-parcels-empty"><?= htmlspecialchars(admin_t('customers_select', $locale)) ?></div>
                    <?php endif; ?>
                    <footer class="admin-drawer-foot" style="position:static;padding:1rem 0 0;">
                        <a href="customers.php" class="admin-parcels-secondary"><?= htmlspecialchars(admin_t('cancel', $locale)) ?></a>
                        <button type="submit" class="admin-parcels-primary" id="customerSubmitBtn">
                            <i class="fa-solid fa-check"></i>
                            <?= htmlspecialchars(admin_t('customers_save', $locale)) ?>
                        </button>
                    </footer>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php customers_render_script_config($ctx, [
    'page' => 'edit',
    'saveAction' => 'update',
    'profileAction' => 'profile',
    'initialCustomerId' => $customerId,
]); ?>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/theme.js"></script>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/admin.js"></script>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/admin-customers.js"></script>
</body>
</html>
