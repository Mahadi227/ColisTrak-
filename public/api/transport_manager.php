<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/Core/Auth.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/_admin_guard.php';

$db = Database::connect();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? null;
$input = json_decode(file_get_contents('php://input') ?: '', true) ?? $_POST;

function transport_api_json(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

/** @return list<string> */
function transport_mission_statuses(): array
{
    return ['scheduled', 'in_progress', 'completed', 'cancelled'];
}

/** @return array{clause: string, params: array<int, mixed>} */
function transport_api_agency_scope(): array
{
    $role = $_SESSION['role'] ?? '';
    $agencyId = isset($_SESSION['agency_id']) ? (int) $_SESSION['agency_id'] : null;

    if (in_array($role, ['super_admin', 'admin'], true) || !$agencyId) {
        return ['clause' => '', 'params' => []];
    }

    return [
        'clause' => ' AND (m.origin_agency_id = ? OR m.destination_agency_id = ?)',
        'params' => [$agencyId, $agencyId],
    ];
}

/** @return array{clause: string, params: array<int, mixed>} */
function transport_api_vehicle_scope(): array
{
    $role = $_SESSION['role'] ?? '';
    $agencyId = isset($_SESSION['agency_id']) ? (int) $_SESSION['agency_id'] : null;

    if (in_array($role, ['super_admin', 'admin'], true) || !$agencyId) {
        return ['clause' => '', 'params' => []];
    }

    return [
        'clause' => ' AND v.agency_id = ?',
        'params' => [$agencyId],
    ];
}

/** @return list<array<string, mixed>> */
function transport_api_fetch_drivers(PDO $db): array
{
    try {
        $rows = $db->query("
            SELECT u.id, u.first_name, u.last_name
            FROM users u
            JOIN roles r ON u.role_id = r.id
            WHERE u.status = 'active'
              AND (r.name IN ('chauffeur', 'driver') OR r.slug IN ('chauffeur', 'driver'))
            ORDER BY u.first_name, u.last_name
        ")->fetchAll() ?: [];
        if ($rows) {
            return $rows;
        }
    } catch (PDOException $e) {
        // legacy roles without slug
    }

    return $db->query("
        SELECT u.id, u.first_name, u.last_name
        FROM users u
        JOIN roles r ON u.role_id = r.id
        WHERE u.status = 'active' AND r.name IN ('chauffeur', 'driver')
        ORDER BY u.first_name, u.last_name
    ")->fetchAll() ?: [];
}

try {
    if ($method === 'GET') {
        if ($action === 'init') {
            $scope = transport_api_agency_scope();
            $vScope = transport_api_vehicle_scope();

            $statusFilter = trim((string) ($_GET['status'] ?? ''));
            $missionWhere = ' WHERE 1=1' . $scope['clause'];
            $missionParams = $scope['params'];

            if ($statusFilter !== '' && in_array($statusFilter, transport_mission_statuses(), true)) {
                $missionWhere .= ' AND m.status = ?';
                $missionParams[] = $statusFilter;
            }

            $missionsSql = "
                SELECT m.*, v.registration_number, v.type AS vehicle_type, v.status AS vehicle_status,
                       u.first_name, u.last_name,
                       a1.name AS origin, a2.name AS destination,
                       (SELECT COUNT(*) FROM mission_parcels mp WHERE mp.mission_id = m.id) AS parcel_count,
                       (SELECT COALESCE(SUM(p.weight_kg), 0) FROM mission_parcels mp JOIN parcels p ON mp.parcel_id = p.id WHERE mp.mission_id = m.id) AS total_weight_kg
                FROM transport_missions m
                JOIN vehicles v ON m.vehicle_id = v.id
                JOIN users u ON m.driver_id = u.id
                JOIN agencies a1 ON m.origin_agency_id = a1.id
                JOIN agencies a2 ON m.destination_agency_id = a2.id
                {$missionWhere}
                ORDER BY m.created_at DESC
                LIMIT 200
            ";
            $missionsStmt = $db->prepare($missionsSql);
            $missionsStmt->execute($missionParams);
            $missions = $missionsStmt->fetchAll() ?: [];

            $vehiclesSql = 'SELECT v.* FROM vehicles v WHERE 1=1' . $vScope['clause'] . ' ORDER BY v.status, v.registration_number';
            $vehiclesStmt = $db->prepare($vehiclesSql);
            $vehiclesStmt->execute($vScope['params']);
            $vehicles = $vehiclesStmt->fetchAll() ?: [];

            $drivers = transport_api_fetch_drivers($db);
            $agencies = $db->query('SELECT id, name FROM agencies ORDER BY name')->fetchAll() ?: [];

            $stats = [
                'scheduled'       => 0,
                'in_progress'     => 0,
                'completed'       => 0,
                'fleet_available' => 0,
            ];
            foreach ($missions as $m) {
                $s = (string) ($m['status'] ?? '');
                if (isset($stats[$s])) {
                    $stats[$s]++;
                }
            }
            foreach ($vehicles as $v) {
                if (($v['status'] ?? '') === 'available') {
                    $stats['fleet_available']++;
                }
            }

            transport_api_json(200, [
                'success'  => true,
                'missions' => $missions,
                'vehicles' => $vehicles,
                'drivers'  => $drivers,
                'agencies' => $agencies,
                'stats'    => $stats,
            ]);
        }

        if ($action === 'get_manifest') {
            $missionId = isset($_GET['mission_id']) ? (int) $_GET['mission_id'] : 0;
            if ($missionId <= 0) {
                transport_api_json(400, ['error' => 'mission_id required']);
            }

            $scope = transport_api_agency_scope();
            $missionSql = 'SELECT m.id, m.origin_agency_id, m.reference, m.status FROM transport_missions m WHERE m.id = ?' . $scope['clause'];
            $missionParams = array_merge([$missionId], $scope['params']);
            $missionStmt = $db->prepare($missionSql);
            $missionStmt->execute($missionParams);
            $mission = $missionStmt->fetch();

            if (!$mission) {
                transport_api_json(404, ['error' => 'Mission not found']);
            }

            $loadedStmt = $db->prepare("
                SELECT p.id, p.tracking_number, p.receiver_name, p.weight_kg, mp.status AS manifest_status
                FROM mission_parcels mp
                JOIN parcels p ON mp.parcel_id = p.id
                WHERE mp.mission_id = ?
                ORDER BY p.tracking_number
            ");
            $loadedStmt->execute([$missionId]);
            $manifest = $loadedStmt->fetchAll() ?: [];

            $pendingStmt = $db->prepare("
                SELECT p.id, p.tracking_number, p.receiver_name, p.weight_kg, p.status
                FROM parcels p
                WHERE (
                    p.current_agency_id = :origin_id
                    OR (p.current_agency_id IS NULL AND p.origin_agency_id = :origin_id)
                )
                AND p.status IN ('pending', 'received_at_agency', 'received', 'processing')
                AND p.id NOT IN (SELECT parcel_id FROM mission_parcels WHERE mission_id = :mission_id)
                ORDER BY p.created_at DESC
                LIMIT 100
            ");
            $pendingStmt->execute([
                'origin_id'  => $mission['origin_agency_id'],
                'mission_id' => $missionId,
            ]);
            $pending = $pendingStmt->fetchAll() ?: [];

            $totalWeight = 0.0;
            foreach ($manifest as $row) {
                $totalWeight += (float) ($row['weight_kg'] ?? 0);
            }

            transport_api_json(200, [
                'success'      => true,
                'mission'      => $mission,
                'manifest'     => $manifest,
                'pending'      => $pending,
                'total_weight' => round($totalWeight, 2),
            ]);
        }

        transport_api_json(400, ['error' => 'Unknown action']);
    }

    if ($method === 'POST') {
        if ($action === 'create_mission') {
            foreach (['vehicle_id', 'driver_id', 'origin_agency_id', 'destination_agency_id'] as $field) {
                if (empty($input[$field])) {
                    transport_api_json(400, ['error' => "Missing required field: {$field}"]);
                }
            }

            if ((int) $input['origin_agency_id'] === (int) $input['destination_agency_id']) {
                transport_api_json(400, ['error' => 'Origin and destination must differ']);
            }

            $reference = 'MISS-' . date('ymd') . '-' . strtoupper(substr(uniqid(), -4));

            $stmt = $db->prepare("
                INSERT INTO transport_missions (reference, vehicle_id, driver_id, origin_agency_id, destination_agency_id, status)
                VALUES (:ref, :vid, :did, :orig, :dest, 'scheduled')
            ");
            $stmt->execute([
                'ref'  => $reference,
                'vid'  => (int) $input['vehicle_id'],
                'did'  => (int) $input['driver_id'],
                'orig' => (int) $input['origin_agency_id'],
                'dest' => (int) $input['destination_agency_id'],
            ]);

            transport_api_json(201, [
                'success'    => true,
                'message'    => 'Mission created',
                'mission_id' => (int) $db->lastInsertId(),
                'reference'  => $reference,
            ]);
        }

        if ($action === 'update_mission_status') {
            if (empty($input['mission_id']) || empty($input['status'])) {
                transport_api_json(400, ['error' => 'mission_id and status required']);
            }

            $status = (string) $input['status'];
            if (!in_array($status, transport_mission_statuses(), true)) {
                transport_api_json(400, ['error' => 'Invalid status']);
            }

            $missionId = (int) $input['mission_id'];
            $scope = transport_api_agency_scope();
            $checkSql = 'SELECT id FROM transport_missions m WHERE m.id = ?' . $scope['clause'];
            $check = $db->prepare($checkSql);
            $check->execute(array_merge([$missionId], $scope['params']));
            if (!$check->fetch()) {
                transport_api_json(403, ['error' => 'Mission not found or access denied']);
            }

            $db->beginTransaction();

            $stmt = $db->prepare('UPDATE transport_missions SET status = :status, updated_at = NOW() WHERE id = :id');
            $stmt->execute(['status' => $status, 'id' => $missionId]);

            if ($status === 'in_progress') {
                $db->prepare('UPDATE transport_missions SET departure_time = COALESCE(departure_time, NOW()) WHERE id = ?')->execute([$missionId]);
                $db->prepare("UPDATE vehicles SET status = 'in_transit' WHERE id = (SELECT vehicle_id FROM transport_missions WHERE id = ?)")->execute([$missionId]);
                $db->prepare("UPDATE parcels SET status = 'in_transit', updated_at = NOW() WHERE id IN (SELECT parcel_id FROM mission_parcels WHERE mission_id = ?)")->execute([$missionId]);
            } elseif ($status === 'completed') {
                $db->prepare('UPDATE transport_missions SET actual_arrival_time = NOW() WHERE id = ?')->execute([$missionId]);
                $db->prepare("UPDATE vehicles SET status = 'available' WHERE id = (SELECT vehicle_id FROM transport_missions WHERE id = ?)")->execute([$missionId]);
            }

            $db->commit();
            transport_api_json(200, ['success' => true, 'message' => 'Status updated']);
        }

        if ($action === 'add_to_manifest') {
            if (empty($input['mission_id']) || empty($input['parcel_id'])) {
                transport_api_json(400, ['error' => 'mission_id and parcel_id required']);
            }

            $missionId = (int) $input['mission_id'];
            $parcelId = (int) $input['parcel_id'];

            $scope = transport_api_agency_scope();
            $check = $db->prepare("SELECT id FROM transport_missions m WHERE m.id = ? AND m.status = 'scheduled'" . $scope['clause']);
            $check->execute(array_merge([$missionId], $scope['params']));
            if (!$check->fetch()) {
                transport_api_json(403, ['error' => 'Mission not found or not editable']);
            }

            $stmt = $db->prepare("INSERT IGNORE INTO mission_parcels (mission_id, parcel_id, status, loaded_at) VALUES (?, ?, 'loaded', NOW())");
            $stmt->execute([$missionId, $parcelId]);

            transport_api_json(200, ['success' => true, 'message' => 'Parcel added to manifest']);
        }

        if ($action === 'remove_from_manifest') {
            if (empty($input['mission_id']) || empty($input['parcel_id'])) {
                transport_api_json(400, ['error' => 'mission_id and parcel_id required']);
            }

            $stmt = $db->prepare('DELETE FROM mission_parcels WHERE mission_id = ? AND parcel_id = ?');
            $stmt->execute([(int) $input['mission_id'], (int) $input['parcel_id']]);

            transport_api_json(200, ['success' => true, 'message' => 'Parcel removed from manifest']);
        }

        transport_api_json(400, ['error' => 'Unknown action']);
    }

    transport_api_json(405, ['error' => 'Method not allowed']);
} catch (Throwable $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    transport_api_json(500, ['error' => 'Server error: ' . $e->getMessage()]);
}
