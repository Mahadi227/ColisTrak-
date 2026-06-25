<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../app/Services/VehicleLocationService.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-Key');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$headers = getallheaders();
$apiKey = $headers['X-API-Key'] ?? $headers['x-api-key'] ?? '';
define('MOBILE_APP_API_KEY', 'colistrak_mobile_secure_key_2026');

function gps_json(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($apiKey !== MOBILE_APP_API_KEY) {
    gps_json(401, ['success' => false, 'error' => 'Unauthorized: Invalid or missing API Key']);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    gps_json(405, ['success' => false, 'error' => 'Method not allowed. Use POST.']);
}

$input = json_decode(file_get_contents('php://input') ?: '', true) ?? [];

foreach (['vehicle_id', 'driver_id', 'latitude', 'longitude'] as $field) {
    if (!isset($input[$field]) || $input[$field] === '') {
        gps_json(400, ['success' => false, 'error' => "Missing required field: {$field}"]);
    }
}

$vehicleId = filter_var($input['vehicle_id'], FILTER_VALIDATE_INT);
$driverId = filter_var($input['driver_id'], FILTER_VALIDATE_INT);
$latitude = filter_var($input['latitude'], FILTER_VALIDATE_FLOAT);
$longitude = filter_var($input['longitude'], FILTER_VALIDATE_FLOAT);
$speed = isset($input['speed']) ? filter_var($input['speed'], FILTER_VALIDATE_FLOAT) : null;
$heading = isset($input['heading']) ? filter_var($input['heading'], FILTER_VALIDATE_FLOAT) : null;
$accuracy = isset($input['accuracy']) ? filter_var($input['accuracy'], FILTER_VALIDATE_FLOAT) : null;

if ($vehicleId === false || $driverId === false) {
    gps_json(400, ['success' => false, 'error' => 'vehicle_id and driver_id must be integers']);
}

try {
    $db = Database::connect();
    $result = VehicleLocationService::record(
        $db,
        $vehicleId,
        $driverId,
        (float) $latitude,
        (float) $longitude,
        $speed !== false ? (float) $speed : null,
        $heading !== false ? (float) $heading : null,
        $accuracy !== false ? (float) $accuracy : null
    );

    if (!$result['success']) {
        gps_json(422, ['success' => false, 'error' => $result['error'] ?? 'Failed']);
    }

    gps_json(201, [
        'success' => true,
        'message' => !empty($result['skipped']) ? 'Location throttled' : 'GPS location logged successfully',
        'mission_id' => $result['mission_id'] ?? null,
        'recorded' => $result['recorded'] ?? true,
        'skipped' => $result['skipped'] ?? false,
    ]);
} catch (Throwable) {
    gps_json(500, ['success' => false, 'error' => 'Database error occurred while saving location']);
}
