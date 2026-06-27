<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/Core/Auth.php';
require_once __DIR__ . '/../../app/Services/RouteSchema.php';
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
route_schema_ensure_tables($db);

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? null;
$input = json_decode(file_get_contents('php://input') ?: '', true) ?? $_POST;
$userId = (int) ($_SESSION['user_id'] ?? 0);
$canManage = route_schema_can_manage();

function route_api_json(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function route_api_cities(PDO $db): array
{
    if (!admin_schema_has_table($db, 'network_cities')) {
        return [];
    }
    return $db->query('SELECT id, name, code, region, country_code, is_active FROM network_cities WHERE is_active = 1 ORDER BY name ASC')->fetchAll() ?: [];
}

function route_api_route_row(array $row): array
{
    $row['origin_label'] = ($row['origin_name'] ?? '') . ' (' . ($row['origin_code'] ?? '') . ')';
    $row['destination_label'] = ($row['destination_name'] ?? '') . ' (' . ($row['destination_code'] ?? '') . ')';
    return $row;
}

try {
    if ($method === 'GET' && $action === 'cities_list') {
        if (!admin_schema_has_table($db, 'network_cities')) {
            route_api_json(200, ['success' => true, 'rows' => [], 'stats' => ['total' => 0, 'active' => 0]]);
        }
        $rows = $db->query('SELECT * FROM network_cities ORDER BY name ASC LIMIT 500')->fetchAll() ?: [];
        $stats = ['total' => count($rows), 'active' => 0];
        foreach ($rows as $row) {
            if ((int) ($row['is_active'] ?? 0) === 1) {
                $stats['active']++;
            }
        }
        route_api_json(200, ['success' => true, 'rows' => $rows, 'stats' => $stats, 'can_manage' => $canManage]);
    }

    if ($method === 'GET' && in_array($action, ['routes_list', 'distances_list'], true)) {
        if (!admin_schema_has_table($db, 'network_routes')) {
            route_api_json(200, ['success' => true, 'rows' => [], 'cities' => route_api_cities($db), 'stats' => ['total' => 0, 'active' => 0, 'with_distance' => 0, 'avg_km' => 0]]);
        }
        $stmt = $db->query("
            SELECT r.*,
                   oc.name AS origin_name, oc.code AS origin_code,
                   dc.name AS destination_name, dc.code AS destination_code
            FROM network_routes r
            JOIN network_cities oc ON r.origin_city_id = oc.id
            JOIN network_cities dc ON r.destination_city_id = dc.id
            ORDER BY r.route_code ASC
            LIMIT 500
        ");
        $rows = array_map('route_api_route_row', $stmt->fetchAll() ?: []);
        $stats = ['total' => count($rows), 'active' => 0, 'with_distance' => 0, 'total_km' => 0.0];
        foreach ($rows as $row) {
            if (($row['status'] ?? '') === 'active') {
                $stats['active']++;
            }
            if ($row['distance_km'] !== null && (float) $row['distance_km'] > 0) {
                $stats['with_distance']++;
                $stats['total_km'] += (float) $row['distance_km'];
            }
        }
        $stats['avg_km'] = $stats['with_distance'] > 0 ? round($stats['total_km'] / $stats['with_distance'], 1) : 0;
        route_api_json(200, ['success' => true, 'rows' => $rows, 'cities' => route_api_cities($db), 'stats' => $stats, 'can_manage' => $canManage]);
    }

    if ($method === 'GET' && $action === 'costs_list') {
        if (!admin_schema_has_table($db, 'network_route_costs')) {
            route_api_json(200, ['success' => true, 'rows' => [], 'routes' => [], 'stats' => ['entries' => 0, 'total_cost' => 0]]);
        }
        $rows = $db->query("
            SELECT c.*, r.route_code, r.name AS route_name,
                   oc.name AS origin_name, dc.name AS destination_name
            FROM network_route_costs c
            JOIN network_routes r ON c.route_id = r.id
            JOIN network_cities oc ON r.origin_city_id = oc.id
            JOIN network_cities dc ON r.destination_city_id = dc.id
            ORDER BY c.created_at DESC
            LIMIT 500
        ")->fetchAll() ?: [];
        $routes = $db->query('SELECT id, route_code, name FROM network_routes ORDER BY route_code ASC')->fetchAll() ?: [];
        $total = 0.0;
        foreach ($rows as $row) {
            $total += (float) ($row['amount'] ?? 0);
        }
        route_api_json(200, [
            'success' => true,
            'rows' => $rows,
            'routes' => $routes,
            'stats' => ['entries' => count($rows), 'total_cost' => round($total, 2)],
            'can_manage' => $canManage,
        ]);
    }

    if ($method === 'POST' && !$canManage) {
        route_api_json(403, ['success' => false, 'error' => 'Insufficient permissions']);
    }

    if ($method === 'POST' && $action === 'city_save') {
        $name = trim((string) ($input['name'] ?? ''));
        $code = strtoupper(trim((string) ($input['code'] ?? '')));
        if ($name === '' || $code === '') {
            route_api_json(400, ['success' => false, 'error' => 'Name and code are required']);
        }
        $params = [
            $name,
            $code,
            trim((string) ($input['region'] ?? '')) ?: null,
            strtoupper(trim((string) ($input['country_code'] ?? 'CI'))) ?: 'CI',
            $input['latitude'] !== '' && $input['latitude'] !== null ? (float) $input['latitude'] : null,
            $input['longitude'] !== '' && $input['longitude'] !== null ? (float) $input['longitude'] : null,
            isset($input['is_active']) ? (int) (bool) $input['is_active'] : 1,
        ];
        $id = isset($input['id']) ? (int) $input['id'] : 0;
        if ($id > 0) {
            $params[] = $id;
            $db->prepare('UPDATE network_cities SET name=?, code=?, region=?, country_code=?, latitude=?, longitude=?, is_active=? WHERE id=?')->execute($params);
        } else {
            $db->prepare('INSERT INTO network_cities (name, code, region, country_code, latitude, longitude, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)')->execute($params);
        }
        admin_schema_log_activity($db, $userId, 'Network city saved: ' . $code, 'info');
        route_api_json(200, ['success' => true]);
    }

    if ($method === 'POST' && $action === 'route_save') {
        $code = strtoupper(trim((string) ($input['route_code'] ?? '')));
        $name = trim((string) ($input['name'] ?? ''));
        $originId = (int) ($input['origin_city_id'] ?? 0);
        $destId = (int) ($input['destination_city_id'] ?? 0);
        if ($code === '' || $name === '' || $originId <= 0 || $destId <= 0) {
            route_api_json(400, ['success' => false, 'error' => 'Code, name and cities are required']);
        }
        if ($originId === $destId) {
            route_api_json(400, ['success' => false, 'error' => 'Origin and destination must differ']);
        }
        $status = trim((string) ($input['status'] ?? 'active'));
        if (!in_array($status, route_schema_statuses(), true)) {
            $status = 'active';
        }
        $params = [
            $code,
            $name,
            $originId,
            $destId,
            isset($input['distance_km']) && $input['distance_km'] !== '' ? (float) $input['distance_km'] : null,
            isset($input['duration_min']) && $input['duration_min'] !== '' ? (int) $input['duration_min'] : null,
            trim((string) ($input['road_type'] ?? 'highway')),
            $status,
            trim((string) ($input['notes'] ?? '')) ?: null,
        ];
        $id = isset($input['id']) ? (int) $input['id'] : 0;
        if ($id > 0) {
            $params[] = $id;
            $db->prepare('UPDATE network_routes SET route_code=?, name=?, origin_city_id=?, destination_city_id=?, distance_km=?, duration_min=?, road_type=?, status=?, notes=? WHERE id=?')->execute($params);
        } else {
            $db->prepare('INSERT INTO network_routes (route_code, name, origin_city_id, destination_city_id, distance_km, duration_min, road_type, status, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')->execute($params);
        }
        admin_schema_log_activity($db, $userId, 'Network route saved: ' . $code, 'info');
        route_api_json(200, ['success' => true]);
    }

    if ($method === 'POST' && $action === 'distance_save') {
        $id = (int) ($input['id'] ?? 0);
        if ($id <= 0) {
            route_api_json(400, ['success' => false, 'error' => 'Route id is required']);
        }
        $db->prepare('UPDATE network_routes SET distance_km=?, duration_min=?, road_type=? WHERE id=?')->execute([
            isset($input['distance_km']) && $input['distance_km'] !== '' ? (float) $input['distance_km'] : null,
            isset($input['duration_min']) && $input['duration_min'] !== '' ? (int) $input['duration_min'] : null,
            trim((string) ($input['road_type'] ?? 'highway')),
            $id,
        ]);
        route_api_json(200, ['success' => true]);
    }

    if ($method === 'POST' && $action === 'cost_save') {
        $routeId = (int) ($input['route_id'] ?? 0);
        $label = trim((string) ($input['label'] ?? ''));
        if ($routeId <= 0 || $label === '') {
            route_api_json(400, ['success' => false, 'error' => 'Route and label are required']);
        }
        $params = [
            $routeId,
            trim((string) ($input['cost_type'] ?? 'operating')),
            $label,
            (float) ($input['amount'] ?? 0),
            trim((string) ($input['currency_code'] ?? 'XOF')),
            trim((string) ($input['notes'] ?? '')) ?: null,
        ];
        $id = isset($input['id']) ? (int) $input['id'] : 0;
        if ($id > 0) {
            $params[] = $id;
            $db->prepare('UPDATE network_route_costs SET route_id=?, cost_type=?, label=?, amount=?, currency_code=?, notes=? WHERE id=?')->execute($params);
        } else {
            $db->prepare('INSERT INTO network_route_costs (route_id, cost_type, label, amount, currency_code, notes) VALUES (?, ?, ?, ?, ?, ?)')->execute($params);
        }
        route_api_json(200, ['success' => true]);
    }

    route_api_json(400, ['success' => false, 'error' => 'Unknown action']);
} catch (PDOException $e) {
    error_log('route_manager: ' . $e->getMessage());
    route_api_json(500, ['success' => false, 'error' => 'Route operation failed']);
}
