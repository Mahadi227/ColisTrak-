<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/Core/Auth.php';
require_once __DIR__ . '/../../app/Services/BranchPortalService.php';

use App\Services\BranchPortalService;

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$API_SECURITY = ['auth' => true, 'portal' => 'branch', 'rate_limit' => 'api'];
require_once __DIR__ . '/_api_bootstrap.php';

$db = Database::connect();
$roleSlug = (string) ($_SESSION['role_slug'] ?? $_SESSION['role'] ?? '');
$agencyId = isset($_SESSION['agency_id']) ? (int) $_SESSION['agency_id'] : 0;
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$input = json_decode(file_get_contents('php://input') ?: '', true) ?? $_POST;

function branch_api_json(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function branch_api_require_access(): int
{
    $roleSlug = (string) ($_SESSION['role_slug'] ?? $_SESSION['role'] ?? '');
    $agencyId = isset($_SESSION['agency_id']) ? (int) $_SESSION['agency_id'] : 0;

    if (!BranchPortalService::canAccessPortal($roleSlug) || $agencyId <= 0) {
        branch_api_json(403, ['success' => false, 'error' => 'Access denied']);
    }

    $db = Database::connect();
    if (BranchPortalService::resolveBranchContext($db, $agencyId) === null) {
        branch_api_json(403, ['success' => false, 'error' => 'Not a branch agency']);
    }

    return $agencyId;
}

try {
    $branchId = branch_api_require_access();

    if ($method === 'GET') {
        switch ($action) {
            case 'dashboard':
                branch_api_json(200, [
                    'success' => true,
                    'kpis' => BranchPortalService::dashboardKpis($db, $branchId),
                    'breakdown' => BranchPortalService::statusBreakdown($db, $branchId),
                    'activity' => BranchPortalService::recentActivity($db, $branchId),
                ]);

            case 'performance':
                $days = (int) ($_GET['days'] ?? 30);
                branch_api_json(200, [
                    'success' => true,
                    'metrics' => BranchPortalService::performanceMetrics($db, $branchId, $days),
                    'trend' => BranchPortalService::statusBreakdown($db, $branchId),
                ]);

            case 'staff':
                $q = trim((string) ($_GET['q'] ?? ''));
                branch_api_json(200, [
                    'success' => true,
                    'rows' => BranchPortalService::listStaff($db, $branchId, $q !== '' ? $q : null),
                ]);

            case 'drivers':
                branch_api_json(200, [
                    'success' => true,
                    'drivers' => BranchPortalService::listDrivers($db, $branchId),
                    'missions' => BranchPortalService::listShipments($db, $branchId, 'scheduled'),
                ]);

            case 'parcels':
                $status = trim((string) ($_GET['status'] ?? 'all'));
                $q = trim((string) ($_GET['q'] ?? ''));
                branch_api_json(200, [
                    'success' => true,
                    'rows' => BranchPortalService::listParcels(
                        $db,
                        $branchId,
                        $status !== 'all' ? $status : null,
                        $q !== '' ? $q : null
                    ),
                ]);

            case 'shipments':
                $status = trim((string) ($_GET['status'] ?? 'all'));
                branch_api_json(200, [
                    'success' => true,
                    'rows' => BranchPortalService::listShipments(
                        $db,
                        $branchId,
                        $status !== 'all' ? $status : null
                    ),
                ]);

            case 'customers':
                $q = trim((string) ($_GET['q'] ?? ''));
                branch_api_json(200, [
                    'success' => true,
                    'rows' => BranchPortalService::listCustomers($db, $branchId, $q !== '' ? $q : null),
                ]);

            case 'operations':
                branch_api_json(200, [
                    'success' => true,
                    'ops' => BranchPortalService::dailyOperations($db, $branchId),
                    'activity' => BranchPortalService::recentActivity($db, $branchId, 20),
                ]);

            case 'live_map':
                branch_api_json(200, [
                    'success' => true,
                    'vehicles' => BranchPortalService::listVehiclesForMap($db, $branchId),
                ]);

            case 'reports':
                branch_api_json(200, [
                    'success' => true,
                    'kpis' => BranchPortalService::dashboardKpis($db, $branchId),
                    'performance' => BranchPortalService::performanceMetrics($db, $branchId, 30),
                    'operations' => BranchPortalService::dailyOperations($db, $branchId),
                ]);

            case 'notifications':
                $userId = (int) ($_SESSION['user_id'] ?? 0);
                $rows = [];
                try {
                    $stmt = $db->prepare('
                        SELECT id, title, message, is_read, created_at
                        FROM notifications
                        WHERE user_id = ?
                        ORDER BY created_at DESC
                        LIMIT 50
                    ');
                    $stmt->execute([$userId]);
                    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
                } catch (Throwable) {
                }
                branch_api_json(200, ['success' => true, 'rows' => $rows]);

            default:
                branch_api_json(400, ['success' => false, 'error' => 'Unknown action']);
        }
    }

    if ($method === 'POST') {
        switch ($action) {
            case 'assign_driver':
                $missionId = (int) ($input['mission_id'] ?? 0);
                $driverId = (int) ($input['driver_id'] ?? 0);
                $result = BranchPortalService::assignDriverToMission($db, $branchId, $missionId, $driverId);
                branch_api_json($result['success'] ? 200 : 400, array_merge(['success' => $result['success']], $result));

            case 'mark_notification_read':
                $notifId = (int) ($input['id'] ?? 0);
                $userId = (int) ($_SESSION['user_id'] ?? 0);
                if ($notifId > 0) {
                    $stmt = $db->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?');
                    $stmt->execute([$notifId, $userId]);
                }
                branch_api_json(200, ['success' => true]);

            case 'mark_all_notifications_read':
                $userId = (int) ($_SESSION['user_id'] ?? 0);
                $stmt = $db->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?');
                $stmt->execute([$userId]);
                branch_api_json(200, ['success' => true]);

            default:
                branch_api_json(400, ['success' => false, 'error' => 'Unknown action']);
        }
    }

    branch_api_json(405, ['success' => false, 'error' => 'Method not allowed']);
} catch (Throwable $e) {
    branch_api_json(500, ['success' => false, 'error' => $e->getMessage()]);
}
