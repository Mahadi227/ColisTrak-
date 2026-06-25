<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/Core/Auth.php';
require_once dirname(__DIR__, 2) . '/app/Services/DriverPortalService.php';
require_once dirname(__DIR__, 2) . '/app/Services/ParcelSchema.php';
require_once dirname(__DIR__) . '/includes/driver_layout.php';

/**
 * @return array<string, mixed>
 */
function driver_page_init(): array
{
    $auth = new Auth();
    $auth->requireLogin();

    $role = $_SESSION['role_slug'] ?? $_SESSION['role'] ?? '';
    $driverRoles = ['chauffeur', 'driver'];
    if (!in_array($role, $driverRoles, true)) {
        header('Location: ' . Auth::url('admin/dashboard.php'));
        exit;
    }

    $locale = driver_locale();
    $driverId = (int) ($_SESSION['user_id'] ?? 0);
    $data = driver_fetch_operational_data($driverId);
    $db = Database::connect();
    $deliverySettings = DriverPortalService::deliverySettings($db);

    return array_merge($data, [
        'locale' => $locale,
        'driverId' => $driverId,
        'driverName' => $_SESSION['name'] ?? 'Driver',
        'agencyId' => $_SESSION['agency_id'] ?? null,
        'assetsPrefix' => Auth::url('assets/'),
        'apiUrl' => Auth::url('api'),
        'driverPortalApi' => Auth::url('api/driver_portal.php'),
        'deliverySettings' => $deliverySettings,
        'logoutUrl' => Auth::url('logout.php'),
    ]);
}

/**
 * @return array<string, mixed>
 */
function driver_fetch_operational_data(int $driverId): array
{
    $db = Database::connect();

    $mission = null;
    $vehicleId = null;
    $stats = ['delivered_today' => 0, 'remaining' => 0, 'assigned' => 0];

    try {
        $stmt = $db->prepare("
            SELECT tm.*,
                   oa.name AS origin_name,
                   da.name AS destination_name,
                   v.registration_number AS vehicle_reg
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
        $mission = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        if ($mission) {
            $vehicleId = (int) $mission['vehicle_id'];
        }

        $stmtStats = $db->prepare("
            SELECT
                SUM(CASE WHEN p.status = 'delivered' AND DATE(p.updated_at) = CURDATE() THEN 1 ELSE 0 END) AS delivered_today,
                SUM(CASE WHEN p.status IN ('in_transit', 'out_for_delivery') THEN 1 ELSE 0 END) AS remaining,
                SUM(CASE WHEN p.status IN ('pending', 'in_transit', 'out_for_delivery') THEN 1 ELSE 0 END) AS assigned
            FROM mission_parcels mp
            JOIN parcels p ON p.id = mp.parcel_id
            JOIN transport_missions tm ON tm.id = mp.mission_id
            WHERE tm.driver_id = ?
              AND tm.status IN ('scheduled', 'in_progress')
        ");
        $stmtStats->execute([$driverId]);
        $row = $stmtStats->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $stats = [
                'delivered_today' => (int) ($row['delivered_today'] ?? 0),
                'remaining' => (int) ($row['remaining'] ?? 0),
                'assigned' => (int) ($row['assigned'] ?? 0),
            ];
        }
    } catch (Throwable) {
        // Tables may not exist in fresh installs — keep defaults
    }

    if (!$vehicleId) {
        try {
            $stmtV = $db->prepare("
                SELECT vehicle_id FROM transport_missions
                WHERE driver_id = ? ORDER BY created_at DESC LIMIT 1
            ");
            $stmtV->execute([$driverId]);
            $lastVehicle = $stmtV->fetchColumn();
            if ($lastVehicle) {
                $vehicleId = (int) $lastVehicle;
            }
        } catch (Throwable) {
        }
    }

    return [
        'mission' => $mission,
        'vehicleId' => $vehicleId,
        'stats' => $stats,
    ];
}

/**
 * @return list<array<string, mixed>>
 */
function driver_fetch_parcels_by_status(int $driverId, string $statusFilter): array
{
    $db = Database::connect();
    $statuses = match ($statusFilter) {
        'assigned' => ['pending', 'in_transit'],
        'active' => ['out_for_delivery'],
        'completed' => ['delivered'],
        'failed' => ['returned', 'cancelled', 'lost'],
        default => [],
    };

    if ($statuses === []) {
        return [];
    }

    $placeholders = implode(',', array_fill(0, count($statuses), '?'));
    $params = array_merge([$driverId], $statuses);

    try {
        $parcelSelect = parcel_schema_driver_parcel_select($db, 'p');
        $stmt = $db->prepare("
            SELECT {$parcelSelect}, tm.reference AS mission_ref
            FROM mission_parcels mp
            JOIN parcels p ON p.id = mp.parcel_id
            JOIN transport_missions tm ON tm.id = mp.mission_id
            WHERE tm.driver_id = ?
              AND p.status IN ($placeholders)
            ORDER BY p.updated_at DESC
            LIMIT 50
        ");
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable) {
        return [];
    }
}
