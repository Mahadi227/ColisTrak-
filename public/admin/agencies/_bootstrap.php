<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/app/Core/Auth.php';
require_once dirname(__DIR__, 2) . '/includes/admin_layout.php';

/**
 * @param list<string> $extraLabelKeys
 * @return array<string, mixed>
 */
function agencies_page_init(array $extraLabelKeys = []): array
{
    $auth = new Auth();
    $auth->requireLogin();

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

    $labelKeys = array_unique(array_merge([
        'agencies_loading', 'agencies_empty', 'agencies_refresh', 'agencies_error',
        'agencies_directory', 'agencies_detail', 'agencies_select', 'agencies_create',
        'agencies_name', 'agencies_type', 'agencies_parent', 'agencies_parent_ph',
        'agencies_city', 'agencies_address', 'agencies_phone', 'agencies_code', 'agencies_email',
        'agencies_staff', 'agencies_kpi_parcels', 'agencies_kpi_missions',
        'agencies_kpi_revenue', 'agencies_kpi_incidents', 'agencies_kpi_hubs',
        'agencies_kpi_branches', 'agencies_kpi_total', 'agencies_roster', 'agencies_assign',
        'agencies_assign_ph', 'agencies_no_staff', 'agencies_processing',
        'agencies_col_name', 'agencies_col_email', 'agencies_col_role', 'cancel',
        'agencies_save', 'agencies_back', 'agencies_unassign', 'agencies_actions',
        'agencies_view_edit', 'agencies_view_employees',
    ], $extraLabelKeys));

    $labels = [];
    foreach ($labelKeys as $key) {
        $labels[$key] = admin_t($key, $locale);
    }

    $agencyTypeLabels = [];
    foreach (admin_agency_types() as $type) {
        $agencyTypeLabels[$type] = admin_agency_type_label($type, $locale);
    }

    return [
        'locale' => $locale,
        'userName' => $userName,
        'agencyName' => $agencyName,
        'canManage' => admin_can_manage_agencies(),
        'labels' => $labels,
        'agencyTypeLabels' => $agencyTypeLabels,
        'apiUrl' => Auth::url('api/agency_manager.php'),
        'assetsPrefix' => Auth::url('assets/'),
    ];
}

function agencies_render_head(array $ctx, string $title): void
{
    admin_render_head($title, $ctx['locale']);
}

function agencies_render_script_config(array $ctx, array $extra = []): void
{
    $payload = array_merge([
        'apiUrl' => $ctx['apiUrl'],
        'locale' => $ctx['locale'],
        'labels' => $ctx['labels'],
        'agencyTypeLabels' => $ctx['agencyTypeLabels'],
        'canManage' => $ctx['canManage'],
    ], $extra);
    echo '<script>window.__COLISTRAK_AGENCIES__ = ' . json_encode($payload, JSON_UNESCAPED_UNICODE) . ';</script>';
}
