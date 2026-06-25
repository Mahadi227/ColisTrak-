<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/Core/Auth.php';
require_once __DIR__ . '/../includes/admin_layout.php';

$auth = new Auth();
$auth->requireLogin();

$locale = admin_locale();
$db = Database::connect();
$scope = admin_agency_scope();

$userName = $_SESSION['name'] ?? 'User';
$agencyName = null;

if ($scope['agency_id']) {
    $stmtAg = $db->prepare('SELECT name FROM agencies WHERE id = ? LIMIT 1');
    $stmtAg->execute([$scope['agency_id']]);
    $agencyName = $stmtAg->fetchColumn() ?: null;
}

$agencies = $db->query('SELECT id, name FROM agencies ORDER BY name')->fetchAll() ?: [];
$customersEnabled = admin_customers_enabled($db);
$initialQuery = trim((string) ($_GET['q'] ?? ''));
$initialStatus = trim((string) ($_GET['status'] ?? ''));

$legacyClients = [];
if (!$customersEnabled) {
    $legacyClients = $db->query("
        SELECT u.id, u.first_name, u.last_name
        FROM users u
        JOIN roles r ON u.role_id = r.id
        WHERE r.name IN ('client', 'customer')
        ORDER BY u.first_name, u.last_name
        LIMIT 200
    ")->fetchAll() ?: [];

    if (!$legacyClients) {
        $legacyClients = $db->query('SELECT id, first_name, last_name FROM users ORDER BY first_name LIMIT 50')->fetchAll() ?: [];
    }
}

$statusLabels = [];
foreach (admin_parcel_statuses() as $status) {
    $statusLabels[$status] = admin_status_label($status, $locale);
}

$labels = [];
foreach ([
    'parcels_results', 'parcels_loading', 'parcels_empty', 'parcels_view',
    'parcels_create_submit', 'parcels_processing', 'parcels_error',
    'parcels_upload_fail', 'parcels_update_fail',
    'parcels_create_subtitle', 'parcels_form_sender', 'parcels_form_receiver',
    'parcels_form_routing', 'parcels_form_package',     'parcels_form_hint', 'parcels_sender_client',
    'customer_search_ph', 'customer_selected', 'customer_change', 'customer_new_toggle',
    'customer_individual', 'customer_company', 'customer_required', 'customer_no_results',
    'customer_type', 'customer_full_name', 'customer_phone', 'customers_view_profile',
    'customer_individual', 'customer_company',
    'parcels_receiver_name', 'parcels_weight', 'parcels_origin', 'parcels_destination', 'cancel',
] as $key) {
    $labels[$key] = admin_t($key, $locale);
}

$customersProfileUrl = Auth::url('admin/customers/profile.php');

$defaultAgencyId = $scope['agency_id'] ?? ($agencies[0]['id'] ?? null);
$colspan = $customersEnabled ? 8 : 7;
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale) ?>">
<head>
    <?php admin_render_head(admin_t('parcels_title', $locale), $locale); ?>
