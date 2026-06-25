<?php

declare(strict_types=1);

require_once __DIR__ . '/AgencyGeocoder.php';
require_once __DIR__ . '/ParcelSchema.php';
require_once __DIR__ . '/VehicleLocationService.php';

final class DriverRouteMapService
{
    /** @return array<string, mixed> */
    public static function buildPayload(PDO $db, int $driverId, string $driverName = 'Driver', string $locale = 'fr'): array
    {
        $networkAgencies = self::fetchNetworkAgencies($db, $locale);
        $mission = self::fetchActiveMission($db, $driverId);
        if (!$mission) {
            return [
                'success' => true,
                'has_mission' => false,
                'driver' => self::driverProfile($db, $driverId, $driverName, null, null, []),
                'mission' => null,
                'vehicle' => null,
                'deliveries' => [],
                'stats' => self::emptyStats(),
                'agencies' => $networkAgencies,
                'agencies_count' => count($networkAgencies),
                'route_line' => [],
                'route_waypoints' => [],
                'center' => self::centerFromAgencies($networkAgencies),
            ];
        }

        $origin = self::resolveAgencyPoint($db, (int) $mission['origin_agency_id'], $mission['origin_name'], $mission['origin_city'] ?? '', 'origin', $locale);
        $destination = self::resolveAgencyPoint($db, (int) $mission['destination_agency_id'], $mission['destination_name'], $mission['destination_city'] ?? '', 'destination', $locale);
        $deliveries = self::fetchDeliveries($db, (int) $mission['id']);
        $vehicle = self::fetchVehicleState($db, (int) $mission['vehicle_id'], $origin);
        $trail = $vehicle['trail'] ?? [];
        $stats = self::computeStats($db, $driverId, (int) $mission['id'], $deliveries, $trail);

        $routeWaypoints = self::buildRouteWaypoints($origin, $vehicle, $deliveries, $destination);
        $routeLine = self::buildRouteLine($routeWaypoints);
        $agencies = self::mergeAgenciesForMap($networkAgencies, array_values(array_filter([$origin, $destination])));
        $driverState = self::resolveDriverState($mission, $vehicle, $deliveries, $stats);

        return [
            'success' => true,
            'has_mission' => true,
            'driver' => self::driverProfile($db, $driverId, $driverName, $mission, $vehicle, $deliveries, $driverState),
            'mission' => [
                'id' => (int) $mission['id'],
                'reference' => (string) $mission['reference'],
                'status' => (string) $mission['status'],
                'origin' => $origin,
                'destination' => $destination,
                'vehicle_reg' => (string) ($mission['vehicle_reg'] ?? ''),
                'vehicle_type' => (string) ($mission['vehicle_type'] ?? 'van'),
            ],
            'vehicle' => $vehicle,
            'deliveries' => $deliveries,
            'stats' => $stats,
            'agencies' => $agencies,
            'agencies_count' => count($agencies),
            'route_line' => $routeLine,
            'route_waypoints' => $routeWaypoints,
            'center' => self::computeCenter($origin, $destination, $vehicle, $deliveries),
        ];
    }

    /**
     * Ordered stops for routing: origin → vehicle → pending deliveries → destination.
     *
     * @param list<array<string, mixed>> $deliveries
     * @return list<array{0: float, 1: float}>
     */
    private static function buildRouteWaypoints(?array $origin, ?array $vehicle, array $deliveries, ?array $destination): array
    {
        $waypoints = [];
        if ($origin && isset($origin['lat'], $origin['lng'])) {
            $waypoints[] = [(float) $origin['lng'], (float) $origin['lat']];
        }
        if ($vehicle && isset($vehicle['lat'], $vehicle['lng'])) {
            $waypoints[] = [(float) $vehicle['lng'], (float) $vehicle['lat']];
        }
        foreach ($deliveries as $delivery) {
            if (in_array($delivery['status'] ?? '', ['delivered', 'cancelled', 'returned', 'lost'], true)) {
                continue;
            }
            if (!empty($delivery['lat']) && !empty($delivery['lng'])) {
                $waypoints[] = [(float) $delivery['lng'], (float) $delivery['lat']];
            }
        }
        if ($destination && isset($destination['lat'], $destination['lng'])) {
            $dest = [(float) $destination['lng'], (float) $destination['lat']];
            $last = $waypoints[count($waypoints) - 1] ?? null;
            if ($last === null || abs($last[0] - $dest[0]) > 0.00001 || abs($last[1] - $dest[1]) > 0.00001) {
                $waypoints[] = $dest;
            }
        }

        return $waypoints;
    }

