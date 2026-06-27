<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/Core/Auth.php';
require_once __DIR__ . '/../../app/Services/AgentPortalService.php';
require_once __DIR__ . '/../../app/Services/CustomerService.php';

use App\Authorization\AuthorizationService;
use App\Services\AgentPortalService;

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Methods: GET, POST, PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$API_SECURITY = ['auth' => true, 'portal' => 'agent', 'rate_limit' => 'api'];
require_once __DIR__ . '/_api_bootstrap.php';

$db = Database::connect();
$customerService = new CustomerService();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$input = json_decode(file_get_contents('php://input') ?: '', true) ?? $_POST;

function agent_api_json(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function agent_api_require_access(): int
{
    $roleSlug = (string) ($_SESSION['role_slug'] ?? $_SESSION['role'] ?? '');
    $agencyId = isset($_SESSION['agency_id']) ? (int) $_SESSION['agency_id'] : 0;

    if (!AgentPortalService::canAccessPortal($roleSlug) || $agencyId <= 0) {
        agent_api_json(403, ['success' => false, 'error' => 'Access denied']);
    }

    $db = Database::connect();
    if (AgentPortalService::resolveAgencyContext($db, $agencyId) === null) {
        agent_api_json(403, ['success' => false, 'error' => 'Invalid agency']);
    }

    return $agencyId;
}

function agent_api_can_create(): bool
{
    return AuthorizationService::make()->can('create_parcel');
}

function agent_api_has_column(PDO $db, string $column): bool
{
    static $cache = [];
    if (array_key_exists($column, $cache)) {
        return $cache[$column];
    }
    try {
        $cache[$column] = (bool) $db->query('SHOW COLUMNS FROM parcels LIKE ' . $db->quote($column))->fetch();
    } catch (PDOException) {
        $cache[$column] = false;
    }

    return $cache[$column];
}

function agent_api_history_table(PDO $db): string
{
    static $table = null;
    if ($table !== null) {
        return $table;
    }
    try {
        $table = $db->query("SHOW TABLES LIKE 'parcel_status_history'")->fetch()
            ? 'parcel_status_history'
            : 'parcel_tracking_history';
    } catch (PDOException) {
        $table = 'parcel_tracking_history';
    }

    return $table;
}

function agent_api_insert_history(PDO $db, int $parcelId, string $status, string $notes, ?int $handledBy): void
{
    $table = agent_api_history_table($db);
    if ($table === 'parcel_status_history') {
        $stmt = $db->prepare('
            INSERT INTO parcel_status_history (parcel_id, from_status, to_status, notes, handled_by)
            VALUES (:parcel_id, NULL, :status, :notes, :handled_by)
        ');
    } else {
        $stmt = $db->prepare('
            INSERT INTO parcel_tracking_history (parcel_id, status, notes, handled_by)
            VALUES (:parcel_id, :status, :notes, :handled_by)
        ');
    }
    $stmt->execute([
        'parcel_id' => $parcelId,
        'status' => $status,
        'notes' => $notes,
        'handled_by' => $handledBy,
    ]);
}

try {
    $agencyId = agent_api_require_access();
    $userId = (int) ($_SESSION['user_id'] ?? 0);

    if ($method === 'GET') {
        switch ($action) {
            case 'dashboard':
                agent_api_json(200, [
                    'success' => true,
                    'kpis' => AgentPortalService::dashboardKpis($db, $agencyId),
                    'recent' => AgentPortalService::listParcels($db, $agencyId),
                ]);

            case 'recent_parcels':
                agent_api_json(200, [
                    'success' => true,
                    'rows' => array_slice(AgentPortalService::lookupRecent($db, $agencyId), 0, 10),
                ]);

            case 'destinations':
                agent_api_json(200, [
                    'success' => true,
                    'rows' => AgentPortalService::listDestinationAgencies($db, $agencyId),
                ]);

            case 'lookup':
                $code = trim((string) ($_GET['code'] ?? ''));
                $parcel = AgentPortalService::lookupParcel($db, $agencyId, $code);
                if (!$parcel) {
                    agent_api_json(404, ['success' => false, 'error' => 'Not found']);
                }
                agent_api_json(200, ['success' => true, 'parcel' => $parcel]);

            case 'history':
                $code = trim((string) ($_GET['code'] ?? ''));
                $parcelId = (int) ($_GET['parcel_id'] ?? 0);
                if ($parcelId <= 0 && $code !== '') {
                    $p = AgentPortalService::lookupParcel($db, $agencyId, $code);
                    $parcelId = $p ? (int) $p['id'] : 0;
                }
                if ($parcelId <= 0) {
                    agent_api_json(400, ['success' => false, 'error' => 'Parcel required']);
                }
                $parcel = AgentPortalService::lookupParcelById($db, $agencyId, $parcelId);
                agent_api_json(200, [
                    'success' => true,
                    'parcel' => $parcel,
                    'history' => AgentPortalService::parcelHistory($db, $agencyId, $parcelId),
                ]);

            case 'customers':
                $q = trim((string) ($_GET['q'] ?? ''));
                if (!$customerService->isEnabled()) {
                    agent_api_json(200, ['success' => true, 'rows' => []]);
                }
                agent_api_json(200, [
                    'success' => true,
                    'rows' => $customerService->search($q, 30),
                ]);

            case 'delivery_requests':
                $status = trim((string) ($_GET['status'] ?? 'all'));
                agent_api_json(200, [
                    'success' => true,
                    'rows' => AgentPortalService::listDeliveryRequests($db, $agencyId, $status),
                ]);

            case 'notifications':
                $rows = [];
                try {
                    $stmt = $db->prepare('SELECT id, title, message, is_read, created_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 40');
                    $stmt->execute([$userId]);
                    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
                } catch (Throwable) {
                }
                agent_api_json(200, ['success' => true, 'rows' => $rows]);

            default:
                agent_api_json(400, ['success' => false, 'error' => 'Unknown action']);
        }
    }

    if ($method === 'POST') {
        switch ($action) {
            case 'register_customer':
                if (!agent_api_can_create()) {
                    agent_api_json(403, ['success' => false, 'error' => 'Permission denied']);
                }
                if (!$customerService->isEnabled()) {
                    agent_api_json(503, ['success' => false, 'error' => 'Customer module not enabled']);
                }
                $result = $customerService->findOrCreate([
                    'full_name' => trim((string) ($input['full_name'] ?? '')),
                    'phone' => trim((string) ($input['phone'] ?? '')),
                    'email' => trim((string) ($input['email'] ?? '')),
                    'type' => $input['type'] ?? 'individual',
                    'address_line1' => $input['address_line1'] ?? '',
                    'city' => $input['city'] ?? '',
                    'preferred_agency_id' => $agencyId,
                ], $userId);
                agent_api_json($result['success'] ? 200 : 400, $result);

            case 'create_parcel':
                if (!agent_api_can_create()) {
                    agent_api_json(403, ['success' => false, 'error' => 'Permission denied']);
                }

                $_POST = array_merge($_POST, is_array($input) ? $input : []);
                $_POST['origin_agency_id'] = (string) $agencyId;

                foreach (['receiver_name', 'receiver_phone', 'receiver_address', 'destination_agency_id', 'weight_kg'] as $field) {
                    if (empty($_POST[$field])) {
                        agent_api_json(400, ['success' => false, 'error' => "Missing: {$field}"]);
                    }
                }

                $trackingNumber = 'COL-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));
                $barcodeValue = AgentPortalService::generateBarcodeValue($db, $agencyId);
                $handledBy = $userId;

                if ($customerService->isEnabled()) {
                    $sender = $customerService->resolveSenderFromPayload($_POST, $handledBy);
                    if (!$sender['success']) {
                        agent_api_json(400, ['success' => false, 'error' => $sender['error'] ?? 'Sender required']);
                    }
                    $customerId = (int) $sender['customer_id'];
                    $customer = $customerService->findById($customerId);

                    $columns = ['tracking_number', 'sender_customer_id', 'receiver_name', 'receiver_phone', 'receiver_address',
                        'origin_agency_id', 'destination_agency_id', 'weight_kg', 'status', 'current_agency_id'];
                    $values = [':tracking_number', ':sender_customer_id', ':receiver_name', ':receiver_phone', ':receiver_address',
                        ':origin_agency_id', ':destination_agency_id', ':weight_kg', "'pending'", ':current_agency_id'];
                    $params = [
                        'tracking_number' => $trackingNumber,
                        'sender_customer_id' => $customerId,
                        'receiver_name' => trim((string) $_POST['receiver_name']),
                        'receiver_phone' => trim((string) $_POST['receiver_phone']),
                        'receiver_address' => trim((string) $_POST['receiver_address']),
                        'origin_agency_id' => $agencyId,
                        'destination_agency_id' => (int) $_POST['destination_agency_id'],
                        'weight_kg' => (float) $_POST['weight_kg'],
                        'current_agency_id' => $agencyId,
                    ];

                    if (agent_api_has_column($db, 'barcode_value')) {
                        $columns[] = 'barcode_value';
                        $values[] = ':barcode_value';
                        $params['barcode_value'] = $barcodeValue;
                    }
                    if (agent_api_has_column($db, 'sender_name') && $customer) {
                        $columns[] = 'sender_name';
                        $values[] = ':sender_name';
                        $params['sender_name'] = $customer['full_name'];
                    }
                    if (agent_api_has_column($db, 'notes') && !empty($_POST['notes'])) {
                        $columns[] = 'notes';
                        $values[] = ':notes';
                        $params['notes'] = $_POST['notes'];
                    }

                    $sql = 'INSERT INTO parcels (' . implode(', ', $columns) . ') VALUES (' . implode(', ', $values) . ')';
                    $stmt = $db->prepare($sql);
                    $stmt->execute($params);
                } else {
                    agent_api_json(400, ['success' => false, 'error' => 'Customer module required']);
                }

                $parcelId = (int) $db->lastInsertId();
                agent_api_insert_history($db, $parcelId, 'pending', 'Parcel created at agent desk', $handledBy);

                $parcel = AgentPortalService::lookupParcelById($db, $agencyId, $parcelId);
                agent_api_json(201, [
                    'success' => true,
                    'parcel_id' => $parcelId,
                    'tracking_number' => $trackingNumber,
                    'barcode_value' => $barcodeValue,
                    'qr_url' => 'https://api.qrserver.com/v1/create-qr-code/?size=280x280&data=' . rawurlencode($trackingNumber),
                    'parcel' => $parcel,
                ]);

            case 'delivery_request':
                $result = AgentPortalService::createDeliveryRequest($db, $agencyId, $userId, $input);
                agent_api_json($result['success'] ? 201 : 400, $result);

            case 'mark_notification_read':
                $notifId = (int) ($input['id'] ?? 0);
                if ($notifId > 0) {
                    $stmt = $db->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?');
                    $stmt->execute([$notifId, $userId]);
                }
                agent_api_json(200, ['success' => true]);

            case 'mark_all_notifications_read':
                $stmt = $db->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?');
                $stmt->execute([$userId]);
                agent_api_json(200, ['success' => true]);

            default:
                agent_api_json(400, ['success' => false, 'error' => 'Unknown action']);
        }
    }

    if ($method === 'PUT') {
        if ($action === 'update_status') {
            if (!AuthorizationService::make()->can('update_parcel_status')) {
                agent_api_json(403, ['success' => false, 'error' => 'Permission denied']);
            }
            $parcelId = (int) ($input['id'] ?? 0);
            $status = trim((string) ($input['status'] ?? ''));
            if ($parcelId <= 0 || $status === '') {
                agent_api_json(400, ['success' => false, 'error' => 'id and status required']);
            }
            $parcel = AgentPortalService::lookupParcelById($db, $agencyId, $parcelId);
            if (!$parcel) {
                agent_api_json(403, ['success' => false, 'error' => 'Parcel not found']);
            }
            $stmt = $db->prepare('UPDATE parcels SET status = ?, updated_at = NOW() WHERE id = ?');
            $stmt->execute([$status, $parcelId]);
            agent_api_insert_history($db, $parcelId, $status, 'Status updated at agent desk', $userId);
            agent_api_json(200, ['success' => true]);
        }

        if ($action === 'delivery_request_status') {
            $requestId = (int) ($input['id'] ?? 0);
            $status = trim((string) ($input['status'] ?? ''));
            $result = AgentPortalService::updateDeliveryRequestStatus($db, $agencyId, $requestId, $status);
            agent_api_json($result['success'] ? 200 : 400, $result);
        }

        agent_api_json(400, ['success' => false, 'error' => 'Unknown action']);
    }

    agent_api_json(405, ['success' => false, 'error' => 'Method not allowed']);
} catch (Throwable $e) {
    agent_api_json(500, ['success' => false, 'error' => $e->getMessage()]);
}
