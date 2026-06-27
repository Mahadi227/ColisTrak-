<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/Core/Auth.php';
require_once __DIR__ . '/../../app/Services/WarehousePortalService.php';

use App\Services\WarehousePortalService;

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Methods: GET, POST, PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$API_SECURITY = ['auth' => true, 'portal' => 'warehouse', 'rate_limit' => 'api'];
require_once __DIR__ . '/_api_bootstrap.php';

$db = Database::connect();
WarehousePortalService::ensureTables($db);
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$input = json_decode(file_get_contents('php://input') ?: '', true) ?? $_POST;

function wh_api_json(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function wh_api_require_access(): array
{
    $roleSlug = (string) ($_SESSION['role_slug'] ?? $_SESSION['role'] ?? '');
    $agencyId = isset($_SESSION['agency_id']) ? (int) $_SESSION['agency_id'] : 0;
    $userId = (int) ($_SESSION['user_id'] ?? 0);

    if (!WarehousePortalService::canAccessPortal($roleSlug) || $agencyId <= 0) {
        wh_api_json(403, ['success' => false, 'error' => 'Access denied']);
    }

    $db = Database::connect();
    if (WarehousePortalService::resolveAgencyContext($db, $agencyId) === null) {
        wh_api_json(403, ['success' => false, 'error' => 'Invalid agency']);
    }

    return ['agencyId' => $agencyId, 'userId' => $userId, 'db' => $db];
}

$ctx = wh_api_require_access();
$agencyId = $ctx['agencyId'];
$userId = $ctx['userId'];
$db = $ctx['db'];

if ($method === 'GET') {
    switch ($action) {
        case 'kpis':
            wh_api_json(200, ['success' => true, 'kpis' => WarehousePortalService::dashboardKpis($db, $agencyId)]);
        case 'lookup':
            $code = trim((string) ($_GET['code'] ?? ''));
            $parcel = WarehousePortalService::lookupParcel($db, $agencyId, $code);
            if (!$parcel) {
                wh_api_json(404, ['success' => false, 'error' => 'Not found']);
            }
            wh_api_json(200, ['success' => true, 'parcel' => $parcel]);
        case 'incoming':
            wh_api_json(200, ['success' => true, 'items' => WarehousePortalService::listIncoming($db, $agencyId)]);
        case 'outgoing':
            wh_api_json(200, ['success' => true, 'items' => WarehousePortalService::listOutgoing($db, $agencyId)]);
        case 'inventory':
            wh_api_json(200, ['success' => true, 'items' => WarehousePortalService::inventory($db, $agencyId)]);
        case 'map':
            wh_api_json(200, ['success' => true, 'items' => WarehousePortalService::warehouseMap($db, $agencyId)]);
        case 'slots':
            wh_api_json(200, ['success' => true, 'items' => WarehousePortalService::listSlots($db, $agencyId)]);
        case 'sort_queue':
            wh_api_json(200, ['success' => true, 'items' => WarehousePortalService::listSortQueue($db, $agencyId)]);
        case 'loading_queue':
            wh_api_json(200, ['success' => true, 'items' => WarehousePortalService::listLoadingQueue($db, $agencyId)]);
        case 'reports':
            $days = max(1, min(30, (int) ($_GET['days'] ?? 7)));
            wh_api_json(200, ['success' => true, 'report' => WarehousePortalService::reports($db, $agencyId, $days)]);
        default:
            wh_api_json(400, ['success' => false, 'error' => 'Unknown action']);
    }
}

if ($method === 'POST') {
    switch ($action) {
        case 'provision':
            $wid = WarehousePortalService::provisionWarehouse($db, $agencyId);
            wh_api_json(200, ['success' => true, 'warehouse_id' => $wid]);
        case 'receive':
            $code = trim((string) ($input['code'] ?? ''));
            $res = WarehousePortalService::receiveIncoming($db, $agencyId, $userId, $code);
            wh_api_json($res['success'] ? 200 : 400, array_merge(['success' => $res['success']], $res));
        case 'dispatch':
            $code = trim((string) ($input['code'] ?? ''));
            $res = WarehousePortalService::markOutgoing($db, $agencyId, $userId, $code);
            wh_api_json($res['success'] ? 200 : 400, array_merge(['success' => $res['success']], $res));
        case 'assign_slot':
            $code = trim((string) ($input['code'] ?? ''));
            $slotId = (int) ($input['slot_id'] ?? 0);
            $res = WarehousePortalService::assignSlot($db, $agencyId, $userId, $code, $slotId);
            wh_api_json($res['success'] ? 200 : 400, array_merge(['success' => $res['success']], $res));
        case 'sort_queue':
            $code = trim((string) ($input['code'] ?? ''));
            $lane = trim((string) ($input['lane'] ?? 'A')) ?: 'A';
            $res = WarehousePortalService::queueSort($db, $agencyId, $userId, $code, $lane);
            wh_api_json($res['success'] ? 200 : 400, array_merge(['success' => $res['success']], $res));
        case 'loading_queue':
            $code = trim((string) ($input['code'] ?? ''));
            $res = WarehousePortalService::queueLoading($db, $agencyId, $userId, $code);
            wh_api_json($res['success'] ? 200 : 400, array_merge(['success' => $res['success']], $res));
        default:
            wh_api_json(400, ['success' => false, 'error' => 'Unknown action']);
    }
}

if ($method === 'PUT') {
    switch ($action) {
        case 'mark_loaded':
            $queueId = (int) ($input['queue_id'] ?? 0);
            $ok = WarehousePortalService::markLoaded($db, $agencyId, $queueId);
            wh_api_json($ok ? 200 : 400, ['success' => $ok]);
        case 'sort_complete':
            $queueId = (int) ($input['queue_id'] ?? 0);
            if ($queueId <= 0) {
                wh_api_json(400, ['success' => false]);
            }
            try {
                $stmt = $db->prepare('UPDATE warehouse_sort_queue SET status = \'sorted\', updated_at = NOW() WHERE id = ? AND agency_id = ?');
                $stmt->execute([$queueId, $agencyId]);
                wh_api_json(200, ['success' => $stmt->rowCount() > 0]);
            } catch (Throwable) {
                wh_api_json(400, ['success' => false]);
            }
        default:
            wh_api_json(400, ['success' => false, 'error' => 'Unknown action']);
    }
}

wh_api_json(405, ['success' => false, 'error' => 'Method not allowed']);
