<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/Core/Auth.php';
require_once __DIR__ . '/../../app/Services/AgencyGeocoder.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/_admin_guard.php';

$db = Database::connect();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? null;
$input = json_decode(file_get_contents('php://input') ?: '', true) ?? $_POST;

function agency_api_json(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

function agency_api_can_manage(): bool
{
    $role = $_SESSION['role'] ?? '';
    return in_array($role, ['super_admin', 'admin'], true);
}

/** @return array{clause: string, params: array<int, mixed>} */
function agency_api_scope(): array
{
    $role = $_SESSION['role'] ?? '';
    $agencyId = isset($_SESSION['agency_id']) ? (int) $_SESSION['agency_id'] : null;

    if (in_array($role, ['super_admin', 'admin'], true) || !$agencyId) {
        return ['clause' => '', 'params' => []];
    }

    return [
        'clause' => ' AND (a.id = ? OR a.parent_agency_id = ?)',
        'params' => [$agencyId, $agencyId],
    ];
}

/** @param array<int, array<string, mixed>> $agencies */
function agency_api_network_stats(array $agencies): array
{
    $hubs = 0;
    $branches = 0;
    $staff = 0;

    foreach ($agencies as $a) {
        $type = (string) ($a['type'] ?? 'branch');
        if ($type === 'hub') {
            $hubs++;
        } elseif ($type === 'branch') {
            $branches++;
        }
        $staff += (int) ($a['staff_count'] ?? 0);
    }

    return [
        'hubs'     => $hubs,
        'branches' => $branches,
        'staff'    => $staff,
        'total'    => count($agencies),
    ];
}

function agency_api_generate_code(PDO $db): string
{
    do {
        $code = 'AG-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
        $stmt = $db->prepare('SELECT 1 FROM agencies WHERE code = ? LIMIT 1');
        $stmt->execute([$code]);
    } while ($stmt->fetch());

    return $code;
}

function agency_api_has_column(PDO $db, string $table, string $column): bool
{
    static $cache = [];
    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }

    try {
        $cache[$key] = (bool) $db->query(
            'SHOW COLUMNS FROM `' . str_replace('`', '', $table) . '` LIKE ' . $db->quote($column)
        )->fetch();
    } catch (PDOException $e) {
        $cache[$key] = false;
    }

    return $cache[$key];
}

function agency_api_count_open_incidents(PDO $db, int $agencyId): int
{
    if (!(bool) $db->query("SHOW TABLES LIKE 'incidents'")->fetch()) {
        return 0;
    }

    if (agency_api_has_column($db, 'incidents', 'agency_id')) {
        $stmt = $db->prepare("SELECT COUNT(*) FROM incidents WHERE agency_id = ? AND status = 'open'");
        $stmt->execute([$agencyId]);
        return (int) $stmt->fetchColumn();
    }

    $joins = [];
    $conditions = [];

    if (agency_api_has_column($db, 'incidents', 'mission_id')
        && (bool) $db->query("SHOW TABLES LIKE 'transport_missions'")->fetch()
        && agency_api_has_column($db, 'transport_missions', 'origin_agency_id')
    ) {
        $joins[] = 'LEFT JOIN transport_missions tm ON i.mission_id = tm.id';
        $conditions[] = 'tm.origin_agency_id = ?';
    }

    if (agency_api_has_column($db, 'incidents', 'parcel_id')
        && agency_api_has_column($db, 'parcels', 'current_agency_id')
    ) {
        $joins[] = 'LEFT JOIN parcels p ON i.parcel_id = p.id';
        $conditions[] = 'p.current_agency_id = ?';
        if (agency_api_has_column($db, 'parcels', 'origin_agency_id')) {
            $conditions[] = 'p.origin_agency_id = ?';
        }
    }

    if (agency_api_has_column($db, 'incidents', 'reported_by')
        && agency_api_has_column($db, 'users', 'agency_id')
    ) {
        $joins[] = 'LEFT JOIN users u ON i.reported_by = u.id';
        $conditions[] = 'u.agency_id = ?';
    }

    if ($conditions === []) {
        return 0;
    }

    $params = [];
    foreach ($conditions as $condition) {
        $params[] = $agencyId;
    }

    $sql = 'SELECT COUNT(DISTINCT i.id) FROM incidents i '
        . implode(' ', array_unique($joins))
        . " WHERE i.status = 'open' AND (" . implode(' OR ', $conditions) . ')';

    $stmt = $db->prepare($sql);
    $stmt->execute($params);

    return (int) $stmt->fetchColumn();
}

