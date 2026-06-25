<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/Core/Auth.php';
require_once __DIR__ . '/../../app/Services/AdminSchema.php';
require_once __DIR__ . '/../includes/admin_layout.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

Auth::requireLogin();

if (!admin_can_view_logs()) {
    logs_api_json(403, ['success' => false, 'error' => 'Insufficient permissions']);
}

$db = Database::connect();
admin_schema_ensure_account_tables($db);

$action = $_GET['action'] ?? null;

function logs_api_json(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

/** @return array{clause: string, params: array<int, mixed>} */
function logs_api_user_scope(PDO $db): array
{
    $role = $_SESSION['role'] ?? '';
    if (in_array($role, ['super_admin', 'admin'], true)) {
        return ['clause' => '', 'params' => []];
    }

    $agencyId = isset($_SESSION['agency_id']) ? (int) $_SESSION['agency_id'] : null;
    if (!$agencyId || !admin_schema_has_column($db, 'users', 'agency_id')) {
        return ['clause' => ' AND al.user_id = ?', 'params' => [(int) ($_SESSION['user_id'] ?? 0)]];
    }

    return [
        'clause' => ' AND (u.agency_id = ? OR al.user_id = ?)',
        'params' => [$agencyId, (int) ($_SESSION['user_id'] ?? 0)],
    ];
}

try {
    if ($action === 'activity') {
        if (!admin_schema_has_table($db, 'activity_logs')) {
            logs_api_json(200, ['success' => true, 'rows' => [], 'stats' => ['total' => 0]]);
        }

        $level = trim((string) ($_GET['level'] ?? ''));
        $userFilter = isset($_GET['user_id']) ? (int) $_GET['user_id'] : 0;
        $search = trim((string) ($_GET['q'] ?? ''));
        $scope = logs_api_user_scope($db);

        $sql = "
            SELECT al.id, al.description, al.log_level, al.context, al.ip_address, al.created_at,
                   CONCAT(u.first_name, ' ', u.last_name) AS user_name, u.email AS user_email
            FROM activity_logs al
            LEFT JOIN users u ON al.user_id = u.id
            WHERE 1=1{$scope['clause']}
        ";
        $params = $scope['params'];

        if ($level !== '' && in_array($level, ['info', 'warning', 'error'], true)) {
            $sql .= ' AND al.log_level = ?';
            $params[] = $level;
        }

        if ($userFilter > 0) {
            $sql .= ' AND al.user_id = ?';
            $params[] = $userFilter;
        }

        if ($search !== '') {
            $sql .= ' AND al.description LIKE ?';
            $params[] = '%' . $search . '%';
        }

        $sql .= ' ORDER BY al.created_at DESC LIMIT 200';

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll() ?: [];

        logs_api_json(200, [
            'success' => true,
            'rows' => $rows,
            'stats' => ['total' => count($rows)],
        ]);
    }

    if ($action === 'audit') {
        if (!admin_schema_has_table($db, 'audit_logs')) {
            logs_api_json(200, ['success' => true, 'rows' => [], 'stats' => ['total' => 0]]);
        }

        $actionFilter = trim((string) ($_GET['action_filter'] ?? ''));
        $entityType = trim((string) ($_GET['entity_type'] ?? ''));
        $userFilter = isset($_GET['user_id']) ? (int) $_GET['user_id'] : 0;
        $search = trim((string) ($_GET['q'] ?? ''));

        $role = $_SESSION['role'] ?? '';
        $sql = "
            SELECT al.id, al.action, al.auditable_type, al.auditable_id,
                   al.old_values, al.new_values, al.ip_address, al.user_agent, al.created_at,
                   CONCAT(u.first_name, ' ', u.last_name) AS user_name,
                   ag.name AS agency_name
            FROM audit_logs al
            LEFT JOIN users u ON al.user_id = u.id
            LEFT JOIN agencies ag ON al.agency_id = ag.id
            WHERE 1=1
        ";
        $params = [];

        if (!in_array($role, ['super_admin', 'admin'], true)) {
            $agencyId = isset($_SESSION['agency_id']) ? (int) $_SESSION['agency_id'] : null;
            if ($agencyId) {
                $sql .= ' AND al.agency_id = ?';
                $params[] = $agencyId;
            } else {
                $sql .= ' AND al.user_id = ?';
                $params[] = (int) ($_SESSION['user_id'] ?? 0);
            }
        }

        if ($actionFilter !== '') {
            $sql .= ' AND al.action LIKE ?';
            $params[] = $actionFilter . '%';
        }

        if ($entityType !== '') {
            $sql .= ' AND al.auditable_type = ?';
            $params[] = $entityType;
        }

        if ($userFilter > 0) {
            $sql .= ' AND al.user_id = ?';
            $params[] = $userFilter;
        }

        if ($search !== '') {
            $sql .= ' AND (al.action LIKE ? OR al.auditable_type LIKE ?)';
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
        }

        $sql .= ' ORDER BY al.created_at DESC LIMIT 200';

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll() ?: [];

        logs_api_json(200, [
            'success' => true,
            'rows' => $rows,
            'stats' => ['total' => count($rows)],
        ]);
    }

    logs_api_json(400, ['success' => false, 'error' => 'Unknown action']);
} catch (PDOException $e) {
    error_log('logs_manager: ' . $e->getMessage());
    logs_api_json(500, ['success' => false, 'error' => 'Logs operation failed']);
}
