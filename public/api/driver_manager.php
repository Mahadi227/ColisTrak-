<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/Core/Auth.php';
require_once __DIR__ . '/../../app/Services/DriverSchema.php';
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
driver_schema_ensure_tables($db);

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? null;
$input = json_decode(file_get_contents('php://input') ?: '', true) ?? $_POST;
$canManage = driver_schema_can_manage();
$roleClause = driver_schema_role_clause($db);
$roleParams = driver_schema_role_params();

function driver_api_json(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function driver_api_is_driver(PDO $db, int $userId): bool
{
    $roleClause = driver_schema_role_clause($db);
    $roleParams = array_merge([$userId], driver_schema_role_params());
    $stmt = $db->prepare("
        SELECT 1 FROM users u
        JOIN roles r ON u.role_id = r.id
        WHERE u.id = ? AND {$roleClause}
        LIMIT 1
    ");
    $stmt->execute($roleParams);
    return (bool) $stmt->fetch();
}

/** @return array<string, mixed> */
function driver_api_metrics(PDO $db, int $driverId): array
{
    $metrics = [
        'missions_total'     => 0,
        'missions_completed' => 0,
        'missions_active'    => 0,
        'parcels_delivered'  => 0,
        'score'              => 0.0,
    ];

    if (!(bool) $db->query("SHOW TABLES LIKE 'transport_missions'")->fetch()) {
        return $metrics;
    }

    $stmt = $db->prepare('
        SELECT status, COUNT(*) AS cnt
        FROM transport_missions
        WHERE driver_id = ?
        GROUP BY status
    ');
    $stmt->execute([$driverId]);
    foreach ($stmt->fetchAll() ?: [] as $row) {
        $cnt = (int) $row['cnt'];
        $metrics['missions_total'] += $cnt;
        if ($row['status'] === 'completed') {
            $metrics['missions_completed'] = $cnt;
        }
        if ($row['status'] === 'in_progress') {
            $metrics['missions_active'] = $cnt;
        }
    }

    if ((bool) $db->query("SHOW TABLES LIKE 'mission_parcels'")->fetch()) {
        $stmtP = $db->prepare("
            SELECT COUNT(*) FROM mission_parcels mp
            JOIN transport_missions m ON mp.mission_id = m.id
            WHERE m.driver_id = ? AND m.status = 'completed'
        ");
        $stmtP->execute([$driverId]);
        $metrics['parcels_delivered'] = (int) $stmtP->fetchColumn();
    }

    $metrics['score'] = round(
        ($metrics['missions_completed'] * 10)
        + ($metrics['parcels_delivered'] * 2)
        + ($metrics['missions_active'] * 3),
        1
    );

    return $metrics;
}

/** @return array<int, array<string, mixed>> */
function driver_api_fetch_drivers(PDO $db): array
{
    $scope = driver_schema_scope();
    $roleClause = driver_schema_role_clause($db);
    $params = array_merge(driver_schema_role_params(), $scope['params']);

    $availJoin = admin_schema_has_table($db, 'driver_availability')
        ? 'LEFT JOIN driver_availability da ON da.user_id = u.id'
        : '';
    $availSelect = admin_schema_has_table($db, 'driver_availability')
        ? ', COALESCE(da.availability_status, \'available\') AS availability_status, da.notes AS availability_notes'
        : ', \'available\' AS availability_status, NULL AS availability_notes';

    $phoneCol = admin_schema_has_column($db, 'users', 'phone') ? ', u.phone' : '';

    $stmt = $db->prepare("
        SELECT u.id, u.first_name, u.last_name, u.email, u.status, u.agency_id,
               u.last_login_at, u.created_at{$phoneCol},
               r.name AS role_name, a.name AS agency_name
               {$availSelect}
        FROM users u
        JOIN roles r ON u.role_id = r.id
        LEFT JOIN agencies a ON u.agency_id = a.id
        {$availJoin}
        WHERE {$roleClause}{$scope['clause']}
        ORDER BY u.first_name, u.last_name
    ");
    $stmt->execute($params);
    $rows = $stmt->fetchAll() ?: [];

    foreach ($rows as &$row) {
        $row['metrics'] = driver_api_metrics($db, (int) $row['id']);
        if (($row['metrics']['missions_active'] ?? 0) > 0 && ($row['availability_status'] ?? '') === 'available') {
            $row['availability_status'] = 'on_mission';
        }
    }
    unset($row);

    return $rows;
}

try {
    if ($method === 'GET' && $action === 'list') {
        $drivers = driver_api_fetch_drivers($db);
        $stats = [
            'total'       => count($drivers),
            'available'   => 0,
            'on_mission'  => 0,
            'off_duty'    => 0,
            'unavailable' => 0,
        ];
        foreach ($drivers as $d) {
            $av = (string) ($d['availability_status'] ?? 'available');
            if (isset($stats[$av])) {
                $stats[$av]++;
            }
        }

        driver_api_json(200, [
            'success'    => true,
            'drivers'    => $drivers,
            'stats'      => $stats,
            'can_manage' => $canManage,
        ]);
    }

    if ($method === 'GET' && $action === 'profile') {
        $driverId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        if ($driverId <= 0 || !driver_api_is_driver($db, $driverId)) {
            driver_api_json(404, ['success' => false, 'error' => 'Driver not found']);
        }

        $scope = driver_schema_scope();
        $roleClause = driver_schema_role_clause($db);
        $params = array_merge(driver_schema_role_params(), [$driverId], $scope['params']);
        $availJoin = admin_schema_has_table($db, 'driver_availability')
            ? 'LEFT JOIN driver_availability da ON da.user_id = u.id' : '';
        $availSelect = admin_schema_has_table($db, 'driver_availability')
            ? ', COALESCE(da.availability_status, \'available\') AS availability_status, da.notes AS availability_notes'
            : ', \'available\' AS availability_status, NULL AS availability_notes';
        $phoneCol = admin_schema_has_column($db, 'users', 'phone') ? ', u.phone' : '';

        $stmt = $db->prepare("
            SELECT u.id, u.first_name, u.last_name, u.email, u.status, u.agency_id,
                   u.last_login_at, u.created_at{$phoneCol},
                   r.name AS role_name, a.name AS agency_name
                   {$availSelect}
            FROM users u
            JOIN roles r ON u.role_id = r.id
            LEFT JOIN agencies a ON u.agency_id = a.id
            {$availJoin}
            WHERE {$roleClause} AND u.id = ?{$scope['clause']}
            LIMIT 1
        ");
        $stmt->execute($params);
        $driver = $stmt->fetch();
        if (!$driver) {
            driver_api_json(404, ['success' => false, 'error' => 'Driver not found']);
        }

        $missions = [];
        if ((bool) $db->query("SHOW TABLES LIKE 'transport_missions'")->fetch()) {
            $stmtM = $db->prepare("
                SELECT m.id, m.reference, m.status, m.departure_time, m.actual_arrival_time, m.created_at,
                       a1.name AS origin_name, a2.name AS destination_name,
                       v.registration_number
                FROM transport_missions m
                JOIN agencies a1 ON m.origin_agency_id = a1.id
                JOIN agencies a2 ON m.destination_agency_id = a2.id
                LEFT JOIN vehicles v ON m.vehicle_id = v.id
                WHERE m.driver_id = ?
                ORDER BY m.created_at DESC
                LIMIT 20
            ");
            $stmtM->execute([$driverId]);
            $missions = $stmtM->fetchAll() ?: [];
        }

        require_once __DIR__ . '/user_manager.php';
        // Can't require user_manager - would execute. Duplicate minimal activity fetch:
        $activity = [];
        if ((bool) $db->query("SHOW TABLES LIKE 'transport_missions'")->fetch()) {
            $stmtA = $db->prepare("
                SELECT 'mission' AS type, status, reference AS description, created_at
                FROM transport_missions WHERE driver_id = ?
                ORDER BY created_at DESC LIMIT 10
            ");
            $stmtA->execute([$driverId]);
            $activity = $stmtA->fetchAll() ?: [];
        }

        driver_api_json(200, [
            'success'  => true,
            'driver'   => $driver,
            'metrics'  => driver_api_metrics($db, $driverId),
            'missions' => $missions,
            'activity' => $activity,
            'can_manage' => $canManage,
        ]);
    }

    if ($method === 'GET' && $action === 'performance') {
        $drivers = driver_api_fetch_drivers($db);
        $rows = [];
        foreach ($drivers as $d) {
            $rows[] = array_merge($d, ['score' => $d['metrics']['score'] ?? 0]);
        }
        usort($rows, static fn (array $a, array $b): int => ($b['score'] <=> $a['score']));

        $totalScore = 0.0;
        foreach ($rows as $row) {
            $totalScore += (float) ($row['score'] ?? 0);
        }

        driver_api_json(200, [
            'success' => true,
            'rows' => $rows,
            'stats' => [
                'drivers' => count($rows),
                'avg_score' => count($rows) > 0 ? round($totalScore / count($rows), 1) : 0,
                'top_score' => count($rows) > 0 ? (float) ($rows[0]['score'] ?? 0) : 0,
            ],
            'can_manage' => $canManage,
        ]);
    }

    if ($method === 'GET' && $action === 'deliveries') {
        if (!(bool) $db->query("SHOW TABLES LIKE 'transport_missions'")->fetch()) {
            driver_api_json(200, ['success' => true, 'rows' => [], 'stats' => ['total' => 0, 'parcels' => 0]]);
        }

        $scope = driver_schema_scope();
        $roleClause = driver_schema_role_clause($db);
        $params = array_merge($scope['params']);

        $sql = "
            SELECT m.id, m.reference, m.status, m.actual_arrival_time, m.created_at,
                   u.first_name, u.last_name, u.id AS driver_id,
                   a1.name AS origin_name, a2.name AS destination_name,
                   v.registration_number,
                   (SELECT COUNT(*) FROM mission_parcels mp WHERE mp.mission_id = m.id) AS parcel_count
            FROM transport_missions m
            JOIN users u ON m.driver_id = u.id
            JOIN roles r ON u.role_id = r.id
            JOIN agencies a1 ON m.origin_agency_id = a1.id
            JOIN agencies a2 ON m.destination_agency_id = a2.id
            LEFT JOIN vehicles v ON m.vehicle_id = v.id
            WHERE {$roleClause} AND m.status = 'completed'
        ";
        if ($scope['clause'] !== '') {
            $sql .= ' AND u.agency_id = ?';
        }
        $sql .= ' ORDER BY m.actual_arrival_time DESC, m.created_at DESC LIMIT 200';

        $stmt = $db->prepare($sql);
        $stmt->execute(array_merge(driver_schema_role_params(), $params));
        $rows = $stmt->fetchAll() ?: [];

        $parcelTotal = 0;
        foreach ($rows as $row) {
            $parcelTotal += (int) ($row['parcel_count'] ?? 0);
        }

        driver_api_json(200, [
            'success' => true,
            'rows' => $rows,
            'stats' => ['total' => count($rows), 'parcels' => $parcelTotal],
            'can_manage' => $canManage,
        ]);
    }

    if ($method === 'GET' && in_array($action, ['availability', 'availability_list'], true)) {
        $drivers = driver_api_fetch_drivers($db);
        $stats = [
            'total'       => count($drivers),
            'available'   => 0,
            'on_mission'  => 0,
            'off_duty'    => 0,
            'unavailable' => 0,
        ];
        foreach ($drivers as $d) {
            $av = (string) ($d['availability_status'] ?? 'available');
            if (isset($stats[$av])) {
                $stats[$av]++;
            }
        }

        driver_api_json(200, [
            'success'    => true,
            'rows'       => $drivers,
            'stats'      => $stats,
            'can_manage' => $canManage,
        ]);
    }

    if ($method === 'POST' && !$canManage) {
        driver_api_json(403, ['success' => false, 'error' => 'Insufficient permissions']);
    }

    if ($method === 'POST' && $action === 'availability') {
        $driverId = (int) ($input['driver_id'] ?? 0);
        $status = trim((string) ($input['availability_status'] ?? ''));
        $valid = ['available', 'on_mission', 'off_duty', 'unavailable'];

        if ($driverId <= 0 || !in_array($status, $valid, true) || !driver_api_is_driver($db, $driverId)) {
            driver_api_json(400, ['success' => false, 'error' => 'Invalid availability update']);
        }

        if (!admin_schema_has_table($db, 'driver_availability')) {
            driver_api_json(500, ['success' => false, 'error' => 'Availability table missing']);
        }

        $notes = trim((string) ($input['notes'] ?? '')) ?: null;
        $db->prepare('
            INSERT INTO driver_availability (user_id, availability_status, notes)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE availability_status = VALUES(availability_status), notes = VALUES(notes)
        ')->execute([$driverId, $status, $notes]);

        admin_schema_log_activity($db, (int) ($_SESSION['user_id'] ?? 0), 'Driver availability updated', 'info', [
            'driver_id' => $driverId,
            'status' => $status,
        ]);

        driver_api_json(200, ['success' => true]);
    }

    driver_api_json(400, ['success' => false, 'error' => 'Unknown action']);
} catch (PDOException $e) {
    error_log('driver_manager: ' . $e->getMessage());
    driver_api_json(500, ['success' => false, 'error' => 'Driver operation failed']);
}
