<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/Core/Auth.php';
require_once __DIR__ . '/../../app/Services/VehicleSchema.php';
require_once __DIR__ . '/../../app/Services/AdminSchema.php';
require_once __DIR__ . '/../includes/admin_layout.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/_admin_guard.php';

$db = Database::connect();
vehicle_schema_ensure_tables($db);

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? null;
$input = json_decode(file_get_contents('php://input') ?: '', true) ?? $_POST;
$userId = (int) ($_SESSION['user_id'] ?? 0);
$canManage = vehicle_schema_can_manage();
$typeCol = vehicle_schema_type_column($db);

function vehicle_api_json(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function vehicle_api_vehicle_row(PDO $db, string $typeCol, array $row): array
{
    $row['vehicle_type'] = $row[$typeCol] ?? $row['vehicle_type'] ?? $row['type'] ?? 'truck';
    if (!isset($row['brand'])) {
        $row['brand'] = null;
    }
    if (!isset($row['odometer_km'])) {
        $row['odometer_km'] = null;
    }
    return $row;
}

function vehicle_api_fetch_vehicle(PDO $db, int $vehicleId, string $typeCol): ?array
{
    $scope = vehicle_schema_scope();
    $extra = vehicle_schema_has_column($db, 'brand') ? ', v.brand' : '';
    $odo = vehicle_schema_has_column($db, 'odometer_km') ? ', v.odometer_km' : '';

    $stmt = $db->prepare("
        SELECT v.id, v.agency_id, v.registration_number, v.{$typeCol} AS vehicle_type,
               v.capacity_kg, v.capacity_m3, v.status, v.created_at, v.updated_at
               {$extra}{$odo},
               a.name AS agency_name
        FROM vehicles v
        JOIN agencies a ON v.agency_id = a.id
        WHERE v.id = ?{$scope['clause']}
        LIMIT 1
    ");
    $stmt->execute(array_merge([$vehicleId], $scope['params']));
    $row = $stmt->fetch();
    return $row ? vehicle_api_vehicle_row($db, $typeCol, $row) : null;
}

/** @return array<string, int> */
function vehicle_api_fleet_stats(array $vehicles): array
{
    $stats = [
        'total'         => count($vehicles),
        'available'     => 0,
        'in_transit'    => 0,
        'maintenance'   => 0,
        'out_of_service'=> 0,
    ];
    foreach ($vehicles as $v) {
        $s = (string) ($v['status'] ?? '');
        if (isset($stats[$s])) {
            $stats[$s]++;
        }
    }
    return $stats;
}

try {
    if ($method === 'GET' && $action === 'list') {
        $scope = vehicle_schema_scope();
        $extra = vehicle_schema_has_column($db, 'brand') ? ', v.brand' : '';
        $odo = vehicle_schema_has_column($db, 'odometer_km') ? ', v.odometer_km' : '';

        $stmt = $db->prepare("
            SELECT v.id, v.agency_id, v.registration_number, v.{$typeCol} AS vehicle_type,
                   v.capacity_kg, v.capacity_m3, v.status, v.created_at
                   {$extra}{$odo},
                   a.name AS agency_name
            FROM vehicles v
            JOIN agencies a ON v.agency_id = a.id
            WHERE 1=1{$scope['clause']}
            ORDER BY v.registration_number ASC
        ");
        $stmt->execute($scope['params']);
        $vehicles = array_map(
            static fn (array $r): array => vehicle_api_vehicle_row($db, $typeCol, $r),
            $stmt->fetchAll() ?: []
        );

        $agencies = $db->query('SELECT id, name FROM agencies ORDER BY name')->fetchAll() ?: [];

        vehicle_api_json(200, [
            'success'   => true,
            'vehicles'  => $vehicles,
            'agencies'  => $agencies,
            'stats'     => vehicle_api_fleet_stats($vehicles),
            'can_manage'=> $canManage,
        ]);
    }

    if ($method === 'GET' && $action === 'insurance_list') {
        $scope = vehicle_schema_scope();
        if (!admin_schema_has_table($db, 'vehicle_insurance')) {
            vehicle_api_json(200, ['success' => true, 'rows' => [], 'stats' => ['active' => 0, 'expiring' => 0, 'expired' => 0]]);
        }

        $stmt = $db->prepare("
            SELECT i.*, v.registration_number, v.{$typeCol} AS vehicle_type, a.name AS agency_name
            FROM vehicle_insurance i
            JOIN vehicles v ON i.vehicle_id = v.id
            JOIN agencies a ON v.agency_id = a.id
            WHERE 1=1{$scope['clause']}
            ORDER BY i.end_date ASC
            LIMIT 200
        ");
        $stmt->execute($scope['params']);
        $rows = $stmt->fetchAll() ?: [];

        $stats = ['active' => 0, 'expiring' => 0, 'expired' => 0];
        $soon = (new DateTimeImmutable())->modify('+30 days');
        $today = new DateTimeImmutable('today');
        foreach ($rows as $row) {
            $end = new DateTimeImmutable((string) $row['end_date']);
            if ($end < $today) {
                $stats['expired']++;
            } elseif ($end <= $soon) {
                $stats['expiring']++;
            } else {
                $stats['active']++;
            }
        }

        vehicle_api_json(200, ['success' => true, 'rows' => $rows, 'stats' => $stats, 'can_manage' => $canManage]);
    }

    if ($method === 'GET' && $action === 'maintenance_list') {
        $scope = vehicle_schema_scope();
        if (!admin_schema_has_table($db, 'vehicle_maintenance_logs')) {
            vehicle_api_json(200, ['success' => true, 'rows' => [], 'stats' => ['scheduled' => 0, 'completed' => 0]]);
        }

        $stmt = $db->prepare("
            SELECT m.*, v.registration_number, a.name AS agency_name
            FROM vehicle_maintenance_logs m
            JOIN vehicles v ON m.vehicle_id = v.id
            JOIN agencies a ON v.agency_id = a.id
            WHERE 1=1{$scope['clause']}
            ORDER BY m.performed_at DESC
            LIMIT 200
        ");
        $stmt->execute($scope['params']);
        $rows = $stmt->fetchAll() ?: [];

        $stats = ['scheduled' => 0, 'completed' => 0];
        foreach ($rows as $row) {
            $s = (string) ($row['status'] ?? '');
            if (isset($stats[$s])) {
                $stats[$s]++;
            }
        }

        vehicle_api_json(200, ['success' => true, 'rows' => $rows, 'stats' => $stats, 'can_manage' => $canManage]);
    }

    if ($method === 'GET' && $action === 'fuel_list') {
        $scope = vehicle_schema_scope();
        if (!admin_schema_has_table($db, 'vehicle_fuel_logs')) {
            vehicle_api_json(200, ['success' => true, 'rows' => [], 'stats' => ['total_liters' => 0, 'total_cost' => 0]]);
        }

        $stmt = $db->prepare("
            SELECT f.*, v.registration_number, a.name AS agency_name
            FROM vehicle_fuel_logs f
            JOIN vehicles v ON f.vehicle_id = v.id
            JOIN agencies a ON v.agency_id = a.id
            WHERE 1=1{$scope['clause']}
            ORDER BY f.logged_at DESC
            LIMIT 200
        ");
        $stmt->execute($scope['params']);
        $rows = $stmt->fetchAll() ?: [];

        $liters = 0.0;
        $cost = 0.0;
        foreach ($rows as $row) {
            $liters += (float) $row['liters'];
            $cost += (float) ($row['cost_amount'] ?? 0);
        }

        vehicle_api_json(200, [
            'success' => true,
            'rows' => $rows,
            'stats' => ['total_liters' => round($liters, 2), 'total_cost' => round($cost, 2)],
            'can_manage' => $canManage,
        ]);
    }

    if ($method === 'GET' && $action === 'mileage_list') {
        $scope = vehicle_schema_scope();
        if (!admin_schema_has_table($db, 'vehicle_mileage_logs')) {
            vehicle_api_json(200, ['success' => true, 'rows' => [], 'stats' => ['entries' => 0]]);
        }

        $stmt = $db->prepare("
            SELECT m.*, v.registration_number, a.name AS agency_name
            FROM vehicle_mileage_logs m
            JOIN vehicles v ON m.vehicle_id = v.id
            JOIN agencies a ON v.agency_id = a.id
            WHERE 1=1{$scope['clause']}
            ORDER BY m.recorded_at DESC
            LIMIT 200
        ");
        $stmt->execute($scope['params']);
        $rows = $stmt->fetchAll() ?: [];

        vehicle_api_json(200, [
            'success' => true,
            'rows' => $rows,
            'stats' => ['entries' => count($rows)],
            'can_manage' => $canManage,
        ]);
    }

    if ($method === 'POST' && !$canManage) {
        vehicle_api_json(403, ['success' => false, 'error' => 'Insufficient permissions']);
    }

    if ($method === 'POST' && $action === 'create') {
        $agencyId = (int) ($input['agency_id'] ?? 0);
        $registration = trim((string) ($input['registration_number'] ?? ''));
        $vehicleType = trim((string) ($input['vehicle_type'] ?? 'truck'));
        $status = trim((string) ($input['status'] ?? 'available'));

        if ($agencyId <= 0 || $registration === '') {
            vehicle_api_json(400, ['success' => false, 'error' => 'Agency and registration are required']);
        }

        $validStatuses = ['available', 'in_transit', 'maintenance', 'out_of_service'];
        if (!in_array($status, $validStatuses, true)) {
            $status = 'available';
        }

        $brand = trim((string) ($input['brand'] ?? ''));
        $capacityKg = $input['capacity_kg'] !== '' && $input['capacity_kg'] !== null ? (float) $input['capacity_kg'] : null;
        $capacityM3 = $input['capacity_m3'] !== '' && $input['capacity_m3'] !== null ? (float) $input['capacity_m3'] : null;
        $odometer = isset($input['odometer_km']) && $input['odometer_km'] !== '' ? (int) $input['odometer_km'] : null;

        $cols = ['agency_id', 'registration_number', $typeCol, 'capacity_kg', 'capacity_m3', 'status'];
        $placeholders = ['?', '?', '?', '?', '?', '?'];
        $params = [$agencyId, $registration, $vehicleType, $capacityKg, $capacityM3, $status];

        if (vehicle_schema_has_column($db, 'brand')) {
            $cols[] = 'brand';
            $placeholders[] = '?';
            $params[] = $brand !== '' ? $brand : null;
        }
        if (vehicle_schema_has_column($db, 'odometer_km') && $odometer !== null) {
            $cols[] = 'odometer_km';
            $placeholders[] = '?';
            $params[] = $odometer;
        }

        $sql = 'INSERT INTO vehicles (' . implode(', ', $cols) . ') VALUES (' . implode(', ', $placeholders) . ')';
        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        $vehicleId = (int) $db->lastInsertId();
        admin_schema_log_activity($db, $userId, 'Vehicle registered: ' . $registration, 'info', ['vehicle_id' => $vehicleId]);

        vehicle_api_json(201, [
            'success' => true,
            'vehicle' => vehicle_api_fetch_vehicle($db, $vehicleId, $typeCol),
        ]);
    }

    if ($method === 'POST' && $action === 'update') {
        $vehicleId = (int) ($input['id'] ?? 0);
        if ($vehicleId <= 0 || !vehicle_api_fetch_vehicle($db, $vehicleId, $typeCol)) {
            vehicle_api_json(404, ['success' => false, 'error' => 'Vehicle not found']);
        }

        $sets = [];
        $params = [];

        if (isset($input['vehicle_type'])) {
            $sets[] = "{$typeCol} = ?";
            $params[] = trim((string) $input['vehicle_type']);
        }
        if (isset($input['status'])) {
            $sets[] = 'status = ?';
            $params[] = trim((string) $input['status']);
        }
        if (isset($input['capacity_kg'])) {
            $sets[] = 'capacity_kg = ?';
            $params[] = $input['capacity_kg'] !== '' ? (float) $input['capacity_kg'] : null;
        }
        if (isset($input['capacity_m3'])) {
            $sets[] = 'capacity_m3 = ?';
            $params[] = $input['capacity_m3'] !== '' ? (float) $input['capacity_m3'] : null;
        }
        if (vehicle_schema_has_column($db, 'brand') && isset($input['brand'])) {
            $sets[] = 'brand = ?';
            $params[] = trim((string) $input['brand']) ?: null;
        }
        if (vehicle_schema_has_column($db, 'odometer_km') && isset($input['odometer_km'])) {
            $sets[] = 'odometer_km = ?';
            $params[] = $input['odometer_km'] !== '' ? (int) $input['odometer_km'] : null;
        }

        if ($sets === []) {
            vehicle_api_json(400, ['success' => false, 'error' => 'Nothing to update']);
        }

        $params[] = $vehicleId;
        $db->prepare('UPDATE vehicles SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($params);

        vehicle_api_json(200, ['success' => true, 'vehicle' => vehicle_api_fetch_vehicle($db, $vehicleId, $typeCol)]);
    }

    if ($method === 'POST' && $action === 'insurance_save') {
        $vehicleId = (int) ($input['vehicle_id'] ?? 0);
        if ($vehicleId <= 0 || !vehicle_api_fetch_vehicle($db, $vehicleId, $typeCol)) {
            vehicle_api_json(404, ['success' => false, 'error' => 'Vehicle not found']);
        }

        $provider = trim((string) ($input['provider'] ?? ''));
        $policy = trim((string) ($input['policy_number'] ?? ''));
        $start = trim((string) ($input['start_date'] ?? ''));
        $end = trim((string) ($input['end_date'] ?? ''));

        if ($provider === '' || $policy === '' || $start === '' || $end === '') {
            vehicle_api_json(400, ['success' => false, 'error' => 'Provider, policy number and dates are required']);
        }

        $id = isset($input['id']) ? (int) $input['id'] : 0;
        $params = [
            $vehicleId,
            $provider,
            $policy,
            trim((string) ($input['coverage_type'] ?? 'comprehensive')),
            $input['premium_amount'] !== '' && $input['premium_amount'] !== null ? (float) $input['premium_amount'] : null,
            trim((string) ($input['currency_code'] ?? 'XOF')),
            $start,
            $end,
            trim((string) ($input['status'] ?? 'active')),
            trim((string) ($input['notes'] ?? '')) ?: null,
        ];

        if ($id > 0) {
            $params[] = $id;
            $db->prepare('
                UPDATE vehicle_insurance
                SET vehicle_id=?, provider=?, policy_number=?, coverage_type=?, premium_amount=?,
                    currency_code=?, start_date=?, end_date=?, status=?, notes=?
                WHERE id=?
            ')->execute($params);
        } else {
            $db->prepare('
                INSERT INTO vehicle_insurance
                (vehicle_id, provider, policy_number, coverage_type, premium_amount, currency_code, start_date, end_date, status, notes)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ')->execute($params);
        }

        vehicle_api_json(200, ['success' => true]);
    }

    if ($method === 'POST' && $action === 'maintenance_save') {
        $vehicleId = (int) ($input['vehicle_id'] ?? 0);
        if ($vehicleId <= 0 || !vehicle_api_fetch_vehicle($db, $vehicleId, $typeCol)) {
            vehicle_api_json(404, ['success' => false, 'error' => 'Vehicle not found']);
        }

        $title = trim((string) ($input['title'] ?? ''));
        $performed = trim((string) ($input['performed_at'] ?? ''));
        if ($title === '' || $performed === '') {
            vehicle_api_json(400, ['success' => false, 'error' => 'Title and date are required']);
        }

        $odometer = isset($input['odometer_km']) && $input['odometer_km'] !== '' ? (int) $input['odometer_km'] : null;
        $params = [
            $vehicleId,
            trim((string) ($input['maintenance_type'] ?? 'service')),
            $title,
            trim((string) ($input['description'] ?? '')) ?: null,
            trim((string) ($input['vendor'] ?? '')) ?: null,
            $input['cost_amount'] !== '' && $input['cost_amount'] !== null ? (float) $input['cost_amount'] : null,
            trim((string) ($input['currency_code'] ?? 'XOF')),
            $odometer,
            $performed,
            trim((string) ($input['next_due_date'] ?? '')) ?: null,
            isset($input['next_due_km']) && $input['next_due_km'] !== '' ? (int) $input['next_due_km'] : null,
            trim((string) ($input['status'] ?? 'completed')),
        ];

        $id = isset($input['id']) ? (int) $input['id'] : 0;
        if ($id > 0) {
            $scope = vehicle_schema_scope();
            $check = $db->prepare("
                SELECT m.id FROM vehicle_maintenance_logs m
                JOIN vehicles v ON m.vehicle_id = v.id
                WHERE m.id = ?{$scope['clause']}
                LIMIT 1
            ");
            $check->execute(array_merge([$id], $scope['params']));
            if (!$check->fetch()) {
                vehicle_api_json(404, ['success' => false, 'error' => 'Maintenance record not found']);
            }
            $params[] = $id;
            $db->prepare('
                UPDATE vehicle_maintenance_logs
                SET vehicle_id=?, maintenance_type=?, title=?, description=?, vendor=?, cost_amount=?,
                    currency_code=?, odometer_km=?, performed_at=?, next_due_date=?, next_due_km=?, status=?
                WHERE id=?
            ')->execute($params);
        } else {
            $db->prepare('
                INSERT INTO vehicle_maintenance_logs
                (vehicle_id, maintenance_type, title, description, vendor, cost_amount, currency_code, odometer_km, performed_at, next_due_date, next_due_km, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ')->execute($params);
        }

        if ($odometer !== null && vehicle_schema_has_column($db, 'odometer_km')) {
            $db->prepare('UPDATE vehicles SET odometer_km = GREATEST(COALESCE(odometer_km, 0), ?) WHERE id = ?')->execute([$odometer, $vehicleId]);
        }

        vehicle_api_json(200, ['success' => true]);
    }

    if ($method === 'POST' && $action === 'fuel_save') {
        $vehicleId = (int) ($input['vehicle_id'] ?? 0);
        if ($vehicleId <= 0 || !vehicle_api_fetch_vehicle($db, $vehicleId, $typeCol)) {
            vehicle_api_json(404, ['success' => false, 'error' => 'Vehicle not found']);
        }

        $liters = (float) ($input['liters'] ?? 0);
        $loggedAt = trim((string) ($input['logged_at'] ?? ''));
        if ($liters <= 0 || $loggedAt === '') {
            vehicle_api_json(400, ['success' => false, 'error' => 'Liters and date are required']);
        }

        $odometer = isset($input['odometer_km']) && $input['odometer_km'] !== '' ? (int) $input['odometer_km'] : null;
        $params = [
            $vehicleId,
            trim((string) ($input['fuel_type'] ?? 'diesel')),
            $liters,
            $input['cost_amount'] !== '' && $input['cost_amount'] !== null ? (float) $input['cost_amount'] : null,
            trim((string) ($input['currency_code'] ?? 'XOF')),
            $odometer,
            trim((string) ($input['station_name'] ?? '')) ?: null,
            $loggedAt,
            trim((string) ($input['notes'] ?? '')) ?: null,
        ];

        $id = isset($input['id']) ? (int) $input['id'] : 0;
        if ($id > 0) {
            $scope = vehicle_schema_scope();
            $check = $db->prepare("
                SELECT f.id FROM vehicle_fuel_logs f
                JOIN vehicles v ON f.vehicle_id = v.id
                WHERE f.id = ?{$scope['clause']}
                LIMIT 1
            ");
            $check->execute(array_merge([$id], $scope['params']));
            if (!$check->fetch()) {
                vehicle_api_json(404, ['success' => false, 'error' => 'Fuel record not found']);
            }
            $params[] = $id;
            $db->prepare('
                UPDATE vehicle_fuel_logs
                SET vehicle_id=?, fuel_type=?, liters=?, cost_amount=?, currency_code=?, odometer_km=?,
                    station_name=?, logged_at=?, notes=?
                WHERE id=?
            ')->execute($params);
        } else {
            $db->prepare('
                INSERT INTO vehicle_fuel_logs
                (vehicle_id, fuel_type, liters, cost_amount, currency_code, odometer_km, station_name, logged_at, notes)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ')->execute($params);
        }

        if ($odometer !== null && vehicle_schema_has_column($db, 'odometer_km')) {
            $db->prepare('UPDATE vehicles SET odometer_km = GREATEST(COALESCE(odometer_km, 0), ?) WHERE id = ?')->execute([$odometer, $vehicleId]);
        }

        vehicle_api_json(200, ['success' => true]);
    }

    if ($method === 'POST' && $action === 'mileage_save') {
        $vehicleId = (int) ($input['vehicle_id'] ?? 0);
        if ($vehicleId <= 0 || !vehicle_api_fetch_vehicle($db, $vehicleId, $typeCol)) {
            vehicle_api_json(404, ['success' => false, 'error' => 'Vehicle not found']);
        }

        $odometer = (int) ($input['odometer_km'] ?? 0);
        $recordedAt = trim((string) ($input['recorded_at'] ?? ''));
        if ($odometer <= 0 || $recordedAt === '') {
            vehicle_api_json(400, ['success' => false, 'error' => 'Odometer and date are required']);
        }

        $params = [
            $vehicleId,
            $odometer,
            trim((string) ($input['source'] ?? 'manual')),
            $recordedAt,
            trim((string) ($input['notes'] ?? '')) ?: null,
        ];

        $id = isset($input['id']) ? (int) $input['id'] : 0;
        if ($id > 0) {
            $scope = vehicle_schema_scope();
            $check = $db->prepare("
                SELECT m.id FROM vehicle_mileage_logs m
                JOIN vehicles v ON m.vehicle_id = v.id
                WHERE m.id = ?{$scope['clause']}
                LIMIT 1
            ");
            $check->execute(array_merge([$id], $scope['params']));
            if (!$check->fetch()) {
                vehicle_api_json(404, ['success' => false, 'error' => 'Mileage record not found']);
            }
            $params[] = $id;
            $db->prepare('
                UPDATE vehicle_mileage_logs
                SET vehicle_id=?, odometer_km=?, source=?, recorded_at=?, notes=?
                WHERE id=?
            ')->execute($params);
        } else {
            $db->prepare('
                INSERT INTO vehicle_mileage_logs (vehicle_id, odometer_km, source, recorded_at, notes)
                VALUES (?, ?, ?, ?, ?)
            ')->execute($params);
        }

        if (vehicle_schema_has_column($db, 'odometer_km')) {
            $db->prepare('UPDATE vehicles SET odometer_km = GREATEST(COALESCE(odometer_km, 0), ?) WHERE id = ?')->execute([$odometer, $vehicleId]);
        }

        vehicle_api_json(200, ['success' => true]);
    }

    vehicle_api_json(400, ['success' => false, 'error' => 'Unknown action']);
} catch (PDOException $e) {
    error_log('vehicle_manager: ' . $e->getMessage());
    vehicle_api_json(500, ['success' => false, 'error' => 'Vehicle operation failed']);
}
