<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/Core/Auth.php';
require_once __DIR__ . '/../../app/Services/CustomerService.php';

header('Access-Control-Allow-Methods: GET, POST, PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/_admin_guard.php';

$db = Database::connect();
$customerService = new CustomerService();
$method = $_SERVER['REQUEST_METHOD'];

function parcel_api_json(int $status, array $data): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

/** @return array{clause: string, params: array<int, mixed>} */
function parcel_api_agency_scope(): array
{
    $role = $_SESSION['role'] ?? '';
    $agencyId = isset($_SESSION['agency_id']) ? (int) $_SESSION['agency_id'] : null;

    if (in_array($role, ['super_admin', 'admin'], true)) {
        return ['clause' => '', 'params' => []];
    }

    if (!$agencyId) {
        return ['clause' => ' AND 1=0', 'params' => []];
    }

    return [
        'clause' => ' AND (p.origin_agency_id = ? OR p.destination_agency_id = ? OR p.current_agency_id = ?)',
        'params' => [$agencyId, $agencyId, $agencyId],
    ];
}

function parcel_api_has_column(PDO $db, string $column): bool
{
    static $cache = [];
    if (array_key_exists($column, $cache)) {
        return $cache[$column];
    }
    try {
        $cache[$column] = (bool) $db->query("SHOW COLUMNS FROM parcels LIKE " . $db->quote($column))->fetch();
    } catch (PDOException $e) {
        $cache[$column] = false;
    }
    return $cache[$column];
}

function parcel_api_history_table(PDO $db): string
{
    static $table = null;
    if ($table !== null) {
        return $table;
    }
    try {
        $table = $db->query("SHOW TABLES LIKE 'parcel_status_history'")->fetch()
            ? 'parcel_status_history'
            : 'parcel_tracking_history';
    } catch (PDOException $e) {
        $table = 'parcel_tracking_history';
    }
    return $table;
}

function parcel_api_resolve_image_url(?string $path): ?string
{
    if ($path === null || $path === '') {
        return null;
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    $path = ltrim(str_replace('\\', '/', $path), '/');
    if (str_starts_with($path, 'ColisTrak/public/')) {
        $path = substr($path, strlen('ColisTrak/public/'));
    }
    if (str_starts_with($path, 'public/')) {
        $path = substr($path, strlen('public/'));
    }
    return Auth::url($path);
}

function parcel_api_insert_history(PDO $db, int $parcelId, string $status, string $notes, ?int $handledBy): void
{
    $table = parcel_api_history_table($db);
    if ($table === 'parcel_status_history') {
        $stmt = $db->prepare("
            INSERT INTO parcel_status_history (parcel_id, from_status, to_status, notes, handled_by)
            VALUES (:parcel_id, NULL, :status, :notes, :handled_by)
        ");
    } else {
        $stmt = $db->prepare("
            INSERT INTO parcel_tracking_history (parcel_id, status, notes, handled_by)
            VALUES (:parcel_id, :status, :notes, :handled_by)
        ");
    }
    $stmt->execute([
        'parcel_id'   => $parcelId,
        'status'      => $status,
        'notes'       => $notes,
        'handled_by'  => $handledBy,
    ]);
}

/** @return array{success:bool, path?:string, error?:string} */
function parcel_api_handle_upload(): array
{
    if (!isset($_FILES['parcel_image']) || $_FILES['parcel_image']['error'] !== UPLOAD_ERR_OK) {
        return ['success' => true, 'path' => null];
    }

    $uploadDir = __DIR__ . '/../uploads/parcels/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $fileExtension = strtolower(pathinfo($_FILES['parcel_image']['name'], PATHINFO_EXTENSION));
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
    if (!in_array($fileExtension, $allowedExtensions, true)) {
        return ['success' => false, 'error' => 'Invalid file type. Only JPG, PNG, WEBP allowed.'];
    }

    $newFileName = uniqid('parcel_', true) . '.' . $fileExtension;
    $destPath = $uploadDir . $newFileName;

    if (!move_uploaded_file($_FILES['parcel_image']['tmp_name'], $destPath)) {
        return ['success' => false, 'error' => 'Failed to move uploaded file.'];
    }

    return ['success' => true, 'path' => 'uploads/parcels/' . $newFileName];
}

try {
    if ($method === 'POST') {
        $required = ['receiver_name', 'receiver_phone', 'receiver_address', 'origin_agency_id', 'destination_agency_id', 'weight_kg'];
        foreach ($required as $field) {
            if (!isset($_POST[$field]) || $_POST[$field] === '') {
                parcel_api_json(400, ['error' => "Missing required field: {$field}"]);
            }
        }

        $upload = parcel_api_handle_upload();
        if (!$upload['success']) {
            parcel_api_json(400, ['error' => $upload['error']]);
        }
        $imagePath = $upload['path'];
        $trackingNumber = 'COL-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));
        $handledBy = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;

        if ($customerService->isEnabled()) {
            $sender = $customerService->resolveSenderFromPayload($_POST, $handledBy);
            if (!$sender['success']) {
                parcel_api_json(400, ['error' => $sender['error'] ?? 'Sender customer required']);
            }
            $customerId = (int) $sender['customer_id'];
            $customer = $customerService->findById($customerId);

            $columns = ['tracking_number', 'sender_customer_id', 'receiver_name', 'receiver_phone', 'receiver_address',
                'origin_agency_id', 'destination_agency_id', 'weight_kg', 'status'];
            $values = [':tracking_number', ':sender_customer_id', ':receiver_name', ':receiver_phone', ':receiver_address',
                ':origin_agency_id', ':destination_agency_id', ':weight_kg', "'pending'"];
            $params = [
                'tracking_number'       => $trackingNumber,
                'sender_customer_id'  => $customerId,
                'receiver_name'         => trim((string) $_POST['receiver_name']),
                'receiver_phone'        => trim((string) $_POST['receiver_phone']),
                'receiver_address'      => trim((string) $_POST['receiver_address']),
                'origin_agency_id'      => (int) $_POST['origin_agency_id'],
                'destination_agency_id' => (int) $_POST['destination_agency_id'],
                'weight_kg'             => (float) $_POST['weight_kg'],
            ];

            if (parcel_api_has_column($db, 'sender_name') && $customer) {
                $columns[] = 'sender_name';
                $values[] = ':sender_name';
                $params['sender_name'] = $customer['full_name'];
            }
            if (parcel_api_has_column($db, 'sender_phone') && $customer) {
                $columns[] = 'sender_phone';
                $values[] = ':sender_phone';
                $params['sender_phone'] = $customer['phone'];
            }
            if (parcel_api_has_column($db, 'volume_m3')) {
                $columns[] = 'volume_m3';
                $values[] = ':volume_m3';
                $params['volume_m3'] = $_POST['volume_m3'] !== '' ? (float) $_POST['volume_m3'] : null;
            }
            if (parcel_api_has_column($db, 'declared_value')) {
                $columns[] = 'declared_value';
                $values[] = ':declared_value';
                $params['declared_value'] = $_POST['declared_value'] !== '' ? (float) $_POST['declared_value'] : null;
            }
            if (parcel_api_has_column($db, 'notes')) {
                $columns[] = 'notes';
                $values[] = ':notes';
                $params['notes'] = $_POST['notes'] ?? null;
            }
            if (parcel_api_has_column($db, 'image_path')) {
                $columns[] = 'image_path';
                $values[] = ':image_path';
                $params['image_path'] = $imagePath;
            }

            $sql = 'INSERT INTO parcels (' . implode(', ', $columns) . ') VALUES (' . implode(', ', $values) . ')';
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
        } else {
            // Legacy fallback
            if (empty($_POST['sender_id'])) {
                parcel_api_json(400, ['error' => 'Missing required field: sender_id']);
            }

            $stmt = $db->prepare("
                INSERT INTO parcels (
                    tracking_number, sender_id, receiver_name, receiver_phone,
                    receiver_address, origin_agency_id, destination_agency_id,
                    weight_kg, volume_m3, declared_value, notes, image_path, status
                ) VALUES (
                    :tracking_number, :sender_id, :receiver_name, :receiver_phone,
                    :receiver_address, :origin_agency_id, :destination_agency_id,
                    :weight_kg, :volume_m3, :declared_value, :notes, :image_path, 'pending'
                )
            ");
            $stmt->execute([
                'tracking_number'       => $trackingNumber,
                'sender_id'             => (int) $_POST['sender_id'],
                'receiver_name'         => trim((string) $_POST['receiver_name']),
                'receiver_phone'        => trim((string) $_POST['receiver_phone']),
                'receiver_address'      => trim((string) $_POST['receiver_address']),
                'origin_agency_id'      => (int) $_POST['origin_agency_id'],
                'destination_agency_id' => (int) $_POST['destination_agency_id'],
                'weight_kg'             => (float) $_POST['weight_kg'],
                'volume_m3'             => $_POST['volume_m3'] !== '' ? (float) $_POST['volume_m3'] : null,
                'declared_value'        => $_POST['declared_value'] !== '' ? (float) $_POST['declared_value'] : null,
                'notes'                 => $_POST['notes'] ?? null,
                'image_path'            => $imagePath,
            ]);
        }

        $parcelId = (int) $db->lastInsertId();
        parcel_api_insert_history($db, $parcelId, 'pending', 'Parcel created', $handledBy);

        parcel_api_json(201, [
            'success'         => true,
            'message'         => 'Parcel created successfully',
            'parcel_id'       => $parcelId,
            'tracking_number' => $trackingNumber,
            'image_path'      => parcel_api_resolve_image_url($imagePath),
        ]);
    }

    if ($method === 'GET') {
        $scope = parcel_api_agency_scope();
        $where = ' WHERE 1=1' . $scope['clause'];
        $params = $scope['params'];

        $search = trim((string) ($_GET['q'] ?? ''));
        if ($search !== '') {
            $like = '%' . $search . '%';
            if ($customerService->isEnabled()) {
                $where .= ' AND (p.tracking_number LIKE ? OR p.receiver_name LIKE ? OR p.receiver_phone LIKE ? OR c.full_name LIKE ? OR c.phone LIKE ?)';
                $params = array_merge($params, [$like, $like, $like, $like, $like]);
            } else {
                $where .= ' AND (p.tracking_number LIKE ? OR p.receiver_name LIKE ? OR p.receiver_phone LIKE ?)';
                $params = array_merge($params, [$like, $like, $like]);
            }
        }

        $status = trim((string) ($_GET['status'] ?? ''));
        if ($status !== '') {
            $where .= ' AND p.status = ?';
            $params[] = $status;
        }

        $senderJoin = '';
        $senderSelect = "NULL AS sender_name, NULL AS sender_phone, NULL AS sender_type";
        if ($customerService->isEnabled()) {
            $senderJoin = 'LEFT JOIN customers c ON p.sender_customer_id = c.id';
            $senderSelect = 'c.full_name AS sender_name, c.phone AS sender_phone, c.type AS sender_type, c.customer_code AS sender_code';
        } elseif (parcel_api_has_column($db, 'sender_id')) {
            $senderJoin = 'LEFT JOIN users su ON p.sender_id = su.id';
            $senderSelect = "CONCAT(su.first_name, ' ', su.last_name) AS sender_name, su.phone AS sender_phone, NULL AS sender_type, NULL AS sender_code";
        } elseif (parcel_api_has_column($db, 'sender_name')) {
            $senderSelect = 'p.sender_name, p.sender_phone, NULL AS sender_type, NULL AS sender_code';
        }

        $sql = "
            SELECT p.*, a1.name AS origin, a2.name AS destination,
                   {$senderSelect}
            FROM parcels p
            LEFT JOIN agencies a1 ON p.origin_agency_id = a1.id
            LEFT JOIN agencies a2 ON p.destination_agency_id = a2.id
            {$senderJoin}
            {$where}
            ORDER BY p.created_at DESC
            LIMIT 500
        ";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll() ?: [];

        foreach ($rows as &$row) {
            $row['image_url'] = parcel_api_resolve_image_url($row['image_path'] ?? null);
        }
        unset($row);

        parcel_api_json(200, ['success' => true, 'data' => $rows, 'count' => count($rows)]);
    }

    if ($method === 'PUT') {
        $input = json_decode(file_get_contents('php://input') ?: '', true);
        if (!is_array($input) || empty($input['id']) || empty($input['status'])) {
            parcel_api_json(400, ['error' => 'ID and status required']);
        }

        $scope = parcel_api_agency_scope();
        $checkSql = 'SELECT id FROM parcels p WHERE p.id = ?' . $scope['clause'];
        $checkParams = array_merge([(int) $input['id']], $scope['params']);
        $check = $db->prepare($checkSql);
        $check->execute($checkParams);
        if (!$check->fetch()) {
            parcel_api_json(403, ['error' => 'Parcel not found or access denied']);
        }

        $handledBy = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;

        $db->beginTransaction();
        $stmt = $db->prepare('UPDATE parcels SET status = :status, updated_at = NOW() WHERE id = :id');
        $stmt->execute(['status' => $input['status'], 'id' => (int) $input['id']]);
        parcel_api_insert_history($db, (int) $input['id'], (string) $input['status'], 'Manual status update', $handledBy);
        $db->commit();

        parcel_api_json(200, ['success' => true, 'message' => 'Status updated']);
    }

    parcel_api_json(405, ['error' => 'Method not allowed']);
} catch (Throwable $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    parcel_api_json(500, ['error' => 'Server Error: ' . $e->getMessage()]);
}
