<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../app/Core/Auth.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Methods: GET, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/_admin_guard.php';

$db = Database::connect();

function route_api_json(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

/** @return array{clause: string, params: array<int, mixed>} */
function route_api_vehicle_scope(): array
{
    $role = $_SESSION['role'] ?? '';
    $agencyId = isset($_SESSION['agency_id']) ? (int) $_SESSION['agency_id'] : null;

    if (in_array($role, ['super_admin', 'admin'], true) || !$agencyId) {
        return ['clause' => '', 'params' => []];
    }

    return ['clause' => ' AND v.agency_id = ?', 'params' => [$agencyId]];
}

function route_api_haversine_km(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    $r = 6371.0;
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $a = sin($dLat / 2) ** 2
        + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

    return $r * 2 * atan2(sqrt($a), sqrt(1 - $a));
}

function route_api_compute_stats(array $points): array
{
    if ($points === []) {
        return [
            'count'      => 0,
            'start_time' => null,
            'end_time'   => null,
            'max_speed'  => 0.0,
            'avg_speed'  => 0.0,
            'distance_km'=> 0.0,
            'duration_min'=> 0,
        ];
    }

    $maxSpeed = 0.0;
    $speedSum = 0.0;
    $distance = 0.0;

    for ($i = 0, $n = count($points); $i < $n; $i++) {
        $speedSum += (float) $points[$i]['speed'];
        $maxSpeed = max($maxSpeed, (float) $points[$i]['speed']);
        if ($i > 0) {
            $distance += route_api_haversine_km(
                (float) $points[$i - 1]['lat'],
                (float) $points[$i - 1]['lng'],
                (float) $points[$i]['lat'],
                (float) $points[$i]['lng']
            );
        }
    }

    $startTs = strtotime((string) ($points[0]['recorded_at'] ?? $points[0]['time'] ?? ''));
    $endTs = strtotime((string) ($points[$n - 1]['recorded_at'] ?? $points[$n - 1]['time'] ?? ''));
    $durationMin = ($startTs && $endTs && $endTs >= $startTs)
        ? (int) round(($endTs - $startTs) / 60)
        : 0;

    return [
        'count'       => $n,
        'start_time'  => (string) ($points[0]['time'] ?? '—'),
        'end_time'    => (string) ($points[$n - 1]['time'] ?? '—'),
        'max_speed'   => round($maxSpeed, 1),
        'avg_speed'   => round($speedSum / $n, 1),
        'distance_km' => round($distance, 2),
        'duration_min'=> $durationMin,
    ];
}

$vehicleId = isset($_GET['vehicle_id']) ? (int) $_GET['vehicle_id'] : 0;
$date = trim((string) ($_GET['date'] ?? ''));

if ($vehicleId <= 0 || $date === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    route_api_json(400, ['success' => false, 'error' => 'vehicle_id and date are required']);
}

try {
    $scope = route_api_vehicle_scope();
    $stmtV = $db->prepare("
        SELECT v.id, v.registration_number, v.type
        FROM vehicles v
        WHERE v.id = ?{$scope['clause']}
        LIMIT 1
    ");
    $stmtV->execute(array_merge([$vehicleId], $scope['params']));
    $vehicle = $stmtV->fetch();

    if (!$vehicle) {
        route_api_json(404, ['success' => false, 'error' => 'Vehicle not found']);
    }

    $stmt = $db->prepare("
        SELECT
            latitude AS lat,
            longitude AS lng,
            speed_kmh AS speed,
            recorded_at,
            DATE_FORMAT(recorded_at, '%H:%i:%s') AS time
        FROM vehicle_locations
        WHERE vehicle_id = ?
          AND DATE(recorded_at) = ?
        ORDER BY recorded_at ASC
    ");
    $stmt->execute([$vehicleId, $date]);
    $rows = $stmt->fetchAll() ?: [];

    $points = [];
    foreach ($rows as $row) {
        $points[] = [
            'lat'         => (float) $row['lat'],
            'lng'         => (float) $row['lng'],
            'speed'       => (float) $row['speed'],
            'time'        => (string) $row['time'],
            'recorded_at' => (string) $row['recorded_at'],
        ];
    }

    route_api_json(200, [
        'success' => true,
        'vehicle' => [
            'id'           => (int) $vehicle['id'],
            'registration' => (string) $vehicle['registration_number'],
            'type'         => (string) $vehicle['type'],
        ],
        'date'   => $date,
        'points' => $points,
        'stats'  => route_api_compute_stats($points),
    ]);
} catch (PDOException $e) {
    route_api_json(500, ['success' => false, 'error' => 'Failed to fetch route history']);
}