function agency_api_fetch_metrics(PDO $db, int $agencyId): array
{
    $metrics = [
        'total_parcels'       => 0,
        'revenue_est'         => 0.0,
        'active_incidents'    => 0,
        'missions_originated' => 0,
    ];

    if (agency_api_has_column($db, 'parcels', 'current_agency_id')) {
        $stmtP = $db->prepare('SELECT COUNT(*) FROM parcels WHERE current_agency_id = ?');
        $stmtP->execute([$agencyId]);
        $metrics['total_parcels'] = (int) $stmtP->fetchColumn();
    }

    if (agency_api_has_column($db, 'parcels', 'origin_agency_id')
        && agency_api_has_column($db, 'parcels', 'weight_kg')
    ) {
        $stmtRev = $db->prepare('SELECT COALESCE(SUM(weight_kg * 15), 0) FROM parcels WHERE origin_agency_id = ?');
        $stmtRev->execute([$agencyId]);
        $metrics['revenue_est'] = (float) $stmtRev->fetchColumn();
    }

    if ((bool) $db->query("SHOW TABLES LIKE 'transport_missions'")->fetch()
        && agency_api_has_column($db, 'transport_missions', 'origin_agency_id')
    ) {
        $stmtM = $db->prepare('SELECT COUNT(*) FROM transport_missions WHERE origin_agency_id = ?');
        $stmtM->execute([$agencyId]);
        $metrics['missions_originated'] = (int) $stmtM->fetchColumn();
    }

    $metrics['active_incidents'] = agency_api_count_open_incidents($db, $agencyId);

    return $metrics;
}

