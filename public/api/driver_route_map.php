<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/Core/Auth.php';
require_once __DIR__ . '/../../app/Services/DriverPortalService.php';
require_once __DIR__ . '/../../app/Services/DriverRouteMapService.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Methods: GET, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

function driver_map_json(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

Auth::requireLogin();
$role = $_SESSION['role_slug'] ?? $_SESSION['role'] ?? '';
if (!DriverPortalService::isDriverRole($role)) {
    driver_map_json(403, ['success' => false, 'error' => 'Forbidden']);
}

$driverId = (int) ($_SESSION['user_id'] ?? 0);
$locale = $_SESSION['locale'] ?? 'fr';

try {
    $db = Database::connect();
    $driverName = (string) ($_SESSION['name'] ?? 'Driver');
    $payload = DriverRouteMapService::buildPayload($db, $driverId, $driverName, $locale);
    $payload['timestamp'] = time();
    driver_map_json(200, $payload);
} catch (Throwable) {
    driver_map_json(500, ['success' => false, 'error' => 'Failed to load route map']);
}
