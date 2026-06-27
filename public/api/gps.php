<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../app/Services/VehicleLocationService.php';
require_once __DIR__ . '/../../app/Core/JwtAuth.php';

use App\Core\JwtAuth;

$autoload = __DIR__ . '/../../vendor/autoload.php';
if (is_file($autoload)) {
    require_once $autoload;
    Dotenv\Dotenv::createImmutable(__DIR__ . '/../..')->safeLoad();
}

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-Key');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

function gps_json(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function gps_headers(): array
{
    return function_exists('getallheaders') ? getallheaders() : [];
}

function gps_resolve_api_key(): string
{
    return trim((string) ($_ENV['GPS_API_KEY'] ?? getenv('GPS_API_KEY') ?: ''));
}

/** @return array{mode: string, driver_id: ?int} */
function gps_resolve_auth(): array
{
    $headers = gps_headers();
    $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? $_SERVER['HTTP_AUTHORIZATION'] ?? '';

    if (preg_match('/Bearer\s+(\S+)/i', $authHeader, $m)) {
        $payload = JwtAuth::decode($m[1]);
        if ($payload && ($payload['type'] ?? 'access') === 'access' && !empty($payload['sub'])) {
            $role = (string) ($payload['role'] ?? '');
            if (in_array($role, ['chauffeur', 'driver'], true)) {
                return ['mode' => 'jwt', 'driver_id' => (int) $payload['sub']];
            }
        }
    }

    $apiKey = (string) ($headers['X-API-Key'] ?? $headers['x-api-key'] ?? '');
    $expectedKey = gps_resolve_api_key();
    if ($expectedKey !== '' && hash_equals($expectedKey, $apiKey)) {
        return ['mode' => 'api_key', 'driver_id' => null];
    }

    return ['mode' => 'none', 'driver_id' => null];
}

$auth = gps_resolve_auth();
if ($auth['mode'] === 'none') {
    gps_json(401, ['success' => false, 'error' => 'Unauthorized: valid driver JWT or X-API-Key required']);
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

if ($auth['mode'] === 'jwt' && $auth['driver_id'] !== null && (int) $driverId !== $auth['driver_id']) {
    gps_json(403, ['success' => false, 'error' => 'Driver ID does not match authenticated token']);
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