    /**
     * @param list<array{0: float, 1: float}> $waypoints
     * @return list<array{0: float, 1: float}>
     */
    private static function buildRouteLine(array $waypoints): array
    {
        return $waypoints;
    }

    /** @return array{delivered_today: int, remaining: int, total: int, distance_km: float} */
    private static function emptyStats(): array
    {
        return ['delivered_today' => 0, 'remaining' => 0, 'total' => 0, 'distance_km' => 0.0];
    }

    /**
     * @param list<array<string, mixed>> $deliveries
     * @param list<array<string, mixed>> $trail
     * @return array{delivered_today: int, remaining: int, total: int, distance_km: float}
     */
    private static function computeStats(PDO $db, int $driverId, int $missionId, array $deliveries, array $trail): array
    {
        $deliveredToday = 0;
        $remaining = 0;
        foreach ($deliveries as $d) {
            if (($d['status'] ?? '') === 'delivered') {
                $deliveredToday++;
            } elseif (!in_array($d['status'] ?? '', ['cancelled', 'returned', 'lost'], true)) {
                $remaining++;
            }
        }

        try {
            $stmt = $db->prepare("
                SELECT COUNT(*) FROM parcels p
                JOIN mission_parcels mp ON mp.parcel_id = p.id
                WHERE mp.mission_id = ? AND p.status = 'delivered' AND DATE(p.updated_at) = CURDATE()
            ");
            $stmt->execute([$missionId]);
            $deliveredToday = max($deliveredToday, (int) $stmt->fetchColumn());
        } catch (Throwable) {
            // ignore
        }

        return [
            'delivered_today' => $deliveredToday,
            'remaining' => $remaining,
            'total' => count($deliveries),
            'distance_km' => VehicleLocationService::trailDistanceKm($trail),
        ];
    }

    /**
     * @param list<array<string, mixed>> $deliveries
     */
    private static function resolveDriverState(array $mission, ?array $vehicle, array $deliveries, array $stats): string
    {
        $missionStatus = (string) ($mission['status'] ?? '');
        if ($missionStatus === 'scheduled') {
            return 'available';
        }

        $lastUpdate = $vehicle['last_update'] ?? null;
        if ($lastUpdate) {
            $age = time() - strtotime((string) $lastUpdate);
            if ($age > 120) {
                return 'offline';
            }
        } elseif (!$vehicle || empty($vehicle['is_live'])) {
            return 'offline';
        }

        $hasOutForDelivery = false;
        $hasPickup = false;
        foreach ($deliveries as $d) {
            $status = (string) ($d['status'] ?? '');
            if ($status === 'out_for_delivery') {
                $hasOutForDelivery = true;
            }
            if (in_array($status, ['pending', 'in_transit', 'assigned'], true)) {
                $hasPickup = true;
            }
        }

        $speed = (float) ($vehicle['speed'] ?? 0);
        if ($hasOutForDelivery && $speed < 8) {
            return 'delivering';
        }
        if ($hasPickup && $speed < 8) {
            return 'picking_up';
        }
        if ($speed < 5) {
            return 'waiting';
        }

        return 'on_route';
    }

    /**
     * @param list<array<string, mixed>> $deliveries
     * @return array<string, mixed>
     */
    private static function driverProfile(
        PDO $db,
        int $driverId,
        string $driverName,
        ?array $mission,
        ?array $vehicle,
        array $deliveries,
        string $state = 'offline'
    ): array {
        $availability = 'available';
        try {
            $stmt = $db->prepare('SELECT availability_status FROM driver_availability WHERE user_id = ? LIMIT 1');
            $stmt->execute([$driverId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $availability = (string) $row['availability_status'];
            }
        } catch (Throwable) {
            // table may not exist
        }

        return [
            'id' => $driverId,
            'name' => $driverName,
            'state' => $state,
            'availability' => $availability,
            'vehicle_reg' => $mission ? (string) ($mission['vehicle_reg'] ?? '') : null,
            'vehicle_type' => $mission ? (string) ($mission['vehicle_type'] ?? 'van') : null,
            'speed' => $vehicle ? (float) ($vehicle['speed'] ?? 0) : 0,
            'last_update' => $vehicle['last_update'] ?? null,
        ];
    }

    /** @return array{lat: float, lng: float, zoom: float, pitch: float, bearing: float} */
    private static function centerFromAgencies(array $agencies): array
    {
        if ($agencies === []) {
            return self::defaultCenter();
        }
        $points = [];
        foreach ($agencies as $a) {
            if (isset($a['lat'], $a['lng'])) {
                $points[] = [(float) $a['lat'], (float) $a['lng']];
            }
        }
        if ($points === []) {
            return self::defaultCenter();
        }
        $minLat = $maxLat = $points[0][0];
        $minLng = $maxLng = $points[0][1];
        foreach ($points as [$lat, $lng]) {
            $minLat = min($minLat, $lat);
            $maxLat = max($maxLat, $lat);
            $minLng = min($minLng, $lng);
            $maxLng = max($maxLng, $lng);
        }
        $span = max($maxLat - $minLat, $maxLng - $minLng);

        return [
            'lat' => ($minLat + $maxLat) / 2,
            'lng' => ($minLng + $maxLng) / 2,
            'zoom' => $span > 4 ? 6.5 : ($span > 1 ? 8.5 : 10.5),
            'pitch' => 0,
            'bearing' => 0,
        ];
    }

    /**
     * @param list<array<string, mixed>> $network
     * @param list<array<string, mixed>> $route
     * @return list<array<string, mixed>>
     */
    private static function mergeAgenciesForMap(array $network, array $route): array
    {
        $byId = [];
        foreach ($network as $agency) {
            $byId[(int) $agency['id']] = $agency;
        }
        foreach ($route as $agency) {
            $byId[(int) $agency['id']] = $agency;
        }

        return array_values($byId);
    }

    /** @return list<array<string, mixed>> */
    private static function fetchNetworkAgencies(PDO $db, string $locale): array
    {
        $hasCoords = (bool) $db->query("SHOW COLUMNS FROM agencies LIKE 'latitude'")->fetch();
        $hasType = (bool) $db->query("SHOW COLUMNS FROM agencies LIKE 'type'")->fetch();
        $hasActive = (bool) $db->query("SHOW COLUMNS FROM agencies LIKE 'is_active'")->fetch();
        $hasCountry = (bool) $db->query("SHOW COLUMNS FROM agencies LIKE 'country'")->fetch();
        $hasParent = (bool) $db->query("SHOW COLUMNS FROM agencies LIKE 'parent_agency_id'")->fetch();

        $select = 'id, name, code, city, address, phone';
        if ($hasCoords) {
            $select .= ', latitude, longitude';
        }
        if ($hasType) {
            $select .= ', type';
        }
        if ($hasCountry) {
            $select .= ', country';
        }
        if ($hasParent) {
            $select .= ', parent_agency_id';
        }

        $sql = "SELECT {$select} FROM agencies";
        if ($hasActive) {
            $sql .= ' WHERE is_active = 1';
        }
        $sql .= ' ORDER BY name ASC';

        $rows = $db->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $agencies = [];

        foreach ($rows as $row) {
            $coords = agency_geocoder_resolve_row($row, $db, true);
            if (!$coords) {
                continue;
            }
            if ($hasCoords && (($row['latitude'] ?? null) === null || ($row['longitude'] ?? null) === null)) {
                agency_geocoder_persist($db, (int) $row['id'], $coords[0], $coords[1]);
            }

            $type = $hasType ? (string) ($row['type'] ?? 'branch') : 'branch';
            $agencies[] = [
                'id' => (int) $row['id'],
                'name' => (string) $row['name'],
                'code' => (string) ($row['code'] ?? ''),
                'city' => (string) ($row['city'] ?? ''),
                'address' => (string) ($row['address'] ?? ''),
                'phone' => (string) ($row['phone'] ?? ''),
                'type' => $type,
                'type_label' => self::agencyTypeLabel($type, $locale),
                'role' => 'agency',
                'lat' => $coords[0],
                'lng' => $coords[1],
            ];
        }

        return $agencies;
    }

    private static function agencyTypeLabel(string $type, string $locale): string
    {
        return match ($type) {
            'hub' => $locale === 'fr' ? 'Hub' : 'Hub',
            'partner' => $locale === 'fr' ? 'Partenaire' : 'Partner',
            default => $locale === 'fr' ? 'Agence' : 'Branch',
        };
    }

    /** @return array{lat: float, lng: float, zoom: float, pitch: float, bearing: float} */
    private static function defaultCenter(): array
    {
        return ['lat' => 7.539989, 'lng' => -5.547080, 'zoom' => 6, 'pitch' => 0, 'bearing' => 0];
    }

    /**
     * @param array<string, mixed>|null $origin
     * @param array<string, mixed>|null $destination
     * @param array<string, mixed>|null $vehicle
     * @param list<array<string, mixed>> $deliveries
     * @return array{lat: float, lng: float, zoom: float, pitch: float, bearing: float}
     */
    private static function computeCenter(?array $origin, ?array $destination, ?array $vehicle, array $deliveries = []): array
    {
        $points = [];
        foreach ([$origin, $destination, $vehicle] as $p) {
            if ($p && isset($p['lat'], $p['lng'])) {
                $points[] = [(float) $p['lat'], (float) $p['lng']];
            }
        }
        foreach ($deliveries as $d) {
            if (!empty($d['lat']) && !empty($d['lng'])) {
                $points[] = [(float) $d['lat'], (float) $d['lng']];
            }
        }

        if ($points === []) {
            return self::defaultCenter();
        }

        $minLat = $maxLat = $points[0][0];
        $minLng = $maxLng = $points[0][1];
        foreach ($points as [$lat, $lng]) {
            $minLat = min($minLat, $lat);
            $maxLat = max($maxLat, $lat);
            $minLng = min($minLng, $lng);
            $maxLng = max($maxLng, $lng);
        }

        $lat = ($minLat + $maxLat) / 2;
        $lng = ($minLng + $maxLng) / 2;
        $span = max($maxLat - $minLat, $maxLng - $minLng);
        $zoom = match (true) {
            $span > 8 => 5.5,
            $span > 4 => 6.5,
            $span > 2 => 7.5,
            $span > 0.8 => 8.5,
            $span > 0.2 => 10.5,
            default => 12.5,
        };

        return ['lat' => $lat, 'lng' => $lng, 'zoom' => $zoom, 'pitch' => 0, 'bearing' => 0];
    }

    /** @return array<string, mixed>|null */
    private static function fetchActiveMission(PDO $db, int $driverId): ?array
    {
        $stmt = $db->prepare("
            SELECT tm.*,
                   oa.name AS origin_name, oa.city AS origin_city, oa.code AS origin_code,
                   da.name AS destination_name, da.city AS destination_city, da.code AS destination_code,
                   v.registration_number AS vehicle_reg, v.type AS vehicle_type
            FROM transport_missions tm
            JOIN agencies oa ON tm.origin_agency_id = oa.id
            JOIN agencies da ON tm.destination_agency_id = da.id
            JOIN vehicles v ON tm.vehicle_id = v.id
            WHERE tm.driver_id = ?
              AND tm.status IN ('scheduled', 'in_progress')
            ORDER BY FIELD(tm.status, 'in_progress', 'scheduled'), tm.departure_time ASC
            LIMIT 1
        ");
        $stmt->execute([$driverId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /** @return list<array<string, mixed>> */
    private static function fetchDeliveries(PDO $db, int $missionId): array
    {
        $parcelSelect = parcel_schema_driver_parcel_select($db, 'p');
        $stmt = $db->prepare("
            SELECT {$parcelSelect}, p.id AS parcel_id, mp.status AS load_status, mp.loaded_at
            FROM mission_parcels mp
            JOIN parcels p ON p.id = mp.parcel_id
            WHERE mp.mission_id = ?
            ORDER BY
                FIELD(p.status, 'out_for_delivery', 'in_transit', 'assigned', 'pending', 'delivered', 'returned'),
                p.tracking_number ASC
        ");
        $stmt->execute([$missionId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $deliveries = [];
        $order = 1;

        foreach ($rows as $row) {
            $coords = self::resolveDeliveryCoords($row, $order);
            $address = trim((string) ($row['receiver_address'] ?? ''));
            $city = trim((string) ($row['receiver_city'] ?? ''));
            $deliveries[] = [
                'parcel_id' => (int) $row['parcel_id'],
                'tracking_number' => (string) $row['tracking_number'],
                'receiver_name' => (string) $row['receiver_name'],
                'receiver_phone' => (string) ($row['receiver_phone'] ?? ''),
                'address' => $address,
                'city' => $city,
                'full_address' => trim($address . ($city ? ', ' . $city : '')),
                'status' => (string) $row['status'],
                'load_status' => (string) ($row['load_status'] ?? 'pending'),
                'lat' => $coords[0] ?? null,
                'lng' => $coords[1] ?? null,
                'sort_order' => $order,
            ];
            $order++;
        }

        return $deliveries;
    }

    /** @param array<string, mixed> $row */
    private static function resolveDeliveryCoords(array $row, int $order): ?array
    {
        $city = trim((string) ($row['receiver_city'] ?? ''));
        if ($city === '') {
            return null;
        }

        $coords = agency_geocoder_lookup_city($city);
        if (!$coords) {
            return null;
        }

        $offset = ($order - 1) * 0.002;
        return [$coords[0] + $offset * 0.3, $coords[1] + $offset * 0.5];
    }

    private static function resolveAgencyPoint(PDO $db, int $agencyId, string $name, string $city, string $role, string $locale = 'fr'): ?array
    {
        $hasCoords = (bool) $db->query("SHOW COLUMNS FROM agencies LIKE 'latitude'")->fetch();
        $select = 'id, name, code, city, address, phone';
        if ($hasCoords) {
            $select .= ', latitude, longitude';
        }
        $hasType = (bool) $db->query("SHOW COLUMNS FROM agencies LIKE 'type'")->fetch();
        if ($hasType) {
            $select .= ', type';
        }

        $stmt = $db->prepare("SELECT {$select} FROM agencies WHERE id = ? LIMIT 1");
        $stmt->execute([$agencyId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }

        $coords = agency_geocoder_resolve_row($row, $db, true);
        if (!$coords) {
            return null;
        }

        if ($hasCoords && (($row['latitude'] ?? null) === null || ($row['longitude'] ?? null) === null)) {
            agency_geocoder_persist($db, $agencyId, $coords[0], $coords[1]);
        }

        return [
            'id' => $agencyId,
            'name' => (string) ($row['name'] ?? $name),
            'code' => (string) ($row['code'] ?? ''),
            'city' => (string) ($row['city'] ?? $city),
            'address' => (string) ($row['address'] ?? ''),
            'phone' => (string) ($row['phone'] ?? ''),
            'type' => (string) ($row['type'] ?? 'branch'),
            'type_label' => self::agencyTypeLabel((string) ($row['type'] ?? 'branch'), $locale),
            'role' => $role,
            'lat' => $coords[0],
            'lng' => $coords[1],
        ];
    }

    /** @return array<string, mixed>|null */
    private static function fetchVehicleState(PDO $db, int $vehicleId, ?array $fallbackOrigin): ?array
    {
        $stmt = $db->prepare("
            SELECT v.id, v.registration_number, v.type, v.status,
                   vl.latitude, vl.longitude, vl.speed_kmh, vl.heading, vl.recorded_at
            FROM vehicles v
            LEFT JOIN (
                SELECT vl1.*
                FROM vehicle_locations vl1
                INNER JOIN (
                    SELECT vehicle_id, MAX(recorded_at) AS max_time
                    FROM vehicle_locations WHERE vehicle_id = ?
                    GROUP BY vehicle_id
                ) latest ON vl1.vehicle_id = latest.vehicle_id AND vl1.recorded_at = latest.max_time
            ) vl ON vl.vehicle_id = v.id
            WHERE v.id = ?
            LIMIT 1
        ");
        $stmt->execute([$vehicleId, $vehicleId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }

        $trail = VehicleLocationService::fetchTrail($db, $vehicleId);
        $hasGps = $row['latitude'] !== null && $row['longitude'] !== null;
        $lat = null;
        $lng = null;

        if ($hasGps) {
            $lat = (float) $row['latitude'];
            $lng = (float) $row['longitude'];
        } elseif ($fallbackOrigin) {
            $lat = (float) $fallbackOrigin['lat'];
            $lng = (float) $fallbackOrigin['lng'];
        } else {
            return null;
        }

        $bearing = null;
        if ($row['heading'] !== null) {
            $bearing = (float) $row['heading'];
        } elseif ($hasGps && count($trail) >= 2) {
            $prev = $trail[count($trail) - 2];
            $last = $trail[count($trail) - 1];
            $bearing = self::bearing($prev['lat'], $prev['lng'], $last['lat'], $last['lng']);
        }

        return [
            'vehicle_id' => $vehicleId,
            'registration' => (string) $row['registration_number'],
            'type' => (string) ($row['type'] ?? 'van'),
            'status' => (string) ($row['status'] ?? 'available'),
            'lat' => $lat,
            'lng' => $lng,
            'speed' => $hasGps ? (float) ($row['speed_kmh'] ?? 0) : 0.0,
            'bearing' => $bearing,
            'trail' => $hasGps ? $trail : [],
            'is_live' => $hasGps,
            'last_update' => $hasGps ? (string) $row['recorded_at'] : null,
        ];
    }

    private static function bearing(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $lat1 = deg2rad($lat1);
        $lat2 = deg2rad($lat2);
        $dLng = deg2rad($lng2 - $lng1);
        $y = sin($dLng) * cos($lat2);
        $x = cos($lat1) * sin($lat2) - sin($lat1) * cos($lat2) * cos($dLng);

        return (rad2deg(atan2($y, $x)) + 360) % 360;
    }
}
