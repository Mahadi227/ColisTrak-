<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/app/Core/Auth.php';
require_once dirname(__DIR__, 2) . '/includes/admin_layout.php';
require_once dirname(__DIR__, 3) . '/app/Services/VehicleSchema.php';

/**
 * @param list<string> $extraLabelKeys
 * @return array<string, mixed>
 */
function vehicles_page_init(array $extraLabelKeys = []): array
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
        'vehicles_loading', 'vehicles_empty', 'vehicles_refresh', 'vehicles_error', 'vehicles_processing',
        'vehicles_save', 'vehicles_new', 'vehicles_edit', 'vehicles_form_subtitle_new',
        'vehicles_form_subtitle_edit', 'vehicles_form_identity', 'vehicles_form_type',
        'vehicles_form_assignment', 'vehicles_form_specs', 'vehicles_form_preview',
        'vehicles_registration_ph', 'vehicles_brand_ph', 'vehicles_form_hint',
        'vehicles_registration', 'vehicles_type', 'vehicles_brand',
        'vehicles_agency', 'vehicles_capacity_kg', 'vehicles_capacity_m3', 'vehicles_status',
        'vehicles_odometer', 'vehicles_col_registration', 'vehicles_col_type', 'vehicles_col_agency',
        'vehicles_col_status', 'vehicles_col_odometer', 'vehicles_col_actions', 'cancel',
        'vehicles_kpi_total', 'vehicles_kpi_available', 'vehicles_kpi_transit', 'vehicles_kpi_maintenance',
        'vehicles_insurance_provider', 'vehicles_insurance_policy', 'vehicles_insurance_coverage',
        'vehicles_insurance_premium', 'vehicles_insurance_start', 'vehicles_insurance_end',
        'vehicles_insurance_period', 'vehicles_insurance_add', 'vehicles_insurance_edit',
        'vehicles_insurance_form_subtitle_new', 'vehicles_insurance_form_subtitle_edit',
        'vehicles_insurance_form_vehicle', 'vehicles_insurance_form_policy',
        'vehicles_insurance_form_coverage', 'vehicles_insurance_form_validity',
        'vehicles_insurance_provider_ph', 'vehicles_insurance_policy_ph',
        'vehicles_coverage_comprehensive', 'vehicles_coverage_liability', 'vehicles_coverage_third_party',
        'vehicles_insurance_empty', 'vehicles_kpi_ins_active',
        'vehicles_kpi_ins_expiring', 'vehicles_kpi_ins_expired',
        'vehicles_maint_title', 'vehicles_maint_type', 'vehicles_maint_vendor', 'vehicles_maint_cost',
        'vehicles_maint_date', 'vehicles_maint_next_date', 'vehicles_maint_next_km', 'vehicles_maint_add',
        'vehicles_maint_edit', 'vehicles_maint_form_subtitle_new', 'vehicles_maint_form_subtitle_edit',
        'vehicles_maint_form_vehicle', 'vehicles_maint_form_intervention', 'vehicles_maint_form_details',
        'vehicles_maint_form_schedule', 'vehicles_maint_name', 'vehicles_maint_name_ph',
        'vehicles_maint_type_service', 'vehicles_maint_type_repair', 'vehicles_maint_type_inspection',
        'vehicles_maint_type_tires', 'vehicles_maint_status_completed', 'vehicles_maint_status_scheduled',
        'vehicles_maint_empty', 'vehicles_kpi_maint_scheduled', 'vehicles_kpi_maint_done',
        'vehicles_fuel_liters', 'vehicles_fuel_cost', 'vehicles_fuel_type', 'vehicles_fuel_station',
        'vehicles_fuel_date', 'vehicles_fuel_add', 'vehicles_fuel_edit',
        'vehicles_fuel_form_subtitle_new', 'vehicles_fuel_form_subtitle_edit',
        'vehicles_fuel_form_vehicle', 'vehicles_fuel_form_fill', 'vehicles_fuel_form_datetime',
        'vehicles_fuel_station_ph', 'vehicles_fuel_type_diesel', 'vehicles_fuel_type_gasoline',
        'vehicles_fuel_type_electric', 'vehicles_fuel_empty', 'vehicles_kpi_fuel_liters',
        'vehicles_kpi_fuel_cost', 'vehicles_mileage_km', 'vehicles_mileage_date', 'vehicles_mileage_add',
        'vehicles_mileage_edit', 'vehicles_mileage_form_subtitle_new', 'vehicles_mileage_form_subtitle_edit',
        'vehicles_mileage_form_vehicle', 'vehicles_mileage_form_reading',
        'vehicles_mileage_notes_ph', 'vehicles_mileage_last_reading', 'vehicles_mileage_delta', 'vehicles_mileage_error_low',
        'vehicles_mileage_source_manual', 'vehicles_mileage_source_fuel',
        'vehicles_mileage_source_maintenance', 'vehicles_mileage_source_gps',
        'vehicles_mileage_empty', 'vehicles_mileage_source', 'vehicles_notes',
        'vehicles_tab_fuel', 'vehicles_tab_mileage', 'vehicles_tab_fleet', 'vehicles_tab_insurance',
    ], $extraLabelKeys));

    $labels = [];
    foreach ($labelKeys as $key) {
        $labels[$key] = admin_t($key, $locale);
    }

    $vehicleTypeLabels = [];
    foreach (admin_vehicle_types() as $type) {
        $vehicleTypeLabels[$type] = admin_vehicle_type_label($type, $locale);
    }

    $vehicleStatusLabels = [];
    foreach (admin_vehicle_statuses() as $status) {
        $vehicleStatusLabels[$status] = admin_vehicle_status_label($status, $locale);
    }

    $coverageTypeLabels = [];
    foreach (admin_vehicle_coverage_types() as $type) {
        $coverageTypeLabels[$type] = admin_vehicle_coverage_label($type, $locale);
    }

    $maintenanceTypeLabels = [];
    foreach (admin_vehicle_maintenance_types() as $type) {
        $maintenanceTypeLabels[$type] = admin_vehicle_maintenance_type_label($type, $locale);
    }

    $fuelTypeLabels = [];
    foreach (admin_vehicle_fuel_types() as $type) {
        $fuelTypeLabels[$type] = admin_vehicle_fuel_type_label($type, $locale);
    }

    $mileageSourceLabels = [];
    foreach (admin_vehicle_mileage_sources() as $source) {
        $mileageSourceLabels[$source] = admin_vehicle_mileage_source_label($source, $locale);
    }

    return [
        'locale' => $locale,
        'userName' => $userName,
        'agencyName' => $agencyName,
        'scopeAgencyId' => $scope['agency_id'],
        'canManage' => vehicle_schema_can_manage(),
        'labels' => $labels,
        'vehicleTypeLabels' => $vehicleTypeLabels,
        'vehicleStatusLabels' => $vehicleStatusLabels,
        'coverageTypeLabels' => $coverageTypeLabels,
        'maintenanceTypeLabels' => $maintenanceTypeLabels,
        'fuelTypeLabels' => $fuelTypeLabels,
        'mileageSourceLabels' => $mileageSourceLabels,
        'apiUrl' => Auth::url('api/vehicle_manager.php'),
        'assetsPrefix' => Auth::url('assets/'),
    ];
}

