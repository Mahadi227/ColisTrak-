<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/Core/Auth.php';
require_once __DIR__ . '/../includes/admin_layout.php';
require_once __DIR__ . '/../../app/Services/AgencyGeocoder.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Methods: GET, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/_admin_guard.php';

$db = Database::connect();

function fleet_api_json(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

/** @return array{clause: string, params: array<int, mixed>} */
function fleet_api_vehicle_scope(): array
{
    $role = $_SESSION['role'] ?? '';
    $agencyId = isset($_SESSION['agency_id']) ? (int) $_SESSION['agency_id'] : null;

    if (in_array($role, ['super_admin', 'admin'], true) || !$agencyId) {
        return ['clause' => '', 'params' => []];
    }

    return [
        'clause' => ' AND (v.agency_id = ? OR v.agency_id IN (SELECT id FROM agencies WHERE parent_agency_id = ?))',
        'params' => [$agencyId, $agencyId],
    ];
}

/** @return array{0: float, 1: float} */
function fleet_api_vehicle_offset(int $vehicleId, float $lat, float $lng): array
{
    $seed = ($vehicleId * 53) % 1000;
    $latOffset = (($seed % 21) - 10) / 6000;
    $lngOffset = ((int) ($seed / 21) - 10) / 6000;

    return [$lat + $latOffset, $lng + $lngOffset];
}

/** @return ?array{0: float, 1: float} */
function fleet_api_agency_coords(PDO $db, array $agencyRow, int $vehicleId): ?array
{
    $coords = agency_geocoder_resolve_row($agencyRow, $db, false);
    if (!$coords) {
        return null;
    }

    return fleet_api_vehicle_offset($vehicleId, $coords[0], $coords[1]);
}

/** @param list<int> $vehicleIds @return array<int, list<array{lat:float,lng:float,speed:float,time:string}>> */
function fleet_api_fetch_trails(PDO $db, array $vehicleIds): array
{
    if ($vehicleIds === []) {
        return [];
    }

    $placeholders = implode(',', array_fill(0, count($vehicleIds), '?'));
    $stmt = $db->prepare("
        SELECT vehicle_id, latitude, longitude, speed_kmh, recorded_at
        FROM vehicle_locations
        WHERE vehicle_id IN ({$placeholders})
          AND recorded_at >= DATE_SUB(NOW(), INTERVAL 8 HOUR)
        ORDER BY vehicle_id, recorded_at ASC
    ");
    $stmt->execute($vehicleIds);

    $grouped = [];
    foreach ($stmt->fetchAll() ?: [] as $row) {
        $vid = (int) $row['vehicle_id'];
        if (!isset($grouped[$vid])) {
            $grouped[$vid] = [];
        }
        $grouped[$vid][] = [
            'lat'   => (float) $row['latitude'],
            'lng'   => (float) $row['longitude'],
            'speed' => (float) $row['speed_kmh'],
            'time'  => (string) $row['recorded_at'],
        ];
        if (count($grouped[$vid]) > 120) {
            array_shift($grouped[$vid]);
        }
    }

    return $grouped;
}

function fleet_api_bearing(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    $lat1 = deg2rad($lat1);
    $lat2 = deg2rad($lat2);
    $dLng = deg2rad($lng2 - $lng1);
    $y = sin($dLng) * cos($lat2);
    $x = cos($lat1) * sin($lat2) - sin($lat1) * cos($lat2) * cos($dLng);

    return (rad2deg(atan2($y, $x)) + 360) % 360;
}

try {
    $scope = fleet_api_vehicle_scope();
    $hasActive = (bool) $db->query("SHOW COLUMNS FROM vehicles LIKE 'is_active'")->fetch();
    $hasCapacityKg = (bool) $db->query("SHOW COLUMNS FROM vehicles LIKE 'capacity_kg'")->fetch();
    $hasCapacityM3 = (bool) $db->query("SHOW COLUMNS FROM vehicles LIKE 'capacity_m3'")->fetch();
    $hasBrand = (bool) $db->query("SHOW COLUMNS FROM vehicles LIKE 'brand'")->fetch();
    $hasAgencyCoords = (bool) $db->query("SHOW COLUMNS FROM agencies LIKE 'latitude'")->fetch();
    $hasAgencyCountry = (bool) $db->query("SHOW COLUMNS FROM agencies LIKE 'country'")->fetch();
    $activeClause = $hasActive ? ' AND v.is_active = 1' : '';
    $extraVehicleSelect = '';
    if ($hasCapacityKg) {
        $extraVehicleSelect .= ', v.capacity_kg';
    }
    if ($hasCapacityM3) {
        $extraVehicleSelect .= ', v.capacity_m3';
    }
    if ($hasBrand) {
        $extraVehicleSelect .= ', v.brand';
    }

    $agencySelect = 'a.id AS agency_row_id, a.name AS agency_name, a.city AS agency_city, a.code AS agency_code';
    if ($hasAgencyCoords) {
        $agencySelect .= ', a.latitude AS agency_latitude, a.longitude AS agency_longitude';
    }
    if ($hasAgencyCountry) {
        $agencySelect .= ', a.country AS agency_country';
    }

    $sql = "
        SELECT
            v.id AS vehicle_id,
            v.registration_number,
            v.type AS vehicle_type,
            v.status AS vehicle_status,
            v.agency_id{$extraVehicleSelect},
            {$agencySelect},
            vl.latitude AS gps_latitude,
            vl.longitude AS gps_longitude,
            vl.speed_kmh AS gps_speed,
            vl.recorded_at AS gps_recorded_at,
            m.reference AS mission_ref,
            m.status AS mission_status,
            u.first_name AS driver_name,
            u.last_name AS driver_last_name
        FROM vehicles v
        JOIN agencies a ON v.agency_id = a.id
        LEFT JOIN (
            SELECT vl1.*
            FROM vehicle_locations vl1
            INNER JOIN (
                SELECT vehicle_id, MAX(recorded_at) AS max_time
                FROM vehicle_locations
                GROUP BY vehicle_id
            ) latest ON vl1.vehicle_id = latest.vehicle_id AND vl1.recorded_at = latest.max_time
        ) vl ON vl.vehicle_id = v.id
        LEFT JOIN transport_missions m ON m.vehicle_id = v.id AND m.status = 'in_progress'
        LEFT JOIN users u ON m.driver_id = u.id
        WHERE v.status != 'out_of_service'{$activeClause}{$scope['clause']}
        ORDER BY v.registration_number ASC
    ";

    $stmt = $db->prepare($sql);
    $stmt->execute($scope['params']);
    $rows = $stmt->fetchAll() ?: [];

    $vehicleIds = array_map(static fn (array $r) => (int) $r['vehicle_id'], $rows);
    $trails = fleet_api_fetch_trails($db, $vehicleIds);

    $response = [];
    $liveCount = 0;

    foreach ($rows as $row) {
        $vid = (int) $row['vehicle_id'];
        $driver = trim(($row['driver_name'] ?? '') . ' ' . ($row['driver_last_name'] ?? ''));
        $trail = $trails[$vid] ?? [];
        $hasGps = $row['gps_latitude'] !== null && $row['gps_longitude'] !== null;
        $lat = null;
        $lng = null;
        $speed = 0.0;
        $lastUpdate = null;
        $locationSource = 'agency';

        if ($hasGps) {
            $lat = (float) $row['gps_latitude'];
            $lng = (float) $row['gps_longitude'];
            $speed = (float) ($row['gps_speed'] ?? 0);
            $lastUpdate = (string) $row['gps_recorded_at'];
            $locationSource = 'gps';
            $liveCount++;
        } else {
            $agencyRow = [
                'id'    => (int) $row['agency_row_id'],
                'code'  => (string) ($row['agency_code'] ?? ''),
                'city'  => (string) ($row['agency_city'] ?? ''),
            ];
            if ($hasAgencyCoords) {
                $agencyRow['latitude'] = $row['agency_latitude'];
                $agencyRow['longitude'] = $row['agency_longitude'];
            }
            if ($hasAgencyCountry) {
                $agencyRow['country'] = $row['agency_country'] ?? 'Ivory Coast';
            }

            $coords = fleet_api_agency_coords($db, $agencyRow, $vid);
            if (!$coords) {
                continue;
            }
            [$lat, $lng] = $coords;
            $locationSource = 'agency';
        }

        $bearing = null;
        if ($hasGps && count($trail) >= 2) {
            $prev = $trail[count($trail) - 2];
            $last = $trail[count($trail) - 1];
            $bearing = fleet_api_bearing($prev['lat'], $prev['lng'], $last['lat'], $last['lng']);
        }

        $response[] = [
            'vehicle_id'      => $vid,
            'registration'    => (string) $row['registration_number'],
            'type'            => (string) ($row['vehicle_type'] ?? 'van'),
            'status'          => (string) ($row['vehicle_status'] ?? 'available'),
            'agency_id'       => (int) $row['agency_id'],
            'agency_name'     => (string) ($row['agency_name'] ?? ''),
            'lat'             => $lat,
            'lng'             => $lng,
            'speed'           => $speed,
            'bearing'         => $bearing,
            'last_update'     => $lastUpdate,
            'mission'         => $row['mission_ref'] ?? null,
            'mission_status'  => $row['mission_status'] ?? null,
            'driver'          => $driver !== '' ? $driver : null,
            'trail'           => $hasGps ? $trail : [],
            'is_live'         => $hasGps,
            'location_source' => $locationSource,
            'capacity_kg'     => $hasCapacityKg && $row['capacity_kg'] !== null ? (float) $row['capacity_kg'] : null,
            'capacity_m3'     => $hasCapacityM3 && $row['capacity_m3'] !== null ? (float) $row['capacity_m3'] : null,
            'brand'           => $hasBrand ? (string) ($row['brand'] ?? '') : null,
        ];
    }

    fleet_api_json(200, [
        'success'    => true,
        'timestamp'  => time(),
        'count'      => count($response),
        'live_count' => $liveCount,
        'data'       => $response,
        'agencies'   => admin_agencies_for_map($db, admin_locale()),
    ]);
} catch (PDOException $e) {
    fleet_api_json(500, ['success' => false, 'error' => 'Failed to fetch fleet locations']);
}
