<?php
// C:\xampp\htdocs\dashboard\workstation\ColisTrak\public\api\parcels.php
// DEPRECATED: Use api/parcel_manager.php — session auth required.

require_once __DIR__ . '/../../bootstrap/autoload.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../app/Core/Auth.php';

use App\Security\SecurityGate;

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Methods: GET, POST, PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

SecurityGate::requireAdminPortalApi();

$db = Database::connect();
$method = $_SERVER['REQUEST_METHOD'];

// Utility to send JSON response
function sendJsonResponse($statusCode, $data) {
    http_response_code($statusCode);
    echo json_encode($data);
    exit;
}

// Parse incoming JSON body
$input = json_decode(file_get_contents('php://input'), true) ?? [];

try {
    switch ($method) {
        
        // ---------------------------------------------------------
        // CREATE PARCEL
        // Endpoint: POST /public/api/parcels.php
        // ---------------------------------------------------------
        case 'POST':
            // Basic required field validation
            $required = ['sender_id', 'receiver_name', 'receiver_phone', 'receiver_address', 'origin_agency_id', 'destination_agency_id', 'weight_kg'];
            foreach ($required as $field) {
                if (!isset($input[$field])) {
                    sendJsonResponse(400, ['error' => "Missing required field: {$field}"]);
                }
            }

            // Generate a unique tracking number (e.g., COL-Timestamp-Random)
            $trackingNumber = 'COL-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));

            $stmt = $db->prepare("
                INSERT INTO parcels (
                    tracking_number, sender_id, receiver_name, receiver_phone, 
                    receiver_address, origin_agency_id, destination_agency_id, 
                    weight_kg, volume_m3, declared_value, notes, status
                ) VALUES (
                    :tracking_number, :sender_id, :receiver_name, :receiver_phone, 
                    :receiver_address, :origin_agency_id, :destination_agency_id, 
                    :weight_kg, :volume_m3, :declared_value, :notes, 'pending'
                )
            ");

            $stmt->execute([
                'tracking_number'       => $trackingNumber,
                'sender_id'             => $input['sender_id'],
                'receiver_name'         => $input['receiver_name'],
                'receiver_phone'        => $input['receiver_phone'],
                'receiver_address'      => $input['receiver_address'],
                'origin_agency_id'      => $input['origin_agency_id'],
                'destination_agency_id' => $input['destination_agency_id'],
                'weight_kg'             => $input['weight_kg'],
                'volume_m3'             => $input['volume_m3'] ?? null,
                'declared_value'        => $input['declared_value'] ?? null,
                'notes'                 => $input['notes'] ?? null
            ]);

            $parcelId = $db->lastInsertId();

            // Insert initial history log
            $histStmt = $db->prepare("INSERT INTO parcel_tracking_history (parcel_id, status, notes) VALUES (:parcel_id, 'pending', 'Parcel created in system')");
            $histStmt->execute(['parcel_id' => $parcelId]);

            sendJsonResponse(201, [
                'message' => 'Parcel created successfully',
                'tracking_number' => $trackingNumber,
                'parcel_id' => $parcelId
            ]);
            break;

        // ---------------------------------------------------------
        // UPDATE PARCEL STATUS
        // Endpoint: PUT /public/api/parcels.php
        // JSON Body: { "tracking_number": "...", "status": "...", "agency_id": 1, "handled_by": 2, "notes": "..." }
        // ---------------------------------------------------------
        case 'PUT':
            if (empty($input['tracking_number']) || empty($input['status'])) {
                sendJsonResponse(400, ['error' => 'tracking_number and status are required']);
            }

            $trackingNumber = $input['tracking_number'];
            $newStatus = $input['status'];
            $agencyId = $input['agency_id'] ?? null;
            $handledBy = $input['handled_by'] ?? null;
            $notes = $input['notes'] ?? '';

            // Ensure parcel exists
            $stmt = $db->prepare("SELECT id FROM parcels WHERE tracking_number = :tracking_number");
            $stmt->execute(['tracking_number' => $trackingNumber]);
            $parcel = $stmt->fetch();

            if (!$parcel) {
                sendJsonResponse(404, ['error' => 'Parcel not found']);
            }

            // Begin transaction to ensure data integrity
            $db->beginTransaction();

            // 1. Update the main parcel status
            $updStmt = $db->prepare("UPDATE parcels SET status = :status, current_agency_id = :agency_id, updated_at = NOW() WHERE id = :id");
            $updStmt->execute([
                'status'    => $newStatus,
                'agency_id' => $agencyId,
                'id'        => $parcel['id']
            ]);

            // 2. Append to tracking history
            $histStmt = $db->prepare("
                INSERT INTO parcel_tracking_history (parcel_id, agency_id, handled_by, status, notes) 
                VALUES (:parcel_id, :agency_id, :handled_by, :status, :notes)
            ");
            $histStmt->execute([
                'parcel_id'  => $parcel['id'],
                'agency_id'  => $agencyId,
                'handled_by' => $handledBy,
                'status'     => $newStatus,
                'notes'      => $notes
            ]);

            $db->commit();

            sendJsonResponse(200, ['message' => 'Parcel status updated successfully']);
            break;

        // ---------------------------------------------------------
        // GET PARCEL OR HISTORY
        // Endpoint: GET /public/api/parcels.php?tracking_number=...
        // Endpoint (History): GET /public/api/parcels.php?tracking_number=...&history=true
        // ---------------------------------------------------------
        case 'GET':
            if (empty($_GET['tracking_number'])) {
                sendJsonResponse(400, ['error' => 'tracking_number parameter is required']);
            }

            $trackingNumber = $_GET['tracking_number'];
            $isHistoryRequest = isset($_GET['history']) && $_GET['history'] === 'true';

            // Find the parcel
            $stmt = $db->prepare("SELECT * FROM parcels WHERE tracking_number = :tracking_number");
            $stmt->execute(['tracking_number' => $trackingNumber]);
            $parcel = $stmt->fetch();

            if (!$parcel) {
                sendJsonResponse(404, ['error' => 'Parcel not found']);
            }

            if ($isHistoryRequest) {
                // Fetch the entire tracking lifecycle
                $histStmt = $db->prepare("
                    SELECT pth.status, pth.location_desc, pth.notes, pth.created_at, a.name as agency_name, u.first_name as handler_name
                    FROM parcel_tracking_history pth
                    LEFT JOIN agencies a ON pth.agency_id = a.id
                    LEFT JOIN users u ON pth.handled_by = u.id
                    WHERE pth.parcel_id = :parcel_id
                    ORDER BY pth.created_at DESC
                ");
                $histStmt->execute(['parcel_id' => $parcel['id']]);
                $history = $histStmt->fetchAll();

                sendJsonResponse(200, [
                    'tracking_number' => $trackingNumber,
                    'current_status'  => $parcel['status'],
                    'history'         => $history
                ]);
            } else {
                // Just return the parcel details
                sendJsonResponse(200, $parcel);
            }
            break;

        // ---------------------------------------------------------
        // UNKNOWN METHOD
        // ---------------------------------------------------------
        default:
            sendJsonResponse(405, ['error' => 'Method not allowed']);
            break;
    }

} catch (PDOException $e) {
    // If inside a transaction, roll back safely
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    // Note: In production, do not leak raw SQL errors. Replace with generic error.
    sendJsonResponse(500, ['error' => 'Database error: ' . $e->getMessage()]);
} catch (Exception $e) {
    sendJsonResponse(500, ['error' => 'Server error: ' . $e->getMessage()]);
}