</head>
<body>
<div class="admin-shell">
    <?php admin_render_sidebar('parcels', $locale); ?>

    <div class="admin-main">
        <?php admin_render_command_bar($userName, $locale, $agencyName); ?>

        <header class="admin-page-header">
            <div>
                <h1><?= htmlspecialchars(admin_t('parcels_title', $locale)) ?></h1>
                <p><?= htmlspecialchars(admin_t('parcels_subtitle', $locale)) ?></p>
            </div>
            <div class="admin-parcels-header-actions">
                <span class="admin-scope-tag">
                    <i class="fa-solid fa-building"></i>
                    <?= htmlspecialchars($agencyName ?: admin_t('global_scope', $locale)) ?>
                </span>
                <button type="button" class="admin-parcels-primary" id="openCreateParcelBtn">
                    <i class="fa-solid fa-plus"></i>
                    <?= htmlspecialchars(admin_t('parcels_new', $locale)) ?>
                </button>
            </div>
        </header>

        <?php if (!$customersEnabled): ?>
            <div class="admin-parcels-banner">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <?= htmlspecialchars(admin_t('customer_module_off', $locale)) ?>
            </div>
        <?php endif; ?>

        <div class="admin-content admin-parcels-content">
            <div class="admin-parcels-banner" id="parcelsBanner" hidden role="status"></div>
            <section class="admin-parcels-toolbar">
                <div class="admin-parcels-toolbar-left">
                    <div class="admin-parcels-search">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="search" id="parcelSearchInput" value="<?= htmlspecialchars($initialQuery) ?>" placeholder="<?= htmlspecialchars(admin_t('search_ph', $locale)) ?>">
                    </div>
                    <select id="parcelStatusFilter" class="admin-parcels-select" aria-label="<?= htmlspecialchars(admin_t('parcels_filter_status', $locale)) ?>">
                        <option value=""><?= htmlspecialchars(admin_t('parcels_filter_all', $locale)) ?></option>
                        <?php foreach (admin_parcel_statuses() as $status): ?>
                            <option value="<?= htmlspecialchars($status) ?>" <?= $initialStatus === $status ? 'selected' : '' ?>>
                                <?= htmlspecialchars(admin_status_label($status, $locale)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="button" class="admin-parcels-secondary" id="parcelRefreshBtn">
                        <i class="fa-solid fa-rotate"></i>
                        <?= htmlspecialchars(admin_t('parcels_refresh', $locale)) ?>
                    </button>
                </div>
                <span class="admin-parcels-count" id="parcelResultCount">—</span>
            </section>

            <section class="admin-parcels-table-wrap">
                <table class="admin-activity-table admin-parcels-table">
                    <thead>
                        <tr>
                            <th><?= htmlspecialchars(admin_t('col_tracking', $locale)) ?></th>
                            <?php if ($customersEnabled): ?>
                                <th><?= htmlspecialchars(admin_t('parcels_col_sender', $locale)) ?></th>
                            <?php endif; ?>
                            <th><?= htmlspecialchars(admin_t('parcels_col_receiver', $locale)) ?></th>
                            <th><?= htmlspecialchars(admin_t('parcels_col_route', $locale)) ?></th>
                            <th><?= htmlspecialchars(admin_t('parcels_col_weight', $locale)) ?></th>
                            <th><?= htmlspecialchars(admin_t('col_status', $locale)) ?></th>
                            <th><?= htmlspecialchars(admin_t('parcels_col_created', $locale)) ?></th>
                            <th><?= htmlspecialchars(admin_t('parcels_col_actions', $locale)) ?></th>
                        </tr>
                    </thead>
                    <tbody id="parcelTableBody">
                        <tr>
                            <td colspan="<?= $colspan ?>" class="admin-parcels-loading">
                                <i class="fa-solid fa-spinner fa-spin"></i>
                                <?= htmlspecialchars(admin_t('parcels_loading', $locale)) ?>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </section>
        </div>
    </div>
</div>

<!-- Create drawer -->
<div class="admin-drawer" id="parcelCreateDrawer" role="dialog" aria-labelledby="parcelCreateTitle" aria-modal="true">
    <div class="admin-drawer-backdrop" data-drawer-close="parcelCreateDrawer"></div>
    <aside class="admin-drawer-panel admin-drawer-panel-wide">
        <header class="admin-drawer-head">
            <div>
                <p class="admin-drawer-eyebrow"><?= htmlspecialchars(admin_t('parcels_new', $locale)) ?></p>
                <h2 id="parcelCreateTitle"><?= htmlspecialchars(admin_t('parcels_create', $locale)) ?></h2>
                <p><?= htmlspecialchars(admin_t('parcels_create_subtitle', $locale)) ?></p>
            </div>
            <button type="button" class="admin-drawer-close" data-drawer-close="parcelCreateDrawer" aria-label="<?= htmlspecialchars(admin_t('cancel', $locale)) ?>">&times;</button>
        </header>

        <div class="admin-drawer-preview" id="parcelPreview">
            <div class="admin-drawer-preview-icon" id="parcelPreviewIcon"><i class="fa-solid fa-box"></i></div>
            <div class="admin-drawer-preview-body">
                <strong id="parcelPreviewSender"><?= htmlspecialchars(admin_t('parcels_sender_client', $locale)) ?></strong>
                <span id="parcelPreviewMeta"><?= htmlspecialchars(admin_t('parcels_form_hint', $locale)) ?></span>
                <span id="parcelPreviewRoute">—</span>
            </div>
            <span class="admin-status-pill is-transit" id="parcelPreviewStatus">—</span>
        </div>

        <form id="createParcelForm" class="admin-drawer-body" enctype="multipart/form-data">
            <input type="hidden" name="sender_customer_id" id="sender_customer_id" value="">
            <p class="admin-drawer-hint"><?= htmlspecialchars(admin_t('parcels_form_hint', $locale)) ?></p>

            <?php if ($customersEnabled): ?>
                <section class="admin-drawer-section">
                    <h3><?= htmlspecialchars(admin_t('parcels_form_sender', $locale)) ?></h3>
                    <div class="admin-customer-panel" id="customerSearchPanel">
                        <div class="admin-customer-panel-head">
                            <span class="admin-drawer-eyebrow"><?= htmlspecialchars(admin_t('customer_selected', $locale)) ?></span>
                            <button type="button" class="admin-parcels-secondary admin-customer-new-btn" id="toggleNewCustomerBtn">
                                <i class="fa-solid fa-user-plus"></i>
                                <?= htmlspecialchars(admin_t('customer_new_toggle', $locale)) ?>
                            </button>
                        </div>
                        <div class="admin-customer-search-wrap">
                            <i class="fa-solid fa-magnifying-glass"></i>
                            <input type="search" id="customerSearchInput" autocomplete="off" placeholder="<?= htmlspecialchars(admin_t('customer_search_ph', $locale)) ?>">
                        </div>
                        <div class="admin-customer-results" id="customerResults" hidden></div>
                        <div class="admin-customer-selected" id="customerSelected" hidden>
                            <div class="admin-customer-selected-info">
                                <strong id="selectedCustomerName">—</strong>
                                <span id="selectedCustomerMeta">—</span>
                            </div>
                            <div class="admin-table-actions">
                                <a href="#" id="viewCustomerProfileLink" class="admin-table-action" title="<?= htmlspecialchars(admin_t('customers_view_profile', $locale)) ?>" hidden>
                                    <i class="fa-solid fa-user"></i>
                                </a>
                                <button type="button" class="admin-parcels-secondary" id="changeCustomerBtn"><?= htmlspecialchars(admin_t('customer_change', $locale)) ?></button>
                            </div>
                        </div>
                    </div>

                    <div class="admin-customer-form" id="newCustomerForm" hidden>
                        <div class="admin-vehicle-type-picker" id="customerTypePicker">
                            <button type="button" class="admin-vehicle-type-option is-active" data-customer-type="individual">
                                <i class="fa-solid fa-user"></i>
                                <span><?= htmlspecialchars(admin_t('customer_individual', $locale)) ?></span>
                            </button>
                            <button type="button" class="admin-vehicle-type-option" data-customer-type="company">
                                <i class="fa-solid fa-building"></i>
                                <span><?= htmlspecialchars(admin_t('customer_company', $locale)) ?></span>
                            </button>
                        </div>
                        <input type="hidden" name="customer_type" id="customer_type" value="individual">
                        <div class="admin-form-grid">
                            <div class="admin-form-group admin-form-span-2">
                                <label for="customer_full_name"><?= htmlspecialchars(admin_t('customer_full_name', $locale)) ?> *</label>
                                <input type="text" name="customer_full_name" id="customer_full_name">
                            </div>
                            <div class="admin-form-group">
                                <label for="customer_phone"><?= htmlspecialchars(admin_t('customer_phone', $locale)) ?> *</label>
                                <input type="tel" name="customer_phone" id="customer_phone">
                            </div>
                            <div class="admin-form-group">
                                <label for="customer_email"><?= htmlspecialchars(admin_t('customer_email', $locale)) ?></label>
                                <input type="email" name="customer_email" id="customer_email">
                            </div>
                            <div class="admin-form-group admin-form-span-2">
                                <label for="customer_address"><?= htmlspecialchars(admin_t('customer_address', $locale)) ?></label>
                                <input type="text" name="customer_address" id="customer_address">
                            </div>
                            <div class="admin-form-group">
                                <label for="customer_city"><?= htmlspecialchars(admin_t('customer_city', $locale)) ?></label>
                                <input type="text" name="customer_city" id="customer_city">
                            </div>
                            <div class="admin-form-group">
                                <label for="customer_country"><?= htmlspecialchars(admin_t('customer_country', $locale)) ?></label>
                                <input type="text" name="customer_country" id="customer_country" value="CI" maxlength="2">
                            </div>
                            <div class="admin-form-group">
                                <label for="customer_id_type"><?= htmlspecialchars(admin_t('customer_id_type', $locale)) ?></label>
                                <input type="text" name="customer_id_type" id="customer_id_type" placeholder="CNI, Passeport…">
                            </div>
                            <div class="admin-form-group">
                                <label for="customer_id_number"><?= htmlspecialchars(admin_t('customer_id_number', $locale)) ?></label>
                                <input type="text" name="customer_id_number" id="customer_id_number">
                            </div>
                        </div>
                    </div>
                </section>
            <?php else: ?>
                <section class="admin-drawer-section">
                    <h3><?= htmlspecialchars(admin_t('parcels_form_sender', $locale)) ?></h3>
                    <div class="admin-form-group admin-form-span-2">
                        <label for="sender_id"><?= htmlspecialchars(admin_t('parcels_sender_client', $locale)) ?></label>
                        <select name="sender_id" id="sender_id" required>
                            <option value="">—</option>
                            <?php foreach ($legacyClients as $c): ?>
                                <option value="<?= (int) $c['id'] ?>">
                                    <?= htmlspecialchars(trim($c['first_name'] . ' ' . $c['last_name'])) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </section>
            <?php endif; ?>

            <section class="admin-drawer-section">
                <h3><?= htmlspecialchars(admin_t('parcels_form_receiver', $locale)) ?></h3>
                <div class="admin-form-grid">
                    <div class="admin-form-group admin-form-span-2">
                        <label for="receiver_name"><?= htmlspecialchars(admin_t('parcels_receiver_name', $locale)) ?> *</label>
                        <input type="text" name="receiver_name" id="receiver_name" required>
                    </div>
                    <div class="admin-form-group">
                        <label for="receiver_phone"><?= htmlspecialchars(admin_t('parcels_receiver_phone', $locale)) ?> *</label>
                        <input type="tel" name="receiver_phone" id="receiver_phone" required>
                    </div>
                    <div class="admin-form-group admin-form-span-2">
                        <label for="receiver_address"><?= htmlspecialchars(admin_t('parcels_receiver_address', $locale)) ?> *</label>
                        <input type="text" name="receiver_address" id="receiver_address" required>
                    </div>
                </div>
            </section>

            <section class="admin-drawer-section">
                <h3><?= htmlspecialchars(admin_t('parcels_form_routing', $locale)) ?></h3>
                <div class="admin-form-grid">
                    <div class="admin-form-group">
                        <label for="origin_agency_id"><?= htmlspecialchars(admin_t('parcels_origin', $locale)) ?> *</label>
                        <select name="origin_agency_id" id="origin_agency_id" required>
                            <?php foreach ($agencies as $a): ?>
                                <option value="<?= (int) $a['id'] ?>" <?= $defaultAgencyId === (int) $a['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($a['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="admin-form-group">
                        <label for="destination_agency_id"><?= htmlspecialchars(admin_t('parcels_destination', $locale)) ?> *</label>
                        <select name="destination_agency_id" id="destination_agency_id" required>
                            <?php foreach ($agencies as $a): ?>
                                <option value="<?= (int) $a['id'] ?>">
                                    <?= htmlspecialchars($a['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </section>

            <section class="admin-drawer-section">
                <h3><?= htmlspecialchars(admin_t('parcels_form_package', $locale)) ?></h3>
                <div class="admin-form-grid">
                    <div class="admin-form-group">
                        <label for="weight_kg"><?= htmlspecialchars(admin_t('parcels_weight', $locale)) ?> *</label>
                        <input type="number" step="0.01" min="0.01" name="weight_kg" id="weight_kg" required>
                    </div>
                    <div class="admin-form-group">
                        <label for="volume_m3"><?= htmlspecialchars(admin_t('parcels_volume', $locale)) ?></label>
                        <input type="number" step="0.001" min="0" name="volume_m3" id="volume_m3">
                    </div>
                    <div class="admin-form-group">
                        <label for="declared_value"><?= htmlspecialchars(admin_t('parcels_value', $locale)) ?></label>
                        <input type="number" step="0.01" min="0" name="declared_value" id="declared_value">
                    </div>
                    <div class="admin-form-group admin-form-span-2">
                        <label for="notes"><?= htmlspecialchars(admin_t('parcels_notes', $locale)) ?></label>
                        <input type="text" name="notes" id="notes">
                    </div>
                    <div class="admin-form-group admin-form-span-2">
                        <label for="parcel_image"><?= htmlspecialchars(admin_t('parcels_photo', $locale)) ?></label>
                        <input type="file" name="parcel_image" id="parcel_image" accept="image/jpeg,image/png,image/webp" class="admin-parcels-file">
                        <small class="admin-parcels-hint"><?= htmlspecialchars(admin_t('parcels_photo_hint', $locale)) ?></small>
                    </div>
                </div>
            </section>
        </form>

        <footer class="admin-drawer-foot">
            <button type="button" class="admin-parcels-secondary" data-drawer-close="parcelCreateDrawer"><?= htmlspecialchars(admin_t('cancel', $locale)) ?></button>
            <button type="submit" form="createParcelForm" class="admin-parcels-primary" id="submitBtn">
                <i class="fa-solid fa-qrcode"></i>
                <?= htmlspecialchars(admin_t('parcels_create_submit', $locale)) ?>
            </button>
        </footer>
    </aside>
</div>

<!-- QR modal -->
<div class="admin-modal" id="qrModal" role="dialog" aria-labelledby="qrModalTitle">
    <div class="admin-modal-panel">
        <header class="admin-modal-head">
            <div>
                <h2 id="qrModalTitle"><?= htmlspecialchars(admin_t('parcels_qr_title', $locale)) ?></h2>
                <p class="admin-parcels-hint"><?= htmlspecialchars(admin_t('parcels_qr_hint', $locale)) ?></p>
            </div>
            <button type="button" class="admin-modal-close" data-modal-close="qrModal" aria-label="Close">&times;</button>
        </header>
        <div class="admin-modal-body admin-parcels-qr-body">
            <p class="admin-tracking-code admin-parcels-qr-code" id="qrTrackingText">COL-000000</p>
            <img id="qrImage" class="admin-parcels-qr-img" src="" alt="QR Code">
            <h3 class="admin-parcels-qr-label"><?= htmlspecialchars(admin_t('parcels_condition', $locale)) ?></h3>
            <img id="parcelPhoto" class="admin-parcels-photo" src="" alt="Parcel photo" hidden>
            <div class="admin-parcels-qr-actions">
                <button type="button" class="admin-parcels-secondary" onclick="window.print()">
                    <i class="fa-solid fa-print"></i>
                    <?= htmlspecialchars(admin_t('parcels_print', $locale)) ?>
                </button>
                <select id="statusUpdateSelect" class="admin-parcels-select">
                    <?php foreach (admin_parcel_statuses() as $status): ?>
                        <option value="<?= htmlspecialchars($status) ?>">
                            <?= htmlspecialchars(admin_status_label($status, $locale)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="button" class="admin-parcels-primary" id="updateStatusBtn">
                    <?= htmlspecialchars(admin_t('parcels_update_status', $locale)) ?>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    window.__COLISTRAK_PARCELS__ = {
        apiUrl: <?= json_encode(Auth::url('api/parcel_manager.php')) ?>,
        customerApiUrl: <?= json_encode(Auth::url('api/customer_manager.php')) ?>,
        customersProfileUrl: <?= json_encode($customersProfileUrl) ?>,
        customersEnabled: <?= json_encode($customersEnabled) ?>,
        locale: <?= json_encode($locale) ?>,
        initialQuery: <?= json_encode($initialQuery) ?>,
        initialStatus: <?= json_encode($initialStatus) ?>,
        labels: <?= json_encode($labels, JSON_UNESCAPED_UNICODE) ?>,
        statusLabels: <?= json_encode($statusLabels, JSON_UNESCAPED_UNICODE) ?>,
    };
</script>
<script src="../assets/js/theme.js"></script>
<script src="../assets/js/admin.js"></script>
<script src="../assets/js/admin-parcels.js"></script>
</body>
</html>
