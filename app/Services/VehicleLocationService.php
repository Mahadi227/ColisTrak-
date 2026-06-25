<?php

declare(strict_types=1);

/**
 * Centralized vehicle GPS writes — shared by mobile API, driver portal, and future Flutter app.
 */
final class VehicleLocationService
{
    private const MIN_INTERVAL_SECONDS = 5;
    private const MIN_DISTANCE_METERS = 15.0;

    /**
     * @return array{success: bool, error?: string, mission_id?: int|null, recorded?: bool, skipped?: bool}
     */
    public static function record(
        PDO $db,
        int $vehicleId,
        int $driverId,
        float $latitude,
        float $longitude,
        ?float $speedKmh = null,
        ?float $heading = null,
        ?float $accuracyM = null
    ): array {
        if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
            return ['success' => false, 'error' => 'Invalid coordinates'];
        }

        $vehStmt = $db->prepare('SELECT id FROM vehicles WHERE id = ? LIMIT 1');
        $vehStmt->execute([$vehicleId]);
        if (!$vehStmt->fetch()) {
            return ['success' => false, 'error' => 'Vehicle not found'];
        }

        $missionStmt = $db->prepare("
            SELECT id FROM transport_missions
            WHERE vehicle_id = ? AND driver_id = ? AND status = 'in_progress'
            LIMIT 1
        ");
        $missionStmt->execute([$vehicleId, $driverId]);
        $missionRow = $missionStmt->fetch(PDO::FETCH_ASSOC);
        $missionId = $missionRow ? (int) $missionRow['id'] : null;

        if (!self::shouldRecord($db, $vehicleId, $latitude, $longitude)) {
            return [
                'success' => true,
                'mission_id' => $missionId,
                'recorded' => false,
                'skipped' => true,
            ];
        }

        $speedKmh = $speedKmh !== null ? max(0.0, $speedKmh) : 0.0;
        $heading = $heading !== null ? (int) round($heading) % 360 : null;

        $hasAccuracy = self::columnExists($db, 'vehicle_locations', 'accuracy_m');
        $hasHeading = self::columnExists($db, 'vehicle_locations', 'heading');

        $columns = ['vehicle_id', 'mission_id', 'latitude', 'longitude', 'speed_kmh'];
        $placeholders = ['?', '?', '?', '?', '?'];
        $values = [$vehicleId, $missionId, $latitude, $longitude, $speedKmh];

        if ($hasHeading) {
            $columns[] = 'heading';
            $placeholders[] = '?';
            $values[] = $heading;
        }
        if ($hasAccuracy) {
            $columns[] = 'accuracy_m';
            $placeholders[] = '?';
            $values[] = $accuracyM;
        }

        $sql = sprintf(
            'INSERT INTO vehicle_locations (%s) VALUES (%s)',
            implode(', ', $columns),
            implode(', ', $placeholders)
        );
        $stmt = $db->prepare($sql);
        $stmt->execute($values);

        return [
            'success' => true,
            'mission_id' => $missionId,
            'recorded' => true,
            'skipped' => false,
        ];
    }

    private static function shouldRecord(PDO $db, int $vehicleId, float $lat, float $lng): bool
    {
        $stmt = $db->prepare("
            SELECT latitude, longitude, speed_kmh, recorded_at
            FROM vehicle_locations
            WHERE vehicle_id = ?
            ORDER BY recorded_at DESC
            LIMIT 1
        ");
        $stmt->execute([$vehicleId]);
        $last = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$last) {
            return true;
        }

        $lastTime = strtotime((string) $last['recorded_at']);
        if ($lastTime && (time() - $lastTime) >= self::MIN_INTERVAL_SECONDS) {
            return true;
        }

        $dist = self::haversineMeters(
            (float) $last['latitude'],
            (float) $last['longitude'],
            $lat,
            $lng
        );

        return $dist >= self::MIN_DISTANCE_METERS;
    }

    public static function haversineMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earth = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return $earth * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    /** @return list<array{lat: float, lng: float, speed: float, time: string, heading?: int|null}> */
    public static function fetchTrail(PDO $db, int $vehicleId, int $hours = 8, int $limit = 120): array
    {
        try {
            $stmt = $db->prepare("
                SELECT latitude, longitude, speed_kmh, heading, recorded_at
                FROM vehicle_locations
                WHERE vehicle_id = ?
                  AND recorded_at >= DATE_SUB(NOW(), INTERVAL ? HOUR)
                ORDER BY recorded_at ASC
                LIMIT ?
            ");
            $stmt->execute([$vehicleId, $hours, $limit]);
            $trail = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
                $point = [
                    'lat' => (float) $row['latitude'],
                    'lng' => (float) $row['longitude'],
                    'speed' => (float) ($row['speed_kmh'] ?? 0),
                    'time' => (string) $row['recorded_at'],
                ];
                if (isset($row['heading']) && $row['heading'] !== null) {
                    $point['heading'] = (int) $row['heading'];
                }
                $trail[] = $point;
            }
            return $trail;
        } catch (Throwable) {
            return [];
        }
    }

    public static function trailDistanceKm(array $trail): float
    {
        if (count($trail) < 2) {
            return 0.0;
        }
        $meters = 0.0;
        for ($i = 1, $n = count($trail); $i < $n; $i++) {
            $meters += self::haversineMeters(
                (float) $trail[$i - 1]['lat'],
                (float) $trail[$i - 1]['lng'],
                (float) $trail[$i]['lat'],
                (float) $trail[$i]['lng']
            );
        }

        return round($meters / 1000, 2);
    }

    private static function columnExists(PDO $db, string $table, string $column): bool
    {
        static $cache = [];
        $key = $table . '.' . $column;
        if (!isset($cache[$key])) {
            $stmt = $db->prepare("SHOW COLUMNS FROM `{$table}` LIKE ?");
            $stmt->execute([$column]);
            $cache[$key] = (bool) $stmt->fetch();
        }

        return $cache[$key];
    }
}
