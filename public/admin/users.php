<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/Core/Auth.php';
require_once __DIR__ . '/../includes/admin_layout.php';

$auth = new Auth();
$auth->requireLogin();

if (!admin_can_manage_users()) {
    header('Location: ' . Auth::url('admin/dashboard.php'));
    exit;
}

$locale = admin_locale();
$scope = admin_agency_scope();

$userName = $_SESSION['name'] ?? 'User';
$agencyName = null;

if ($scope['agency_id']) {
    $db = Database::connect();
    $stmtAg = $db->prepare('SELECT name FROM agencies WHERE id = ? LIMIT 1');
    $stmtAg->execute([$scope['agency_id']]);
    $agencyName = $stmtAg->fetchColumn() ?: null;
}

$statusLabels = [];
foreach (admin_user_statuses() as $status) {
    $statusLabels[$status] = admin_user_status_label($status, $locale);
}

$labels = [];
foreach ([
    'users_loading', 'users_empty', 'users_refresh', 'users_error', 'users_processing',
    'users_global', 'users_never_login', 'users_create', 'users_first_name', 'users_last_name',
    'users_email', 'users_password', 'users_role', 'users_agency', 'users_agency_global',
    'users_change_role', 'users_save_role', 'users_activity', 'users_activity_empty',
    'users_suspend', 'users_activate', 'users_confirm_status', 'users_results',
    'users_filter_all', 'cancel',
] as $key) {
    $labels[$key] = admin_t($key, $locale);
}

foreach (admin_user_statuses() as $status) {
    $labels['users_status_' . $status] = admin_user_status_label($status, $locale);
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale) ?>">
<head>
    <?php admin_render_head(admin_t('users_title', $locale), $locale); ?>
