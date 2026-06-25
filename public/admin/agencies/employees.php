<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = agencies_page_init(['agencies_employees_subtitle', 'agencies_nav_employees']);
$locale = $ctx['locale'];
$initialAgencyId = isset($_GET['agency_id']) ? (int) $_GET['agency_id'] : 0;
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale) ?>">
<head>
    <?php agencies_render_head($ctx, admin_t('agencies_nav_employees', $locale)); ?>
</head>
<body>
<div class="admin-shell">
    <?php admin_render_sidebar('agencies_employees', $locale, 1); ?>

    <div class="admin-main">
        <?php admin_render_command_bar($ctx['userName'], $locale, $ctx['agencyName']); ?>
        <?php admin_render_agencies_subnav('employees', $locale, $ctx['canManage']); ?>

        <header class="admin-page-header">
            <div>
                <h1><?= htmlspecialchars(admin_t('agencies_nav_employees', $locale)) ?></h1>
                <p><?= htmlspecialchars(admin_t('agencies_employees_subtitle', $locale)) ?></p>
            </div>
            <div class="admin-parcels-header-actions">
                <button type="button" class="admin-parcels-secondary" id="employeesRefreshBtn">
                    <i class="fa-solid fa-rotate"></i>
                    <?= htmlspecialchars(admin_t('agencies_refresh', $locale)) ?>
                </button>
            </div>
        </header>

        <div class="admin-content">
            <div class="admin-parcels-banner" id="agenciesBanner" hidden role="status"></div>

            <section class="admin-panel admin-agencies-employees-panel">
                <header class="admin-panel-head admin-agencies-employees-head">
                    <div class="admin-form-group admin-agencies-employees-filter">
                        <label for="employeesAgencyFilter"><?= htmlspecialchars(admin_t('agencies_directory', $locale)) ?></label>
                        <select id="employeesAgencyFilter" class="admin-parcels-select">
                            <option value=""><?= htmlspecialchars(admin_t('agencies_loading', $locale)) ?></option>
                        </select>
                    </div>
                    <?php if ($ctx['canManage']): ?>
                        <div class="admin-agencies-assign" id="employeesAssignBlock" hidden>
                            <select id="assignUserSelect" class="admin-parcels-select">
                                <option value=""><?= htmlspecialchars(admin_t('agencies_assign_ph', $locale)) ?></option>
                            </select>
                            <button type="button" class="admin-parcels-primary" id="assignEmployeeBtn">
                                <i class="fa-solid fa-link"></i>
                                <?= htmlspecialchars(admin_t('agencies_assign', $locale)) ?>
                            </button>
                        </div>
                    <?php endif; ?>
                </header>

                <div class="admin-parcels-table-wrap" id="employeesTableWrap">
                    <div class="admin-parcels-loading">
                        <i class="fa-solid fa-spinner fa-spin"></i>
                        <?= htmlspecialchars(admin_t('agencies_loading', $locale)) ?>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>

<?php agencies_render_script_config($ctx, ['page' => 'employees', 'initialAgencyId' => $initialAgencyId]); ?>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/theme.js"></script>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/admin.js"></script>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/admin-agencies-employees.js"></script>
</body>
</html>
