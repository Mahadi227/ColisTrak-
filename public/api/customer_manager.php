<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/Core/Auth.php';
require_once __DIR__ . '/../../app/Services/CustomerService.php';
require_once __DIR__ . '/../../app/Services/CustomerSchema.php';
require_once __DIR__ . '/../../app/Services/AdminSchema.php';
require_once __DIR__ . '/../includes/admin_layout.php';

header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/_admin_guard.php';

$service = new CustomerService();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? null;
$input = json_decode(file_get_contents('php://input') ?: '', true) ?? $_POST;
$canManage = customer_schema_can_manage();
$userId = (int) ($_SESSION['user_id'] ?? 0);

function customer_api_json(int $status, array $data): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if (!$service->isEnabled()) {
    customer_api_json(503, [
        'success' => false,
        'error'   => 'Customer module not available. Run migration 005_create_customers.sql',
        'enabled' => false,
    ]);
}

try {
    if ($method === 'GET' && $action === 'list') {
        $q = trim((string) ($_GET['q'] ?? ''));
        $result = $service->listCustomers($q);
        customer_api_json(200, [
            'success'    => true,
            'rows'       => $result['rows'],
            'stats'      => $result['stats'],
            'can_manage' => $canManage,
        ]);
    }

    if ($method === 'GET' && in_array($action, ['profile', 'get'], true)) {
        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        if ($id <= 0) {
            customer_api_json(400, ['success' => false, 'error' => 'Customer id required']);
        }
        $customer = $service->findByIdAdmin($id);
        if (!$customer) {
            customer_api_json(404, ['success' => false, 'error' => 'Customer not found']);
        }
        customer_api_json(200, [
            'success'      => true,
            'customer'     => $customer,
            'statistics'   => $service->getCustomerStatistics($id),
            'loyalty'      => $service->getCustomerLoyalty($id),
            'can_manage'   => $canManage,
        ]);
    }

    if ($method === 'GET' && $action === 'shipments') {
        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        if ($id <= 0 || !$service->findByIdAdmin($id)) {
            customer_api_json(404, ['success' => false, 'error' => 'Customer not found']);
        }
        $rows = $service->getCustomerShipments($id);
        customer_api_json(200, [
            'success' => true,
            'rows'    => $rows,
            'stats'   => ['total' => count($rows)],
            'can_manage' => $canManage,
        ]);
    }

    if ($method === 'GET' && $action === 'history') {
        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        if ($id <= 0 || !$service->findByIdAdmin($id)) {
            customer_api_json(404, ['success' => false, 'error' => 'Customer not found']);
        }
        $rows = $service->getCustomerHistory($id);
        customer_api_json(200, [
            'success' => true,
            'rows'    => $rows,
            'stats'   => ['total' => count($rows)],
            'can_manage' => $canManage,
        ]);
    }

    if ($method === 'GET' && $action === 'payments') {
        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        if ($id <= 0 || !$service->findByIdAdmin($id)) {
            customer_api_json(404, ['success' => false, 'error' => 'Customer not found']);
        }
        $rows = $service->getCustomerPayments($id);
        $total = 0.0;
        foreach ($rows as $row) {
            $total += (float) ($row['amount'] ?? 0);
        }
        customer_api_json(200, [
            'success' => true,
            'rows'    => $rows,
            'stats'   => ['total' => count($rows), 'amount' => round($total, 2)],
            'can_manage' => $canManage,
        ]);
    }

    if ($method === 'GET' && $action === 'statistics') {
        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        if ($id <= 0 || !$service->findByIdAdmin($id)) {
            customer_api_json(404, ['success' => false, 'error' => 'Customer not found']);
        }
        customer_api_json(200, [
            'success' => true,
            'stats'   => $service->getCustomerStatistics($id),
            'can_manage' => $canManage,
        ]);
    }

    if ($method === 'GET' && $action === 'loyalty') {
        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        if ($id <= 0 || !$service->findByIdAdmin($id)) {
            customer_api_json(404, ['success' => false, 'error' => 'Customer not found']);
        }
        customer_api_json(200, [
            'success' => true,
            'loyalty' => $service->getCustomerLoyalty($id),
            'can_manage' => $canManage,
        ]);
    }

    if ($method === 'GET' && $action === null) {
        $q = trim((string) ($_GET['q'] ?? ''));
        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

        if ($id > 0) {
            $customer = $service->findById($id) ?? $service->findByIdAdmin($id);
            if (!$customer) {
                customer_api_json(404, ['success' => false, 'error' => 'Customer not found']);
            }
            customer_api_json(200, ['success' => true, 'data' => $customer]);
        }

        $results = $service->search($q);
        customer_api_json(200, [
            'success' => true,
            'data'    => $results,
            'count'   => count($results),
        ]);
    }

    if ($method === 'POST' && !$canManage) {
        customer_api_json(403, ['success' => false, 'error' => 'Insufficient permissions']);
    }

    if ($method === 'POST' && in_array($action, ['create', null], true)) {
        if (empty($input) && !empty($_POST)) {
            $input = $_POST;
        }
        $result = $service->findOrCreate($input, $userId ?: null);
        if (!$result['success']) {
            customer_api_json(400, ['success' => false, 'error' => $result['error'] ?? 'Create failed']);
        }
        if ($userId > 0) {
            $db = Database::connect();
            admin_schema_log_activity($db, $userId, 'Customer saved: ' . ($result['customer']['customer_code'] ?? $result['customer_id']), 'info');
        }
        customer_api_json(($result['created'] ?? true) ? 201 : 200, [
            'success'     => true,
            'customer_id' => $result['customer_id'],
            'customer'    => $result['customer'] ?? null,
            'created'     => $result['created'] ?? true,
        ]);
    }

    if ($method === 'POST' && $action === 'update') {
        $id = (int) ($input['id'] ?? 0);
        if ($id <= 0) {
            customer_api_json(400, ['success' => false, 'error' => 'Customer id required']);
        }
        $result = $service->updateCustomer($id, $input);
        if (!$result['success']) {
            customer_api_json(400, ['success' => false, 'error' => $result['error'] ?? 'Update failed']);
        }
        if ($userId > 0) {
            $db = Database::connect();
            admin_schema_log_activity($db, $userId, 'Customer updated: #' . $id, 'info');
        }
        customer_api_json(200, ['success' => true, 'customer' => $service->findByIdAdmin($id)]);
    }

    customer_api_json(405, ['success' => false, 'error' => 'Unknown action']);
} catch (Throwable $e) {
    error_log('customer_manager: ' . $e->getMessage());
    customer_api_json(500, ['success' => false, 'error' => 'Customer operation failed']);
}
