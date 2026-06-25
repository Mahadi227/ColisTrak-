<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Branch Manager portal — strict single-branch data access.
 */
final class BranchPortalService
{
  /** @var list<string> */
  public const ACCESS_ROLES = ['branch_manager', 'chef_agence'];

  public static function canAccessPortal(string $roleSlug): bool
  {
    return in_array($roleSlug, self::ACCESS_ROLES, true);
  }

  /**
   * @return array{agency_id: int, agency: array<string, mixed>}|null
   */
  public static function resolveBranchContext(\PDO $db, int $agencyId): ?array
  {
    if ($agencyId <= 0) {
      return null;
    }

    $stmt = $db->prepare('
      SELECT a.*, pa.name AS parent_name
      FROM agencies a
      LEFT JOIN agencies pa ON pa.id = a.parent_agency_id
      WHERE a.id = ? AND a.is_active = 1
      LIMIT 1
    ');
    $stmt->execute([$agencyId]);
    $agency = $stmt->fetch(\PDO::FETCH_ASSOC);

    if (!$agency || (string) ($agency['type'] ?? '') !== 'branch') {
      return null;
    }

    return [
      'agency_id' => $agencyId,
      'agency' => $agency,
    ];
  }

  /** @return array{clause: string, params: array<int, mixed>, agency_id: int} */
  public static function parcelScope(int $agencyId): array
  {
    return [
      'clause' => ' AND (p.origin_agency_id = ? OR p.destination_agency_id = ? OR p.current_agency_id = ?)',
      'params' => [$agencyId, $agencyId, $agencyId],
      'agency_id' => $agencyId,
    ];
  }

  /** @return array{clause: string, params: array<int, mixed>, agency_id: int} */
  public static function agencyScope(int $agencyId): array
  {
    return [
      'clause' => ' AND agency_id = ?',
      'params' => [$agencyId],
      'agency_id' => $agencyId,
    ];
  }

  /** @return array{clause: string, params: array<int, mixed>, agency_id: int} */
  public static function missionScope(int $agencyId): array
  {
    return [
      'clause' => ' AND (m.origin_agency_id = ? OR m.destination_agency_id = ?)',
      'params' => [$agencyId, $agencyId],
      'agency_id' => $agencyId,
    ];
  }

  private static function scalar(\PDO $db, string $sql, array $params = []): int
  {
    $stmt = $db->prepare($sql);
    $stmt->execute($params);

    return (int) $stmt->fetchColumn();
  }

  private static function tryScalar(\PDO $db, string $sql, array $params = []): int
  {
    try {
      return self::scalar($db, $sql, $params);
    } catch (\Throwable) {
      return 0;
    }
  }

  /** @return array<string, int|float> */
  public static function dashboardKpis(\PDO $db, int $agencyId): array
  {
    $ps = self::parcelScope($agencyId);
    $where = ' WHERE 1=1' . $ps['clause'];
    $params = $ps['params'];

    $totalParcels = self::scalar($db, 'SELECT COUNT(*) FROM parcels p' . $where, $params);
    $inTransit = self::scalar(
      $db,
      "SELECT COUNT(*) FROM parcels p{$where} AND p.status IN ('in_transit', 'out_for_delivery', 'assigned')",
      $params
    );
    $deliveredToday = self::scalar(
      $db,
      "SELECT COUNT(*) FROM parcels p{$where} AND p.status = 'delivered' AND DATE(p.updated_at) = CURDATE()",
      $params
    );
    $pending = self::scalar(
      $db,
      "SELECT COUNT(*) FROM parcels p{$where} AND p.status IN ('pending', 'received_at_agency', 'received', 'processing')",
      $params
    );

    $ms = self::missionScope($agencyId);
    $activeMissions = self::tryScalar(
      $db,
      "SELECT COUNT(*) FROM transport_missions m WHERE m.status IN ('scheduled', 'in_progress'){$ms['clause']}",
      $ms['params']
    );

    $staffCount = self::tryScalar(
      $db,
      "SELECT COUNT(*) FROM users u WHERE u.status = 'active' AND u.agency_id = ?",
      [$agencyId]
    );

    $driverCount = self::tryScalar(
      $db,
      "
      SELECT COUNT(*) FROM users u
      JOIN roles r ON r.id = u.role_id
      WHERE u.status = 'active' AND u.agency_id = ?
        AND (r.name IN ('chauffeur', 'driver') OR r.slug IN ('chauffeur', 'driver'))
      ",
      [$agencyId]
    );

    $deliveredTotal = self::scalar(
      $db,
      "SELECT COUNT(*) FROM parcels p{$where} AND p.status = 'delivered'",
      $params
    );
    $deliveryRate = $totalParcels > 0 ? round(($deliveredTotal / $totalParcels) * 100, 1) : 0.0;

    return [
      'total_parcels' => $totalParcels,
      'in_transit' => $inTransit,
      'delivered_today' => $deliveredToday,
      'pending' => $pending,
      'active_missions' => $activeMissions,
      'staff_count' => $staffCount,
      'driver_count' => $driverCount,
      'delivery_rate' => $deliveryRate,
    ];
  }

  /** @return list<array<string, mixed>> */
  public static function statusBreakdown(\PDO $db, int $agencyId, int $limit = 8): array
  {
    $ps = self::parcelScope($agencyId);
    $sql = "SELECT p.status, COUNT(*) AS cnt FROM parcels p WHERE 1=1{$ps['clause']} GROUP BY p.status ORDER BY cnt DESC LIMIT {$limit}";

    try {
      $stmt = $db->prepare($sql);
      $stmt->execute($ps['params']);

      return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    } catch (\Throwable) {
      return [];
    }
  }

  /** @return list<array<string, mixed>> */
  public static function recentActivity(\PDO $db, int $agencyId, int $limit = 10): array
  {
    $ps = self::parcelScope($agencyId);
    $historyTable = self::historyTable($db);

    try {
      $stmt = $db->prepare("
        SELECT h.status, h.created_at, p.tracking_number, u.first_name, u.last_name
        FROM {$historyTable} h
        JOIN parcels p ON h.parcel_id = p.id
        LEFT JOIN users u ON h.handled_by = u.id
        WHERE 1=1{$ps['clause']}
        ORDER BY h.created_at DESC
        LIMIT {$limit}
      ");
      $stmt->execute($ps['params']);

      return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    } catch (\Throwable) {
      return [];
    }
  }

  /** @return array<string, mixed> */
  public static function performanceMetrics(\PDO $db, int $agencyId, int $days = 30): array
  {
    $days = max(7, min($days, 90));
    $ps = self::parcelScope($agencyId);

    $delivered = self::scalar(
      $db,
      "SELECT COUNT(*) FROM parcels p WHERE p.status = 'delivered' AND p.updated_at >= DATE_SUB(NOW(), INTERVAL {$days} DAY){$ps['clause']}",
      $ps['params']
    );
    $created = self::scalar(
      $db,
      "SELECT COUNT(*) FROM parcels p WHERE p.created_at >= DATE_SUB(NOW(), INTERVAL {$days} DAY){$ps['clause']}",
      $ps['params']
    );
    $failed = self::scalar(
      $db,
      "SELECT COUNT(*) FROM parcels p WHERE p.status IN ('returned', 'cancelled', 'lost') AND p.updated_at >= DATE_SUB(NOW(), INTERVAL {$days} DAY){$ps['clause']}",
      $ps['params']
    );

    $ms = self::missionScope($agencyId);
    $missionsCompleted = self::tryScalar(
      $db,
      "SELECT COUNT(*) FROM transport_missions m WHERE m.status = 'completed' AND m.updated_at >= DATE_SUB(NOW(), INTERVAL {$days} DAY){$ms['clause']}",
      $ms['params']
    );

    $successRate = $created > 0 ? round(($delivered / $created) * 100, 1) : 0.0;

    return [
      'days' => $days,
      'parcels_created' => $created,
      'parcels_delivered' => $delivered,
      'parcels_failed' => $failed,
      'missions_completed' => $missionsCompleted,
      'success_rate' => $successRate,
    ];
  }

  /** @return list<array<string, mixed>> */
  public static function listStaff(\PDO $db, int $agencyId, ?string $q = null): array
  {
    $sql = "
      SELECT u.id, u.first_name, u.last_name, u.email, u.phone, u.status, u.last_login_at,
             r.name AS role_name
      FROM users u
      JOIN roles r ON r.id = u.role_id
      WHERE u.agency_id = ?
    ";
    $params = [$agencyId];

    if ($q !== null && $q !== '') {
      $sql .= ' AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)';
      $like = '%' . $q . '%';
      $params[] = $like;
      $params[] = $like;
      $params[] = $like;
    }

    $sql .= ' ORDER BY u.first_name, u.last_name LIMIT 200';

    $stmt = $db->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
  }

  /** @return list<array<string, mixed>> */
  public static function listDrivers(\PDO $db, int $agencyId): array
  {
    $stmt = $db->prepare("
      SELECT u.id, u.first_name, u.last_name, u.email, u.phone, u.status,
             (
               SELECT COUNT(*) FROM transport_missions m
               WHERE m.driver_id = u.id AND m.status IN ('scheduled', 'in_progress')
                 AND (m.origin_agency_id = ? OR m.destination_agency_id = ?)
             ) AS active_missions,
             (
               SELECT COUNT(*) FROM transport_missions m
               WHERE m.driver_id = u.id AND m.status = 'completed'
                 AND DATE(m.updated_at) = CURDATE()
             ) AS completed_today
      FROM users u
      JOIN roles r ON r.id = u.role_id
      WHERE u.agency_id = ? AND u.status = 'active'
        AND (r.name IN ('chauffeur', 'driver') OR r.slug IN ('chauffeur', 'driver'))
      ORDER BY u.first_name, u.last_name
    ");
    $stmt->execute([$agencyId, $agencyId, $agencyId]);

    return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
  }

  /** @return list<array<string, mixed>> */
  public static function listParcels(\PDO $db, int $agencyId, ?string $status = null, ?string $q = null, int $limit = 100): array
  {
    $ps = self::parcelScope($agencyId);
    $sql = "
      SELECT p.id, p.tracking_number, p.status, p.recipient_name, p.recipient_phone,
             p.weight_kg, p.created_at, p.updated_at,
             oa.name AS origin_name, da.name AS destination_name
      FROM parcels p
      LEFT JOIN agencies oa ON oa.id = p.origin_agency_id
      LEFT JOIN agencies da ON da.id = p.destination_agency_id
      WHERE 1=1{$ps['clause']}
    ";
    $params = $ps['params'];

    if ($status !== null && $status !== '' && $status !== 'all') {
      $sql .= ' AND p.status = ?';
      $params[] = $status;
    }

    if ($q !== null && $q !== '') {
      $sql .= ' AND (p.tracking_number LIKE ? OR p.recipient_name LIKE ? OR p.recipient_phone LIKE ?)';
      $like = '%' . $q . '%';
      $params[] = $like;
      $params[] = $like;
      $params[] = $like;
    }

    $sql .= ' ORDER BY p.updated_at DESC LIMIT ' . max(1, min($limit, 200));

    $stmt = $db->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
  }

  /** @return list<array<string, mixed>> */
  public static function listShipments(\PDO $db, int $agencyId, ?string $status = null): array
  {
    $ms = self::missionScope($agencyId);
    $sql = "
      SELECT m.id, m.reference, m.status, m.departure_time, m.arrival_time, m.created_at,
             oa.name AS origin_name, da.name AS destination_name,
             v.registration_number AS vehicle_reg,
             CONCAT(u.first_name, ' ', u.last_name) AS driver_name, u.id AS driver_id,
             (SELECT COUNT(*) FROM mission_parcels mp WHERE mp.mission_id = m.id) AS parcel_count
      FROM transport_missions m
      JOIN agencies oa ON oa.id = m.origin_agency_id
      JOIN agencies da ON da.id = m.destination_agency_id
      LEFT JOIN vehicles v ON v.id = m.vehicle_id
      LEFT JOIN users u ON u.id = m.driver_id
      WHERE 1=1{$ms['clause']}
    ";
    $params = $ms['params'];

    if ($status !== null && $status !== '' && $status !== 'all') {
      $sql .= ' AND m.status = ?';
      $params[] = $status;
    }

    $sql .= ' ORDER BY m.created_at DESC LIMIT 100';

    $stmt = $db->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
  }

  /** @return list<array<string, mixed>> */
  public static function listCustomers(\PDO $db, int $agencyId, ?string $q = null): array
  {
    if (!self::hasTable($db, 'customers')) {
      return [];
    }

    $ps = self::parcelScope($agencyId);
    $sql = "
      SELECT DISTINCT c.id, c.customer_code, c.full_name, c.phone, c.email, c.status, c.type,
             (SELECT COUNT(*) FROM parcels p WHERE p.sender_customer_id = c.id{$ps['clause']}) AS shipment_count
      FROM customers c
      WHERE c.status = 'active'
        AND (
          c.preferred_agency_id = ?
          OR EXISTS (
            SELECT 1 FROM parcels p
            WHERE p.sender_customer_id = c.id{$ps['clause']}
          )
        )
    ";
    $params = array_merge([$agencyId], $ps['params'], $ps['params']);

    if ($q !== null && $q !== '') {
      $sql .= ' AND (c.full_name LIKE ? OR c.phone LIKE ? OR c.email LIKE ? OR c.customer_code LIKE ?)';
      $like = '%' . $q . '%';
      $params[] = $like;
      $params[] = $like;
      $params[] = $like;
      $params[] = $like;
    }

    $sql .= ' ORDER BY c.full_name LIMIT 100';

    try {
      $stmt = $db->prepare($sql);
      $stmt->execute($params);

      return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    } catch (\Throwable) {
      return [];
    }
  }

  /** @return array<string, mixed> */
  public static function dailyOperations(\PDO $db, int $agencyId): array
  {
    $ps = self::parcelScope($agencyId);
    $where = ' WHERE 1=1' . $ps['clause'];
    $params = $ps['params'];

    return [
      'received_today' => self::scalar(
        $db,
        "SELECT COUNT(*) FROM parcels p{$where} AND DATE(p.created_at) = CURDATE()",
        $params
      ),
      'dispatched_today' => self::scalar(
        $db,
        "SELECT COUNT(*) FROM parcels p{$where} AND p.status IN ('in_transit', 'out_for_delivery') AND DATE(p.updated_at) = CURDATE()",
        $params
      ),
      'delivered_today' => self::scalar(
        $db,
        "SELECT COUNT(*) FROM parcels p{$where} AND p.status = 'delivered' AND DATE(p.updated_at) = CURDATE()",
        $params
      ),
      'missions_today' => self::tryScalar(
        $db,
        'SELECT COUNT(*) FROM transport_missions m
         WHERE DATE(m.departure_time) = CURDATE()
           AND (m.origin_agency_id = ? OR m.destination_agency_id = ?)',
        [$agencyId, $agencyId]
      ),
      'vehicles_available' => self::tryScalar(
        $db,
        "SELECT COUNT(*) FROM vehicles v WHERE v.agency_id = ? AND v.status = 'available'",
        [$agencyId]
      ),
      'vehicles_in_transit' => self::tryScalar(
        $db,
        "SELECT COUNT(*) FROM vehicles v WHERE v.agency_id = ? AND v.status = 'in_transit'",
        [$agencyId]
      ),
    ];
  }

  /** @return list<array<string, mixed>> */
  public static function listVehiclesForMap(\PDO $db, int $agencyId): array
  {
    $stmt = $db->prepare("
      SELECT v.id, v.registration_number, v.type, v.status, v.agency_id,
             a.name AS agency_name, a.latitude, a.longitude, a.city
      FROM vehicles v
      JOIN agencies a ON a.id = v.agency_id
      WHERE v.agency_id = ?
      ORDER BY v.registration_number
    ");
    $stmt->execute([$agencyId]);

    return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
  }

  /**
   * @return array{success: bool, error?: string}
   */
  public static function assignDriverToMission(\PDO $db, int $agencyId, int $missionId, int $driverId): array
  {
    $ms = self::missionScope($agencyId);
    $stmt = $db->prepare("SELECT m.id, m.driver_id FROM transport_missions m WHERE m.id = ?{$ms['clause']} LIMIT 1");
    $stmt->execute(array_merge([$missionId], $ms['params']));
    $mission = $stmt->fetch(\PDO::FETCH_ASSOC);

    if (!$mission) {
      return ['success' => false, 'error' => 'Mission not found or not in your branch.'];
    }

    $dstmt = $db->prepare("
      SELECT u.id FROM users u
      JOIN roles r ON r.id = u.role_id
      WHERE u.id = ? AND u.agency_id = ? AND u.status = 'active'
        AND (r.name IN ('chauffeur', 'driver') OR r.slug IN ('chauffeur', 'driver'))
      LIMIT 1
    ");
    $dstmt->execute([$driverId, $agencyId]);

    if (!$dstmt->fetch()) {
      return ['success' => false, 'error' => 'Driver not found in your branch.'];
    }

    $upd = $db->prepare('UPDATE transport_missions SET driver_id = ?, updated_at = NOW() WHERE id = ?');
    $upd->execute([$driverId, $missionId]);

    return ['success' => true];
  }

  private static function historyTable(\PDO $db): string
  {
    try {
      return $db->query("SHOW TABLES LIKE 'parcel_status_history'")->fetch()
        ? 'parcel_status_history'
        : 'parcel_tracking_history';
    } catch (\Throwable) {
      return 'parcel_tracking_history';
    }
  }

  private static function hasTable(\PDO $db, string $table): bool
  {
    try {
      return (bool) $db->query("SHOW TABLES LIKE " . $db->quote($table))->fetch();
    } catch (\Throwable) {
      return false;
    }
  }
}