</head>
<body>
<div class="admin-shell">
    <?php admin_render_sidebar('users', $locale); ?>

    <div class="admin-main">
        <?php admin_render_command_bar($userName, $locale, $agencyName); ?>

        <header class="admin-page-header">
            <div>
                <h1><?= htmlspecialchars(admin_t('users_title', $locale)) ?></h1>
                <p><?= htmlspecialchars(admin_t('users_subtitle', $locale)) ?></p>
            </div>
            <div class="admin-parcels-header-actions">
                <span class="admin-scope-tag">
                    <i class="fa-solid fa-building"></i>
                    <?= htmlspecialchars($agencyName ?: admin_t('global_scope', $locale)) ?>
                </span>
                <button type="button" class="admin-parcels-primary" data-modal-open="createUserModal">
                    <i class="fa-solid fa-user-plus"></i>
                    <?= htmlspecialchars(admin_t('users_new', $locale)) ?>
                </button>
            </div>
        </header>

        <div class="admin-content admin-users-content">
            <section class="admin-metric-strip admin-users-kpis">
                <div class="admin-metric-cell">
                    <label><?= htmlspecialchars(admin_t('users_kpi_total', $locale)) ?></label>
                    <strong id="kpiUsersTotal">—</strong>
                </div>
                <div class="admin-metric-cell">
                    <label><?= htmlspecialchars(admin_t('users_kpi_active', $locale)) ?></label>
                    <strong class="is-ok" id="kpiUsersActive">—</strong>
                </div>
                <div class="admin-metric-cell">
                    <label><?= htmlspecialchars(admin_t('users_kpi_suspended', $locale)) ?></label>
                    <strong class="is-alert" id="kpiUsersSuspended">—</strong>
                </div>
                <div class="admin-metric-cell">
                    <label><?= htmlspecialchars(admin_t('users_kpi_unassigned', $locale)) ?></label>
                    <strong id="kpiUsersUnassigned">—</strong>
                </div>
            </section>

            <div class="admin-parcels-banner" id="usersBanner" hidden role="status"></div>

            <section class="admin-parcels-toolbar admin-users-toolbar">
                <div class="admin-parcels-toolbar-left">
                    <div class="admin-parcels-search">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="search" id="userSearchInput" placeholder="<?= htmlspecialchars(admin_t('search_ph', $locale)) ?>">
                    </div>
                    <select id="userRoleFilter" class="admin-parcels-select" aria-label="<?= htmlspecialchars(admin_t('users_filter_role', $locale)) ?>">
                        <option value=""><?= htmlspecialchars(admin_t('users_filter_all', $locale)) ?></option>
                    </select>
                    <select id="userStatusFilter" class="admin-parcels-select" aria-label="<?= htmlspecialchars(admin_t('users_filter_status', $locale)) ?>">
                        <option value=""><?= htmlspecialchars(admin_t('users_filter_all', $locale)) ?></option>
                        <?php foreach (admin_user_statuses() as $status): ?>
                            <option value="<?= htmlspecialchars($status) ?>"><?= htmlspecialchars(admin_user_status_label($status, $locale)) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select id="userAgencyFilter" class="admin-parcels-select" aria-label="<?= htmlspecialchars(admin_t('users_filter_agency', $locale)) ?>">
                        <option value=""><?= htmlspecialchars(admin_t('users_filter_all', $locale)) ?></option>
                    </select>
                    <button type="button" class="admin-parcels-secondary" id="usersRefreshBtn">
                        <i class="fa-solid fa-rotate"></i>
                        <?= htmlspecialchars(admin_t('users_refresh', $locale)) ?>
                    </button>
                </div>
                <span class="admin-parcels-count" id="userResultCount">—</span>
            </section>

            <div class="admin-parcels-table-wrap admin-users-table-wrap">
                <table class="admin-parcels-table admin-users-table">
                    <thead>
                        <tr>
                            <th><?= htmlspecialchars(admin_t('users_col_name', $locale)) ?></th>
                            <th><?= htmlspecialchars(admin_t('users_col_email', $locale)) ?></th>
                            <th><?= htmlspecialchars(admin_t('users_col_role', $locale)) ?></th>
                            <th><?= htmlspecialchars(admin_t('users_col_agency', $locale)) ?></th>
                            <th><?= htmlspecialchars(admin_t('users_col_status', $locale)) ?></th>
                            <th><?= htmlspecialchars(admin_t('users_col_last_login', $locale)) ?></th>
                            <th><?= htmlspecialchars(admin_t('users_col_actions', $locale)) ?></th>
                        </tr>
                    </thead>
                    <tbody id="userTableBody">
                        <tr>
                            <td colspan="7" class="admin-parcels-loading">
                                <i class="fa-solid fa-spinner fa-spin"></i>
                                <?= htmlspecialchars(admin_t('users_loading', $locale)) ?>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="admin-modal" id="createUserModal" role="dialog" aria-labelledby="createUserModalTitle">
    <div class="admin-modal-panel">
        <header class="admin-modal-head">
            <h2 id="createUserModalTitle"><?= htmlspecialchars(admin_t('users_new', $locale)) ?></h2>
            <button type="button" class="admin-modal-close" data-modal-close="createUserModal" aria-label="Close">&times;</button>
        </header>
        <form id="createUserForm">
            <div class="admin-modal-body">
                <div class="admin-form-grid">
                    <div class="admin-form-group">
                        <label for="userFirstName"><?= htmlspecialchars(admin_t('users_first_name', $locale)) ?></label>
                        <input type="text" id="userFirstName" name="first_name" class="admin-parcels-select" required>
                    </div>
                    <div class="admin-form-group">
                        <label for="userLastName"><?= htmlspecialchars(admin_t('users_last_name', $locale)) ?></label>
                        <input type="text" id="userLastName" name="last_name" class="admin-parcels-select" required>
                    </div>
                    <div class="admin-form-group admin-form-span-2">
                        <label for="userEmail"><?= htmlspecialchars(admin_t('users_email', $locale)) ?></label>
                        <input type="email" id="userEmail" name="email" class="admin-parcels-select" required>
                    </div>
                    <div class="admin-form-group admin-form-span-2">
                        <label for="userPassword"><?= htmlspecialchars(admin_t('users_password', $locale)) ?></label>
                        <input type="text" id="userPassword" name="password" class="admin-parcels-select" required value="password123">
                    </div>
                    <div class="admin-form-group">
                        <label for="userRole"><?= htmlspecialchars(admin_t('users_role', $locale)) ?></label>
                        <select id="userRole" name="role_id" class="admin-parcels-select" required></select>
                    </div>
                    <div class="admin-form-group">
                        <label for="userAgency"><?= htmlspecialchars(admin_t('users_agency', $locale)) ?></label>
                        <select id="userAgency" name="agency_id" class="admin-parcels-select">
                            <option value=""><?= htmlspecialchars(admin_t('users_agency_global', $locale)) ?></option>
                        </select>
                    </div>
                </div>
            </div>
            <footer class="admin-modal-foot">
                <button type="button" class="admin-parcels-secondary" data-modal-close="createUserModal"><?= htmlspecialchars(admin_t('cancel', $locale)) ?></button>
                <button type="submit" class="admin-parcels-primary" id="createUserBtn">
                    <?= htmlspecialchars(admin_t('users_create', $locale)) ?>
                </button>
            </footer>
        </form>
    </div>
