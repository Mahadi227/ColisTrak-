<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/Core/Auth.php';
require_once __DIR__ . '/../../app/Services/MapTilerService.php';

use App\Services\MapTilerService;

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$API_SECURITY = ['auth' => true, 'rate_limit' => 'api', 'csrf' => true];
require_once __DIR__ . '/_api_bootstrap.php';

function directions_json(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

$waypoints = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $raw = file_get_contents('php://input') ?: '';
    $body = json_decode($raw, true);
    if (is_array($body) && isset($body['waypoints']) && is_array($body['waypoints'])) {
        $waypoints = $body['waypoints'];
    }
} else {
    $raw = trim((string) ($_GET['waypoints'] ?? ''));
    if ($raw !== '') {
        foreach (explode(';', $raw) as $pair) {
            $parts = array_map('trim', explode(',', $pair, 2));
            if (count($parts) === 2 && is_numeric($parts[0]) && is_numeric($parts[1])) {
                $waypoints[] = [(float) $parts[0], (float) $parts[1]];
            }
        }
    }
}

$result = MapTilerService::fetchDrivingRoute($waypoints);

directions_json($result['success'] ? 200 : 422, [
    'success' => $result['success'],
    'coordinates' => $result['coordinates'],
    'distance_m' => $result['distance_m'],
    'duration_s' => $result['duration_s'],
    'provider' => $result['provider'],
    'maptiler_configured' => MapTilerService::isConfigured(),
    'error' => $result['error'] ?? null,
]);