try {
    if ($method === 'GET') {
        if ($action === 'list') {
            $scope = agency_api_scope();
            $stmt = $db->prepare("
                SELECT
                    a.id,
                    a.name,
                    a.code,
                    a.type,
                    a.parent_agency_id,
                    a.city,
                    a.address,
                    a.phone,
                    a.email,
                    a.latitude,
                    a.longitude,
                    p.name AS parent_name,
                    (SELECT COUNT(*) FROM users u WHERE u.agency_id = a.id) AS staff_count
                FROM agencies a
                LEFT JOIN agencies p ON a.parent_agency_id = p.id
                WHERE 1=1{$scope['clause']}
                ORDER BY a.type ASC, a.name ASC
            ");
            $stmt->execute($scope['params']);
            $agencies = $stmt->fetchAll() ?: [];

            agency_api_json(200, [
                'success' => true,
                'stats'   => agency_api_network_stats($agencies),
                'agencies'=> $agencies,
                'can_manage' => agency_api_can_manage(),
            ]);
        }

        if ($action === 'details') {
            $agencyId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
            if ($agencyId <= 0) {
                agency_api_json(400, ['success' => false, 'error' => 'Agency ID required']);
            }

            $scope = agency_api_scope();
            $stmtAg = $db->prepare("
                SELECT a.id, a.name, a.code, a.type, a.parent_agency_id, a.city, a.address, a.phone, a.email
                FROM agencies a
                WHERE a.id = ?{$scope['clause']}
                LIMIT 1
            ");
            $stmtAg->execute(array_merge([$agencyId], $scope['params']));
            $agency = $stmtAg->fetch();
            if (!$agency) {
                agency_api_json(404, ['success' => false, 'error' => 'Agency not found']);
            }

            $stmtUsers = $db->prepare("
                SELECT u.id, u.first_name, u.last_name, u.email, r.name AS role_name
                FROM users u
                JOIN roles r ON u.role_id = r.id
                WHERE u.agency_id = ?
                ORDER BY r.name, u.first_name
            ");
            $stmtUsers->execute([$agencyId]);
            $employees = $stmtUsers->fetchAll() ?: [];

            $stmtUnassigned = $db->prepare("
                SELECT u.id, u.first_name, u.last_name, r.name AS role_name
                FROM users u
                JOIN roles r ON u.role_id = r.id
                WHERE u.agency_id IS NULL OR u.agency_id != ?
                ORDER BY u.first_name, u.last_name
                LIMIT 100
            ");
            $stmtUnassigned->execute([$agencyId]);
            $unassigned = $stmtUnassigned->fetchAll() ?: [];

            agency_api_json(200, [
                'success'    => true,
                'agency'     => $agency,
                'employees'  => $employees,
                'unassigned' => $unassigned,
                'metrics'    => agency_api_fetch_metrics($db, $agencyId),
                'can_manage' => agency_api_can_manage(),
            ]);
        }

        if ($action === 'stats') {
            $scope = agency_api_scope();
            $stmt = $db->prepare("
                SELECT
                    a.id, a.name, a.code, a.type, a.city,
                    (SELECT COUNT(*) FROM users u WHERE u.agency_id = a.id) AS staff_count
                FROM agencies a
                WHERE 1=1{$scope['clause']}
                ORDER BY a.name ASC
            ");
            $stmt->execute($scope['params']);
            $agencies = $stmt->fetchAll() ?: [];

            $ops = [
                'total_parcels'       => 0,
                'revenue_est'         => 0.0,
                'active_incidents'    => 0,
                'missions_originated' => 0,
            ];
            $rows = [];

            foreach ($agencies as $row) {
                $aid = (int) $row['id'];
                $metrics = agency_api_fetch_metrics($db, $aid);
                $ops['total_parcels'] += $metrics['total_parcels'];
                $ops['revenue_est'] += $metrics['revenue_est'];
                $ops['active_incidents'] += $metrics['active_incidents'];
                $ops['missions_originated'] += $metrics['missions_originated'];
                $rows[] = array_merge($row, ['metrics' => $metrics]);
            }

            agency_api_json(200, [
                'success'  => true,
                'stats'    => agency_api_network_stats($agencies),
                'ops'      => $ops,
                'agencies' => $rows,
            ]);
        }

        if ($action === 'performance') {
            $scope = agency_api_scope();
            $stmt = $db->prepare("
                SELECT a.id, a.name, a.code, a.type, a.city
                FROM agencies a
                WHERE 1=1{$scope['clause']}
                ORDER BY a.name ASC
            ");
            $stmt->execute($scope['params']);
            $agencies = $stmt->fetchAll() ?: [];
            $rows = [];

            foreach ($agencies as $row) {
                $aid = (int) $row['id'];
                $metrics = agency_api_fetch_metrics($db, $aid);
                $score = ($metrics['missions_originated'] * 10)
                    + ($metrics['total_parcels'] * 2)
                    + ($metrics['revenue_est'] / 1000)
                    - ($metrics['active_incidents'] * 15);
                $rows[] = array_merge($row, [
                    'metrics' => $metrics,
                    'score'   => round($score, 1),
                ]);
            }

            usort($rows, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);

            agency_api_json(200, [
                'success' => true,
                'rows'    => $rows,
            ]);
        }

        agency_api_json(400, ['success' => false, 'error' => 'Unknown action']);
    }

    if ($method === 'POST') {
        if (!agency_api_can_manage()) {
            agency_api_json(403, ['success' => false, 'error' => 'Insufficient permissions']);
        }

        if ($action === 'create') {
            $name = trim((string) ($input['name'] ?? ''));
            $type = trim((string) ($input['type'] ?? ''));
            $city = trim((string) ($input['city'] ?? ''));
            $parentId = !empty($input['parent_agency_id']) ? (int) $input['parent_agency_id'] : null;

            if ($name === '' || $type === '' || $city === '') {
                agency_api_json(400, ['success' => false, 'error' => 'Name, type and city are required']);
            }

            if (!in_array($type, ['hub', 'branch', 'partner'], true)) {
                agency_api_json(400, ['success' => false, 'error' => 'Invalid agency type']);
            }

            if ($type === 'hub') {
                $parentId = null;
            }

            $code = agency_api_generate_code($db);
            $stmt = $db->prepare("
                INSERT INTO agencies (name, code, type, parent_agency_id, address, city, country, phone)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $name,
                $code,
                $type,
                $parentId,
                trim((string) ($input['address'] ?? '')) ?: null,
                $city,
                trim((string) ($input['country'] ?? 'Ivory Coast')) ?: 'Ivory Coast',
                trim((string) ($input['phone'] ?? '')) ?: null,
            ]);

            $agencyId = (int) $db->lastInsertId();
            agency_geocoder_sync_agency($db, $agencyId);

            agency_api_json(201, [
                'success'   => true,
                'agency_id' => $agencyId,
                'code'      => $code,
            ]);
        }

        if ($action === 'update') {
            $agencyId = isset($input['id']) ? (int) $input['id'] : 0;
            if ($agencyId <= 0) {
                agency_api_json(400, ['success' => false, 'error' => 'Agency ID required']);
            }

            $scope = agency_api_scope();
            $check = $db->prepare("SELECT id FROM agencies a WHERE a.id = ?{$scope['clause']} LIMIT 1");
            $check->execute(array_merge([$agencyId], $scope['params']));
            if (!$check->fetch()) {
                agency_api_json(404, ['success' => false, 'error' => 'Agency not found']);
            }

            $name = trim((string) ($input['name'] ?? ''));
            $type = trim((string) ($input['type'] ?? ''));
            $city = trim((string) ($input['city'] ?? ''));
            $parentId = !empty($input['parent_agency_id']) ? (int) $input['parent_agency_id'] : null;

            if ($name === '' || $type === '' || $city === '') {
                agency_api_json(400, ['success' => false, 'error' => 'Name, type and city are required']);
            }

            if (!in_array($type, ['hub', 'branch', 'partner'], true)) {
                agency_api_json(400, ['success' => false, 'error' => 'Invalid agency type']);
            }

            if ($type === 'hub') {
                $parentId = null;
            }

            $stmt = $db->prepare("
                UPDATE agencies
                SET name = ?, type = ?, parent_agency_id = ?, address = ?, city = ?, phone = ?, email = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $name,
                $type,
                $parentId,
                trim((string) ($input['address'] ?? '')) ?: null,
                $city,
                trim((string) ($input['phone'] ?? '')) ?: null,
                trim((string) ($input['email'] ?? '')) ?: null,
                $agencyId,
            ]);

            agency_geocoder_sync_agency($db, $agencyId);

            agency_api_json(200, ['success' => true, 'agency_id' => $agencyId]);
        }

        if ($action === 'assign_employee') {
            $agencyId = isset($input['agency_id']) ? (int) $input['agency_id'] : 0;
            $userId = isset($input['user_id']) ? (int) $input['user_id'] : 0;

            if ($agencyId <= 0 || $userId <= 0) {
                agency_api_json(400, ['success' => false, 'error' => 'Agency ID and user ID required']);
            }

            $scope = agency_api_scope();
            $check = $db->prepare("SELECT id FROM agencies a WHERE a.id = ?{$scope['clause']} LIMIT 1");
            $check->execute(array_merge([$agencyId], $scope['params']));
            if (!$check->fetch()) {
                agency_api_json(404, ['success' => false, 'error' => 'Agency not found']);
            }

            $stmt = $db->prepare('UPDATE users SET agency_id = ? WHERE id = ?');
            $stmt->execute([$agencyId, $userId]);

            agency_api_json(200, ['success' => true]);
        }

        if ($action === 'unassign_employee') {
            $userId = isset($input['user_id']) ? (int) $input['user_id'] : 0;
            if ($userId <= 0) {
                agency_api_json(400, ['success' => false, 'error' => 'User ID required']);
            }

            $stmt = $db->prepare('UPDATE users SET agency_id = NULL WHERE id = ?');
            $stmt->execute([$userId]);

            agency_api_json(200, ['success' => true]);
        }

        agency_api_json(400, ['success' => false, 'error' => 'Unknown action']);
    }

    agency_api_json(405, ['success' => false, 'error' => 'Method not allowed']);
} catch (PDOException $e) {
    error_log('agency_manager: ' . $e->getMessage());
    agency_api_json(500, ['success' => false, 'error' => 'Agency operation failed']);
}
