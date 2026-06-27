<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/Core/Auth.php';
require_once __DIR__ . '/../../app/Services/CashierPortalService.php';

use App\Authorization\AuthorizationService;
use App\Services\CashierPortalService;

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Methods: GET, POST, PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$API_SECURITY = ['auth' => true, 'portal' => 'cashier', 'rate_limit' => 'api'];
require_once __DIR__ . '/_api_bootstrap.php';

$db = Database::connect();
CashierPortalService::ensureTables($db);
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$input = json_decode(file_get_contents('php://input') ?: '', true) ?? $_POST;

function cashier_api_json(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function cashier_api_require_access(): array
{
    $roleSlug = (string) ($_SESSION['role_slug'] ?? $_SESSION['role'] ?? '');
    $agencyId = isset($_SESSION['agency_id']) ? (int) $_SESSION['agency_id'] : 0;
    $userId = (int) ($_SESSION['user_id'] ?? 0);

    if (!CashierPortalService::canAccessPortal($roleSlug) || $agencyId <= 0) {
        cashier_api_json(403, ['success' => false, 'error' => 'Access denied']);
    }

    $db = Database::connect();
    if (CashierPortalService::resolveAgencyContext($db, $agencyId) === null) {
        cashier_api_json(403, ['success' => false, 'error' => 'Invalid agency']);
    }

    return ['agency_id' => $agencyId, 'user_id' => $userId, 'db' => $db];
}

function cashier_api_can_receive(): bool
{
    return AuthorizationService::make()->cashier()->canReceivePayment();
}

try {
    $ctx = cashier_api_require_access();
    $agencyId = $ctx['agency_id'];
    $userId = $ctx['user_id'];
    $db = $ctx['db'];

    if ($method === 'GET') {
        switch ($action) {
            case 'dashboard':
                cashier_api_json(200, [
                    'success' => true,
                    'kpis' => CashierPortalService::dashboardKpis($db, $agencyId),
                    'register' => CashierPortalService::currentRegisterSession($db, $agencyId, $userId),
                ]);

            case 'lookup_parcel':
                $code = trim((string) ($_GET['code'] ?? ''));
                $parcel = CashierPortalService::lookupParcelForPayment($db, $agencyId, $code);
                if (!$parcel) {
                    cashier_api_json(404, ['success' => false, 'error' => 'Parcel not found']);
                }
                cashier_api_json(200, ['success' => true, 'parcel' => $parcel]);

            case 'payment_history':
                $q = trim((string) ($_GET['q'] ?? ''));
                cashier_api_json(200, [
                    'success' => true,
                    'rows' => CashierPortalService::paymentHistory($db, $agencyId, $q !== '' ? $q : null),
                ]);

            case 'payment_detail':
                $paymentId = (int) ($_GET['payment_id'] ?? 0);
                $detail = CashierPortalService::getPaymentDetail($db, $agencyId, $paymentId);
                if (!$detail) {
                    cashier_api_json(404, ['success' => false, 'error' => 'Not found']);
                }
                cashier_api_json(200, ['success' => true, 'payment' => $detail]);

            case 'refund_requests':
                $status = trim((string) ($_GET['status'] ?? 'all'));
                cashier_api_json(200, [
                    'success' => true,
                    'rows' => CashierPortalService::listRefundRequests($db, $agencyId, $status),
                ]);

            case 'register':
                cashier_api_json(200, [
                    'success' => true,
                    'session' => CashierPortalService::currentRegisterSession($db, $agencyId, $userId),
                ]);

            case 'daily_closing':
                $date = trim((string) ($_GET['date'] ?? ''));
                cashier_api_json(200, [
                    'success' => true,
                    'report' => CashierPortalService::dailyClosingReport($db, $agencyId, $date !== '' ? $date : null),
                ]);

            case 'reports':
                $days = (int) ($_GET['days'] ?? 7);
                cashier_api_json(200, [
                    'success' => true,
                    'summary' => CashierPortalService::reportsSummary($db, $agencyId, $days),
                ]);

            case 'notifications':
                $rows = [];
                try {
                    $stmt = $db->prepare('SELECT id, title, message, is_read, created_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 40');
                    $stmt->execute([$userId]);
                    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
                } catch (Throwable) {
                }
                cashier_api_json(200, ['success' => true, 'rows' => $rows]);

            default:
                cashier_api_json(400, ['success' => false, 'error' => 'Unknown action']);
        }
    }

    if ($method === 'POST') {
        switch ($action) {
            case 'receive_payment':
                if (!cashier_api_can_receive()) {
                    cashier_api_json(403, ['success' => false, 'error' => 'Permission denied']);
                }
                $parcelIds = $input['parcel_ids'] ?? [];
                if (!is_array($parcelIds) && !empty($input['parcel_id'])) {
                    $parcelIds = [(int) $input['parcel_id']];
                }
                $result = CashierPortalService::receivePayment(
                    $db,
                    $agencyId,
                    $userId,
                    (float) ($input['amount'] ?? 0),
                    (string) ($input['method'] ?? 'cash'),
                    $parcelIds,
                    $input['transaction_ref'] ?? null,
                    $input['notes'] ?? null
                );
                cashier_api_json($result['success'] ? 201 : 400, $result);

            case 'generate_invoice':
                $paymentId = (int) ($input['payment_id'] ?? 0);
                $result = CashierPortalService::generateInvoice($db, $agencyId, $paymentId, $userId);
                cashier_api_json($result['success'] ? 200 : 400, $result);

            case 'refund_request':
                $result = CashierPortalService::createRefundRequest($db, $agencyId, $userId, $input);
                cashier_api_json($result['success'] ? 201 : 400, $result);

            case 'open_register':
                $float = (float) ($input['opening_float'] ?? 0);
                $session = CashierPortalService::openRegisterSession($db, $agencyId, $userId, $float);
                cashier_api_json(200, ['success' => true, 'session' => $session]);

            case 'close_register':
                $result = CashierPortalService::closeRegisterSession(
                    $db,
                    $agencyId,
                    $userId,
                    (float) ($input['closing_cash'] ?? 0),
                    $input['notes'] ?? null
                );
                cashier_api_json($result['success'] ? 200 : 400, $result);

            case 'mark_notification_read':
                $notifId = (int) ($input['id'] ?? 0);
                if ($notifId > 0) {
                    $db->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?')->execute([$notifId, $userId]);
                }
                cashier_api_json(200, ['success' => true]);

            case 'mark_all_notifications_read':
                $db->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([$userId]);
                cashier_api_json(200, ['success' => true]);

            default:
                cashier_api_json(400, ['success' => false, 'error' => 'Unknown action']);
        }
    }

    cashier_api_json(405, ['success' => false, 'error' => 'Method not allowed']);
} catch (Throwable $e) {
    cashier_api_json(500, ['success' => false, 'error' => $e->getMessage()]);
}
