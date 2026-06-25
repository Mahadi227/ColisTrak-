<?php

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = agencies_page_init(['agencies_edit', 'agencies_edit_subtitle']);
$locale = $ctx['locale'];
$agencyId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if (!$ctx['canManage'] || $agencyId <= 0) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale) ?>">
<head>
    <?php agencies_render_head($ctx, admin_t('agencies_edit', $locale)); ?>
</head>
<body>
<div class="admin-shell">
    <?php admin_render_sidebar('agencies_edit', $locale, 1); ?>

    <div class="admin-main">
        <?php admin_render_command_bar($ctx['userName'], $locale, $ctx['agencyName']); ?>
        <?php admin_render_agencies_subnav('agencies', $locale, $ctx['canManage']); ?>

        <header class="admin-page-header">
            <div>
                <h1><?= htmlspecialchars(admin_t('agencies_edit', $locale)) ?></h1>
                <p><?= htmlspecialchars(admin_t('agencies_edit_subtitle', $locale)) ?></p>
            </div>
            <div class="admin-parcels-header-actions">
                <a href="index.php" class="admin-parcels-secondary">
                    <i class="fa-solid fa-arrow-left"></i>
                    <?= htmlspecialchars(admin_t('agencies_back', $locale)) ?>
                </a>
            </div>
        </header>

        <div class="admin-content">
            <div class="admin-parcels-banner" id="agenciesBanner" hidden role="status"></div>

            <section class="admin-panel admin-agencies-form-panel">
                <div class="admin-parcels-loading" id="editLoading">
                    <i class="fa-solid fa-spinner fa-spin"></i>
                    <?= htmlspecialchars(admin_t('agencies_loading', $locale)) ?>
                </div>
                <form id="editAgencyForm" class="admin-agencies-form" hidden>
                    <input type="hidden" name="id" id="agencyId" value="<?= $agencyId ?>">
                    <div class="admin-form-grid">
                        <div class="admin-form-group admin-form-span-2">
                            <label for="agencyName"><?= htmlspecialchars(admin_t('agencies_name', $locale)) ?></label>
                            <input type="text" id="agencyName" name="name" class="admin-parcels-select" required>
                        </div>
                        <div class="admin-form-group">
                            <label for="agencyType"><?= htmlspecialchars(admin_t('agencies_type', $locale)) ?></label>
                            <select id="agencyType" name="type" class="admin-parcels-select" required>
                                <?php foreach (admin_agency_types() as $type): ?>
                                    <option value="<?= htmlspecialchars($type) ?>"><?= htmlspecialchars(admin_agency_type_label($type, $locale)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="admin-form-group" id="parentGroup" hidden>
                            <label for="parentAgency"><?= htmlspecialchars(admin_t('agencies_parent', $locale)) ?></label>
                            <select id="parentAgency" name="parent_agency_id" class="admin-parcels-select">
                                <option value=""><?= htmlspecialchars(admin_t('agencies_parent_ph', $locale)) ?></option>
                            </select>
                        </div>
                        <div class="admin-form-group">
                            <label for="agencyCode"><?= htmlspecialchars(admin_t('agencies_code', $locale)) ?></label>
                            <input type="text" id="agencyCode" class="admin-parcels-select" readonly disabled>
                        </div>
                        <div class="admin-form-group">
                            <label for="agencyCity"><?= htmlspecialchars(admin_t('agencies_city', $locale)) ?></label>
                            <input type="text" id="agencyCity" name="city" class="admin-parcels-select" required>
                        </div>
                        <div class="admin-form-group admin-form-span-2">
                            <label for="agencyAddress"><?= htmlspecialchars(admin_t('agencies_address', $locale)) ?></label>
                            <input type="text" id="agencyAddress" name="address" class="admin-parcels-select">
                        </div>
                        <div class="admin-form-group">
                            <label for="agencyPhone"><?= htmlspecialchars(admin_t('agencies_phone', $locale)) ?></label>
                            <input type="text" id="agencyPhone" name="phone" class="admin-parcels-select">
                        </div>
                        <div class="admin-form-group">
                            <label for="agencyEmail"><?= htmlspecialchars(admin_t('agencies_email', $locale)) ?></label>
                            <input type="email" id="agencyEmail" name="email" class="admin-parcels-select">
                        </div>
                    </div>
                    <footer class="admin-agencies-form-foot">
                        <a href="index.php" class="admin-parcels-secondary"><?= htmlspecialchars(admin_t('cancel', $locale)) ?></a>
                        <button type="submit" class="admin-parcels-primary" id="editAgencyBtn">
                            <?= htmlspecialchars(admin_t('agencies_save', $locale)) ?>
                        </button>
                    </footer>
                </form>
            </section>
        </div>
    </div>
</div>

<?php agencies_render_script_config($ctx, ['page' => 'edit', 'agencyId' => $agencyId]); ?>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/theme.js"></script>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/admin.js"></script>
<script src="<?= htmlspecialchars($ctx['assetsPrefix']) ?>js/admin-agencies-form.js"></script>
</body>
</html>
