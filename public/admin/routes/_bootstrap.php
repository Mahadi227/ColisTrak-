<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/app/Core/Auth.php';
require_once dirname(__DIR__, 2) . '/includes/admin_layout.php';
require_once dirname(__DIR__, 3) . '/app/Services/RouteSchema.php';

/**
 * @param list<string> $extraLabelKeys
 * @return array<string, mixed>
 */
function routes_page_init(array $extraLabelKeys = []): array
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
        'route_net_loading', 'route_net_empty', 'route_net_refresh', 'route_net_error', 'route_net_save',
        'route_net_new', 'route_net_edit', 'route_net_city_new', 'route_net_city_edit',
        'route_net_distance_edit', 'route_net_cost_new', 'route_net_cost_edit',
        'route_net_form_subtitle_new', 'route_net_form_subtitle_edit',
        'route_net_city_form_subtitle_new', 'route_net_city_form_subtitle_edit',
        'route_net_distance_form_subtitle', 'route_net_cost_form_subtitle_new', 'route_net_cost_form_subtitle_edit',
        'route_net_col_code', 'route_net_col_name', 'route_net_col_origin', 'route_net_col_destination',
        'route_net_col_distance', 'route_net_col_duration', 'route_net_col_status', 'route_net_col_road_type',
        'route_net_col_actions', 'route_net_col_region', 'route_net_col_country', 'route_net_col_active',
        'route_net_col_route', 'route_net_col_cost_type', 'route_net_col_label', 'route_net_col_amount',
        'route_net_route_code', 'route_net_route_name', 'route_net_origin', 'route_net_destination',
        'route_net_distance_km', 'route_net_duration_min', 'route_net_road_type', 'route_net_status', 'route_net_notes',
        'route_net_city_name', 'route_net_city_code', 'route_net_city_region', 'route_net_city_country',
        'route_net_city_lat', 'route_net_city_lng', 'route_net_city_active',
        'route_net_cost_route', 'route_net_cost_type', 'route_net_cost_label', 'route_net_cost_amount', 'route_net_cost_currency',
        'route_net_kpi_total', 'route_net_kpi_active', 'route_net_kpi_with_distance', 'route_net_kpi_avg_km',
        'route_net_kpi_cities_total', 'route_net_kpi_cities_active', 'route_net_kpi_cost_entries', 'route_net_kpi_total_cost',
        'route_net_km', 'route_net_min', 'route_net_form_hint', 'route_net_form_identity', 'route_net_form_cities',
        'route_net_form_metrics', 'route_net_form_preview', 'cancel',
    ], $extraLabelKeys));

    $labels = [];
    foreach ($labelKeys as $key) {
        $labels[$key] = admin_t($key, $locale);
    }

    $statusLabels = [];
    foreach (admin_route_statuses() as $status) {
        $statusLabels[$status] = admin_route_status_label($status, $locale);
    }

    $roadTypeLabels = [];
    foreach (admin_route_road_types() as $type) {
        $roadTypeLabels[$type] = admin_route_road_type_label($type, $locale);
    }

    $costTypeLabels = [];
    foreach (admin_route_cost_types() as $type) {
        $costTypeLabels[$type] = admin_route_cost_type_label($type, $locale);
    }

    return [
        'locale' => $locale,
        'userName' => $userName,
        'agencyName' => $agencyName,
        'canManage' => route_schema_can_manage(),
        'labels' => $labels,
        'statusLabels' => $statusLabels,
        'roadTypeLabels' => $roadTypeLabels,
        'costTypeLabels' => $costTypeLabels,
        'apiUrl' => Auth::url('api/route_manager.php'),
        'assetsPrefix' => Auth::url('assets/'),
    ];
}

function routes_render_head(array $ctx, string $title): void
{
    admin_render_head($title, $ctx['locale']);
}

function routes_render_script_config(array $ctx, array $extra = []): void
{
    $payload = array_merge([
        'apiUrl' => $ctx['apiUrl'],
        'locale' => $ctx['locale'],
        'labels' => $ctx['labels'],
        'statusLabels' => $ctx['statusLabels'],
        'roadTypeLabels' => $ctx['roadTypeLabels'],
        'costTypeLabels' => $ctx['costTypeLabels'],
        'canManage' => $ctx['canManage'],
        'statuses' => admin_route_statuses(),
        'roadTypes' => admin_route_road_types(),
        'costTypes' => admin_route_cost_types(),
    ], $extra);
    echo '<script>window.__COLISTRAK_ROUTES__ = ' . json_encode($payload, JSON_UNESCAPED_UNICODE) . ';</script>';
}