</div>

<div class="admin-modal" id="roleUserModal" role="dialog" aria-labelledby="roleUserModalTitle">
    <div class="admin-modal-panel">
        <header class="admin-modal-head">
            <h2 id="roleUserModalTitle"><?= htmlspecialchars(admin_t('users_change_role', $locale)) ?></h2>
            <button type="button" class="admin-modal-close" data-modal-close="roleUserModal" aria-label="Close">&times;</button>
        </header>
        <div class="admin-modal-body">
            <div class="admin-form-group">
                <label for="editUserRole"><?= htmlspecialchars(admin_t('users_role', $locale)) ?></label>
                <select id="editUserRole" class="admin-parcels-select"></select>
            </div>
        </div>
        <footer class="admin-modal-foot">
            <button type="button" class="admin-parcels-secondary" data-modal-close="roleUserModal"><?= htmlspecialchars(admin_t('cancel', $locale)) ?></button>
            <button type="button" class="admin-parcels-primary" id="saveUserRoleBtn">
                <?= htmlspecialchars(admin_t('users_save_role', $locale)) ?>
            </button>
        </footer>
    </div>
</div>

<div class="admin-modal" id="activityUserModal" role="dialog" aria-labelledby="activityUserModalTitle">
    <div class="admin-modal-panel admin-users-activity-panel">
        <header class="admin-modal-head">
            <h2 id="activityUserModalTitle"><?= htmlspecialchars(admin_t('users_activity', $locale)) ?></h2>
            <button type="button" class="admin-modal-close" data-modal-close="activityUserModal" aria-label="Close">&times;</button>
        </header>
        <div class="admin-modal-body admin-users-activity-body" id="activityUserFeed">
            <div class="admin-parcels-loading">
                <i class="fa-solid fa-spinner fa-spin"></i>
                <?= htmlspecialchars(admin_t('users_loading', $locale)) ?>
            </div>
        </div>
    </div>
</div>

<script>
    window.__COLISTRAK_USERS__ = {
        apiUrl: <?= json_encode(Auth::url('api/user_manager.php')) ?>,
        locale: <?= json_encode($locale) ?>,
        labels: <?= json_encode($labels, JSON_UNESCAPED_UNICODE) ?>,
        statusLabels: <?= json_encode($statusLabels, JSON_UNESCAPED_UNICODE) ?>,
        currentUserId: <?= json_encode((int) ($_SESSION['user_id'] ?? 0)) ?>,
    };
</script>
<script src="../assets/js/theme.js"></script>
<script src="../assets/js/admin.js"></script>
<script src="../assets/js/admin-users.js"></script>
</body>
</html>
