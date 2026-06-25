<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/app/Core/Auth.php';
require_once dirname(__DIR__, 2) . '/includes/admin_layout.php';
require_once dirname(__DIR__, 3) . '/app/Services/DriverSchema.php';

/**
 * @param list<string> $extraLabelKeys
 * @return array<string, mixed>
 */
function drivers_page_init(array $extraLabelKeys = []): array
{
    $auth = new Auth();
    $auth->requireLogin();

    $locale = admin_locale();
    $userName = $_SESSION['name'] ?? 'User';
    $agencyName = null;
    $scope = admin_agency_scope();

    if ($scope['agency_id']) {
        $db = Database::connect();
        $stmtAg = $db->prepare('SELECT name FROM agencies WHERE id = ? LIMIT 1');
        $stmtAg->execute([$scope['agency_id']]);
        $agencyName = $stmtAg->fetchColumn() ?: null;
    }

    $labelKeys = array_unique(array_merge([
        'drivers_loading', 'drivers_empty', 'drivers_refresh', 'drivers_error', 'drivers_save',
        'drivers_edit', 'drivers_view_profile', 'drivers_select',
        'drivers_col_name', 'drivers_col_email', 'drivers_col_agency', 'drivers_col_status',
        'drivers_col_availability', 'drivers_col_missions', 'drivers_col_score', 'drivers_col_actions',
        'drivers_col_reference', 'drivers_col_route', 'drivers_col_vehicle', 'drivers_col_parcels', 'drivers_col_date',
        'drivers_kpi_total', 'drivers_kpi_available', 'drivers_kpi_on_mission', 'drivers_kpi_off_duty',
        'drivers_kpi_avg_score', 'drivers_kpi_deliveries', 'drivers_kpi_parcels',
        'drivers_avail_edit', 'drivers_avail_form_subtitle', 'drivers_avail_status', 'drivers_avail_notes',
        'drivers_status_active', 'drivers_status_inactive',
        'drivers_profile_missions', 'drivers_profile_activity', 'drivers_profile_metrics',
        'drivers_metric_missions_total', 'drivers_metric_missions_completed', 'drivers_metric_missions_active',
        'drivers_metric_parcels_delivered', 'drivers_metric_score', 'drivers_last_login',
        'drivers_tab_drivers', 'drivers_tab_profile', 'cancel',
    ], $extraLabelKeys));

    $labels = [];
    foreach ($labelKeys as $key) {
        $labels[$key] = admin_t($key, $locale);
    }

    $availabilityLabels = [];
    foreach (admin_driver_availability_statuses() as $status) {
        $availabilityLabels[$status] = admin_driver_availability_label($status, $locale);
    }

    return [
        'locale' => $locale,
        'userName' => $userName,
        'agencyName' => $agencyName,
        'canManage' => driver_schema_can_manage(),
        'labels' => $labels,
        'availabilityLabels' => $availabilityLabels,
        'apiUrl' => Auth::url('api/driver_manager.php'),
        'assetsPrefix' => Auth::url('assets/'),
        'profileBaseUrl' => Auth::url('admin/drivers/profile.php'),
    ];
}

function drivers_render_head(array $ctx, string $title): void
{
    admin_render_head($title, $ctx['locale']);
}

function drivers_render_script_config(array $ctx, array $extra = []): void
{
    $payload = array_merge([
        'apiUrl' => $ctx['apiUrl'],
        'locale' => $ctx['locale'],
        'labels' => $ctx['labels'],
        'availabilityLabels' => $ctx['availabilityLabels'],
        'canManage' => $ctx['canManage'],
        'availabilityStatuses' => admin_driver_availability_statuses(),
        'profileBaseUrl' => $ctx['profileBaseUrl'],
    ], $extra);
    echo '<script>window.__COLISTRAK_DRIVERS__ = ' . json_encode($payload, JSON_UNESCAPED_UNICODE) . ';</script>';
}

function drivers_render_module_tabs(string $active, string $locale): void
{
    ?>
    <nav class="admin-vehicles-inline-tabs" aria-label="<?= htmlspecialchars(admin_t('drivers', $locale)) ?>">
        <a href="drivers.php" class="<?= $active === 'drivers' ? 'is-active' : '' ?>"><?= htmlspecialchars(admin_t('drivers_tab_drivers', $locale)) ?></a>
        <a href="profile.php" class="<?= $active === 'profile' ? 'is-active' : '' ?>"><?= htmlspecialchars(admin_t('drivers_tab_profile', $locale)) ?></a>
    </nav>
    <?php
}
