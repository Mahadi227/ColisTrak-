<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/Core/Auth.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

Auth::requireLogin();

if (!user_api_can_manage()) {
    user_api_json(403, ['success' => false, 'error' => 'Insufficient permissions']);
}

$db = Database::connect();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? null;
$input = json_decode(file_get_contents('php://input') ?: '', true) ?? $_POST;

function user_api_json(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

function user_api_can_manage(): bool
{
    $role = $_SESSION['role'] ?? '';
    if (in_array($role, ['super_admin', 'admin'], true)) {
        return true;
    }

    return (new Auth())->hasPermission('manage_users');
}

function user_api_is_super_admin(): bool
{
    return ($_SESSION['role'] ?? '') === 'super_admin';
}

/** @return array{clause: string, params: array<int, mixed>} */
function user_api_scope(): array
{
    $role = $_SESSION['role'] ?? '';
    $agencyId = isset($_SESSION['agency_id']) ? (int) $_SESSION['agency_id'] : null;

    if (in_array($role, ['super_admin', 'admin'], true) || !$agencyId) {
        return ['clause' => '', 'params' => []];
    }

    return ['clause' => ' AND u.agency_id = ?', 'params' => [$agencyId]];
}

/** @param array<int, array<string, mixed>> $users */
function user_api_stats(array $users): array
{
    $active = 0;
    $suspended = 0;
    $unassigned = 0;

    foreach ($users as $user) {
        $status = (string) ($user['status'] ?? '');
        if ($status === 'active') {
            $active++;
        }
        if ($status === 'suspended') {
            $suspended++;
        }
        if (empty($user['agency_id'])) {
            $unassigned++;
        }
    }

    return [
        'total'      => count($users),
        'active'     => $active,
        'suspended'  => $suspended,
        'unassigned' => $unassigned,
    ];
}

function user_api_history_table(PDO $db): string
{
    static $table = null;
    if ($table !== null) {
        return $table;
    }

    $table = $db->query("SHOW TABLES LIKE 'parcel_status_history'")->fetch()
        ? 'parcel_status_history'
        : 'parcel_tracking_history';

    return $table;
}

/** @return list<int> */
function user_api_assignable_role_ids(PDO $db): array
{
    $exclude = user_api_is_super_admin() ? ['client'] : ['super_admin', 'client'];
    $placeholders = implode(',', array_fill(0, count($exclude), '?'));

    $stmt = $db->prepare("SELECT id FROM roles WHERE name NOT IN ({$placeholders}) ORDER BY id ASC");
    $stmt->execute($exclude);

    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
}

function user_api_role_allowed(PDO $db, int $roleId): bool
{
    $allowed = user_api_assignable_role_ids($db);
    return in_array($roleId, $allowed, true);
}

/** @return list<array<string, mixed>> */
function user_api_fetch_activity(PDO $db, int $userId): array
{
    $activity = [];
    $historyTable = user_api_history_table($db);

    if ($historyTable === 'parcel_status_history') {
        $stmt = $db->prepare("
            SELECT 'parcel_update' AS type,
                   to_status AS status,
                   COALESCE(notes, CONCAT(from_status, ' → ', to_status)) AS description,
                   created_at
            FROM parcel_status_history
            WHERE handled_by = ?
            ORDER BY created_at DESC
            LIMIT 10
        ");
    } else {
        $stmt = $db->prepare("
            SELECT 'parcel_update' AS type,
                   status,
                   COALESCE(notes, status) AS description,
                   created_at
            FROM parcel_tracking_history
            WHERE handled_by = ?
            ORDER BY created_at DESC
            LIMIT 10
        ");
    }
    $stmt->execute([$userId]);
    $activity = array_merge($activity, $stmt->fetchAll() ?: []);

    $hasMissions = (bool) $db->query("SHOW TABLES LIKE 'transport_missions'")->fetch();
    if ($hasMissions) {
        $stmtM = $db->prepare("
            SELECT 'mission' AS type, status, reference AS description, created_at
            FROM transport_missions
            WHERE driver_id = ?
            ORDER BY created_at DESC
            LIMIT 5
        ");
        $stmtM->execute([$userId]);
        $activity = array_merge($activity, $stmtM->fetchAll() ?: []);
    }

    $hasIncidents = (bool) $db->query("SHOW TABLES LIKE 'incidents'")->fetch();
    if ($hasIncidents) {
        $stmtI = $db->prepare("
            SELECT 'incident' AS type, status,
                   CONCAT(incident_type, ' · ', reference) AS description,
                   created_at
            FROM incidents
            WHERE reported_by = ?
            ORDER BY created_at DESC
            LIMIT 5
        ");
        $stmtI->execute([$userId]);
        $activity = array_merge($activity, $stmtI->fetchAll() ?: []);
    }

    usort($activity, static function (array $a, array $b): int {
        return strtotime((string) $b['created_at']) <=> strtotime((string) $a['created_at']);
    });

    return array_slice($activity, 0, 15);
}

try {
    if ($method === 'GET') {
        if ($action === 'list') {
            $scope = user_api_scope();
            $stmt = $db->prepare("
                SELECT
                    u.id,
                    u.first_name,
                    u.last_name,
                    u.email,
                    u.status,
                    u.agency_id,
                    u.created_at,
                    u.last_login_at,
                    r.id AS role_id,
                    r.name AS role_name,
                    a.name AS agency_name
                FROM users u
                JOIN roles r ON u.role_id = r.id
                LEFT JOIN agencies a ON u.agency_id = a.id
                WHERE r.name NOT IN ('client', 'customer'){$scope['clause']}
                ORDER BY u.created_at DESC
            ");
            $stmt->execute($scope['params']);
            $users = $stmt->fetchAll() ?: [];

            $roleIds = user_api_assignable_role_ids($db);
            $roles = [];
            if ($roleIds !== []) {
                $placeholders = implode(',', array_fill(0, count($roleIds), '?'));
                $stmtRoles = $db->prepare("SELECT id, name, description FROM roles WHERE id IN ({$placeholders}) ORDER BY id ASC");
                $stmtRoles->execute($roleIds);
                $roles = $stmtRoles->fetchAll() ?: [];
            }

            $agencyScope = user_api_scope();
            $agencyClause = str_replace('u.agency_id', 'id', $agencyScope['clause']);
            $stmtAgencies = $db->prepare("SELECT id, name FROM agencies WHERE 1=1{$agencyClause} ORDER BY name ASC");
            $stmtAgencies->execute($agencyScope['params']);
            $agencies = $stmtAgencies->fetchAll() ?: [];

            user_api_json(200, [
                'success'  => true,
                'stats'    => user_api_stats($users),
                'users'    => $users,
                'roles'    => $roles,
                'agencies' => $agencies,
            ]);
        }

        if ($action === 'activity') {
            $userId = isset($_GET['user_id']) ? (int) $_GET['user_id'] : 0;
            if ($userId <= 0) {
                user_api_json(400, ['success' => false, 'error' => 'user_id required']);
            }

            $scope = user_api_scope();
            $check = $db->prepare("
                SELECT u.id
                FROM users u
                JOIN roles r ON u.role_id = r.id
                WHERE u.id = ? AND r.name NOT IN ('client', 'customer'){$scope['clause']}
                LIMIT 1
            ");
            $check->execute(array_merge([$userId], $scope['params']));
            if (!$check->fetch()) {
                user_api_json(404, ['success' => false, 'error' => 'User not found']);
            }

            user_api_json(200, [
                'success'  => true,
                'activity' => user_api_fetch_activity($db, $userId),
            ]);
        }

        user_api_json(400, ['success' => false, 'error' => 'Unknown action']);
    }

    if ($method === 'POST') {
        if ($action === 'create') {
            $firstName = trim((string) ($input['first_name'] ?? ''));
            $lastName = trim((string) ($input['last_name'] ?? ''));
            $email = trim((string) ($input['email'] ?? ''));
            $password = (string) ($input['password'] ?? '');
            $roleId = isset($input['role_id']) ? (int) $input['role_id'] : 0;

            if ($firstName === '' || $lastName === '' || $email === '' || $password === '' || $roleId <= 0) {
                user_api_json(400, ['success' => false, 'error' => 'All fields are required']);
            }

            if (!user_api_role_allowed($db, $roleId)) {
                user_api_json(400, ['success' => false, 'error' => 'Invalid role selection']);
            }

            $stmtCheck = $db->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $stmtCheck->execute([$email]);
            if ($stmtCheck->fetch()) {
                user_api_json(400, ['success' => false, 'error' => 'Email already registered']);
            }

            $agencyId = !empty($input['agency_id']) ? (int) $input['agency_id'] : null;
            if ($agencyId) {
                $agencyScope = user_api_scope();
                $agencyClause = str_replace('u.agency_id', 'id', $agencyScope['clause']);
                $agencyCheck = $db->prepare("SELECT id FROM agencies WHERE id = ?{$agencyClause} LIMIT 1");
                $agencyCheck->execute(array_merge([$agencyId], $agencyScope['params']));
                if (!$agencyCheck->fetch()) {
                    user_api_json(400, ['success' => false, 'error' => 'Agency not in scope']);
                }
            }

            $stmt = $db->prepare("
                INSERT INTO users (role_id, agency_id, first_name, last_name, email, password_hash, status)
                VALUES (?, ?, ?, ?, ?, ?, 'active')
            ");
            $stmt->execute([
                $roleId,
                $agencyId,
                $firstName,
                $lastName,
                $email,
                password_hash($password, PASSWORD_DEFAULT),
            ]);

            user_api_json(201, [
                'success' => true,
                'user_id' => (int) $db->lastInsertId(),
            ]);
        }

        if ($action === 'update_status') {
            $userId = isset($input['user_id']) ? (int) $input['user_id'] : 0;
            $status = trim((string) ($input['status'] ?? ''));

            if ($userId <= 0 || $status === '') {
                user_api_json(400, ['success' => false, 'error' => 'Required fields missing']);
            }

            if (!in_array($status, ['active', 'inactive', 'suspended'], true)) {
                user_api_json(400, ['success' => false, 'error' => 'Invalid status']);
            }

            if ($userId === (int) ($_SESSION['user_id'] ?? 0) && $status !== 'active') {
                user_api_json(400, ['success' => false, 'error' => 'You cannot deactivate your own account']);
            }

            $scope = user_api_scope();
            $check = $db->prepare("
                SELECT u.id
                FROM users u
                JOIN roles r ON u.role_id = r.id
                WHERE u.id = ? AND r.name NOT IN ('client', 'customer'){$scope['clause']}
                LIMIT 1
            ");
            $check->execute(array_merge([$userId], $scope['params']));
            if (!$check->fetch()) {
                user_api_json(404, ['success' => false, 'error' => 'User not found']);
            }

            $stmt = $db->prepare('UPDATE users SET status = ? WHERE id = ?');
            $stmt->execute([$status, $userId]);

            user_api_json(200, ['success' => true]);
        }

        if ($action === 'update_role') {
            $userId = isset($input['user_id']) ? (int) $input['user_id'] : 0;
            $roleId = isset($input['role_id']) ? (int) $input['role_id'] : 0;

            if ($userId <= 0 || $roleId <= 0) {
                user_api_json(400, ['success' => false, 'error' => 'Required fields missing']);
            }

            if ($userId === (int) ($_SESSION['user_id'] ?? 0)) {
                user_api_json(400, ['success' => false, 'error' => 'You cannot change your own role']);
            }

            if (!user_api_role_allowed($db, $roleId)) {
                user_api_json(400, ['success' => false, 'error' => 'Invalid role selection']);
            }

            $scope = user_api_scope();
            $check = $db->prepare("
                SELECT u.id
                FROM users u
                JOIN roles r ON u.role_id = r.id
                WHERE u.id = ? AND r.name NOT IN ('client', 'customer'){$scope['clause']}
                LIMIT 1
            ");
            $check->execute(array_merge([$userId], $scope['params']));
            if (!$check->fetch()) {
                user_api_json(404, ['success' => false, 'error' => 'User not found']);
            }

            $stmt = $db->prepare('UPDATE users SET role_id = ? WHERE id = ?');
            $stmt->execute([$roleId, $userId]);

            user_api_json(200, ['success' => true]);
        }

        user_api_json(400, ['success' => false, 'error' => 'Unknown action']);
    }

    user_api_json(405, ['success' => false, 'error' => 'Method not allowed']);
} catch (PDOException $e) {
    user_api_json(500, ['success' => false, 'error' => 'User operation failed']);
}