function vehicles_render_head(array $ctx, string $title): void
{
    admin_render_head($title, $ctx['locale']);
}

function vehicles_render_script_config(array $ctx, array $extra = []): void
{
    $payload = array_merge([
        'apiUrl' => $ctx['apiUrl'],
        'locale' => $ctx['locale'],
        'labels' => $ctx['labels'],
        'vehicleTypeLabels' => $ctx['vehicleTypeLabels'],
        'vehicleStatusLabels' => $ctx['vehicleStatusLabels'],
        'coverageTypeLabels' => $ctx['coverageTypeLabels'],
        'maintenanceTypeLabels' => $ctx['maintenanceTypeLabels'],
        'fuelTypeLabels' => $ctx['fuelTypeLabels'],
        'mileageSourceLabels' => $ctx['mileageSourceLabels'],
        'canManage' => $ctx['canManage'],
        'scopeAgencyId' => $ctx['scopeAgencyId'],
        'vehicleTypes' => admin_vehicle_types(),
        'coverageTypes' => admin_vehicle_coverage_types(),
        'maintenanceTypes' => admin_vehicle_maintenance_types(),
        'fuelTypes' => admin_vehicle_fuel_types(),
        'mileageSources' => admin_vehicle_mileage_sources(),
    ], $extra);
    echo '<script>window.__COLISTRAK_VEHICLES__ = ' . json_encode($payload, JSON_UNESCAPED_UNICODE) . ';</script>';
}
