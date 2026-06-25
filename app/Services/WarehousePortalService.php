<?php

declare(strict_types=1);

namespace App\Services;

require_once __DIR__ . '/WarehouseProvisioner.php';

/**
 * Warehouse portal — fast parcel handling, slot assignment, sorting & loading.
 */
final class WarehousePortalService
{
    /** @var list<string> */
    public const ACCESS_ROLES = ['magasinier'];

    public static function canAccessPortal(string $roleSlug): bool
    {
        return in_array($roleSlug, self::ACCESS_ROLES, true)
            || (new \Auth())->hasPermission('manage_warehouses');
    }

    public static function ensureTables(\PDO $db): void
    {
        $migration = dirname(__DIR__, 2) . '/database/migrations/025_warehouse_portal.sql';
        if (!is_readable($migration)) {
            return;
        }
        $sql = file_get_contents($migration);
        if ($sql === false) {
            return;
        }
        foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
            if ($statement === '' || str_starts_with($statement, '--') || !preg_match('/CREATE TABLE/i', $statement)) {
                continue;
            }
            try {
                $db->exec($statement);
            } catch (\Throwable) {
            }
        }
    }

    /**
     * @return array{agency_id: int, agency: array<string, mixed>}|null
     */
    public static function resolveAgencyContext(\PDO $db, int $agencyId): ?array
    {
        if ($agencyId <= 0) {
            return null;
        }
        $activeClause = self::hasColumn($db, 'agencies', 'is_active') ? ' AND is_active = 1' : '';
        $stmt = $db->prepare('SELECT * FROM agencies WHERE id = ?' . $activeClause . ' LIMIT 1');
        $stmt->execute([$agencyId]);
        $agency = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $agency ? ['agency_id' => $agencyId, 'agency' => $agency] : null;
    }

    /** @return array{clause: string, params: array<int, mixed>} */
    public static function warehouseScope(int $agencyId): array
    {
        return [
            'clause' => ' AND (w.agency_id = ? OR w.agency_id IN (SELECT id FROM agencies WHERE parent_agency_id = ?))',
            'params' => [$agencyId, $agencyId],
        ];
    }

    /** @return array{clause: string, params: array<int, mixed>} */
    public static function parcelAgencyScope(int $agencyId): array
    {
        return [
            'clause' => ' AND (p.origin_agency_id = ? OR p.destination_agency_id = ? OR p.current_agency_id = ?)',
            'params' => [$agencyId, $agencyId, $agencyId],
        ];
    }

    private static function scalarInt(\PDO $db, string $sql, array $params = []): int
    {
        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    /** @return array<string, int> */
    public static function dashboardKpis(\PDO $db, int $agencyId): array
    {
        self::ensureTables($db);
        $ps = self::parcelAgencyScope($agencyId);
        $ws = self::warehouseScope($agencyId);

        $incoming = self::scalarInt($db, "
            SELECT COUNT(*) FROM parcels p
            WHERE p.status IN ('pending', 'in_transit', 'received'){$ps['clause']}
        ", $ps['params']);

        $outgoing = self::scalarInt($db, "
            SELECT COUNT(*) FROM parcels p
            WHERE p.status IN ('processing', 'in_warehouse', 'assigned'){$ps['clause']}
        ", $ps['params']);

        $inSlots = self::scalarInt($db, "
            SELECT COUNT(*) FROM parcels p
            INNER JOIN storage_slots s ON p.current_slot_id = s.id
            INNER JOIN storage_zones z ON s.zone_id = z.id
            INNER JOIN warehouses w ON z.warehouse_id = w.id
            WHERE 1=1{$ws['clause']}
        ", $ws['params']);

        $sortPending = 0;
        $loadPending = 0;
        if (self::hasTable($db, 'warehouse_sort_queue')) {
            $sortPending = self::scalarInt($db, 'SELECT COUNT(*) FROM warehouse_sort_queue WHERE agency_id = ? AND status = \'pending\'', [$agencyId]);
        }
        if (self::hasTable($db, 'warehouse_loading_queue')) {
            $loadPending = self::scalarInt($db, 'SELECT COUNT(*) FROM warehouse_loading_queue WHERE agency_id = ? AND status = \'pending\'', [$agencyId]);
        }

        return [
            'incoming' => $incoming,
            'outgoing' => $outgoing,
            'in_slots' => $inSlots,
            'sort_pending' => $sortPending,
            'load_pending' => $loadPending,
        ];
    }

    /** @return array<string, mixed>|null */
    public static function lookupParcel(\PDO $db, int $agencyId, string $code): ?array
    {
        $code = trim($code);
        if ($code === '') {
            return null;
        }
        $ps = self::parcelAgencyScope($agencyId);
        $hasBarcode = self::hasColumn($db, 'parcels', 'barcode_value');
        $slotJoin = self::hasColumn($db, 'parcels', 'current_slot_id')
            ? 'LEFT JOIN storage_slots s ON s.id = p.current_slot_id LEFT JOIN storage_zones z ON z.id = s.zone_id'
            : '';
        $slotSelect = self::hasColumn($db, 'parcels', 'current_slot_id')
            ? ', s.name AS slot_name, z.name AS zone_name'
            : '';

        $sql = "
            SELECT p.*{$slotSelect}
            FROM parcels p {$slotJoin}
            WHERE (p.tracking_number = ?" . ($hasBarcode ? ' OR p.barcode_value = ?' : '') . "){$ps['clause']}
            LIMIT 1
        ";
        $params = $hasBarcode ? [$code, $code] : [$code];
        $params = array_merge($params, $ps['params']);
        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }

    /** @return list<array<string, mixed>> */
    public static function listIncoming(\PDO $db, int $agencyId, int $limit = 80): array
    {
        $ps = self::parcelAgencyScope($agencyId);
        $stmt = $db->prepare("
            SELECT p.id, p.tracking_number, p.status, p.receiver_name, p.weight_kg, p.updated_at,
                   da.name AS destination_name
            FROM parcels p
            LEFT JOIN agencies da ON da.id = p.destination_agency_id
            WHERE p.status IN ('pending', 'in_transit', 'received'){$ps['clause']}
            ORDER BY p.updated_at DESC
            LIMIT {$limit}
        ");
        $stmt->execute($ps['params']);

        return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    }

    /** @return list<array<string, mixed>> */
    public static function listOutgoing(\PDO $db, int $agencyId, int $limit = 80): array
    {
        $ps = self::parcelAgencyScope($agencyId);
        $stmt = $db->prepare("
            SELECT p.id, p.tracking_number, p.status, p.receiver_name, p.weight_kg, p.updated_at,
                   da.name AS destination_name
            FROM parcels p
            LEFT JOIN agencies da ON da.id = p.destination_agency_id
            WHERE p.status IN ('processing', 'in_warehouse', 'assigned', 'received_at_agency'){$ps['clause']}
            ORDER BY p.updated_at DESC
            LIMIT {$limit}
        ");
        $stmt->execute($ps['params']);

        return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    }

    /** @return list<array<string, mixed>> */
    public static function inventory(\PDO $db, int $agencyId): array
    {
        $ws = self::warehouseScope($agencyId);
        if (!self::hasTable($db, 'storage_slots')) {
            return [];
        }

        $stmt = $db->prepare("
            SELECT w.name AS warehouse_name, z.name AS zone_name, s.name AS slot_name, s.status AS slot_status,
                   p.tracking_number, p.status AS parcel_status, p.receiver_name
            FROM storage_slots s
            JOIN storage_zones z ON z.id = s.zone_id
            JOIN warehouses w ON w.id = z.warehouse_id
            LEFT JOIN parcels p ON p.current_slot_id = s.id
            WHERE 1=1{$ws['clause']}
            ORDER BY w.name, z.name, s.name
            LIMIT 500
        ");
        $stmt->execute($ws['params']);

        return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    }

    /** @return list<array<string, mixed>> */
    public static function warehouseMap(\PDO $db, int $agencyId): array
    {
        $ws = self::warehouseScope($agencyId);
        $stmt = $db->prepare("
            SELECT w.id AS warehouse_id, w.name AS warehouse_name, z.id AS zone_id, z.name AS zone_name,
                   s.id AS slot_id, s.name AS slot_name, s.status AS slot_status,
                   p.tracking_number
            FROM warehouses w
            LEFT JOIN storage_zones z ON z.warehouse_id = w.id
            LEFT JOIN storage_slots s ON s.zone_id = z.id
            LEFT JOIN parcels p ON p.current_slot_id = s.id
            WHERE 1=1{$ws['clause']}
            ORDER BY w.name, z.name, s.name
        ");
        $stmt->execute($ws['params']);

        return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @return array{success: bool, error?: string}
     */
    public static function receiveIncoming(\PDO $db, int $agencyId, int $userId, string $code): array
    {
        $parcel = self::lookupParcel($db, $agencyId, $code);
        if (!$parcel) {
            return ['success' => false, 'error' => 'Parcel not found in scope'];
        }

        $newStatus = 'received';
        if (self::hasColumn($db, 'parcels', 'status')) {
            $allowed = ['received', 'in_warehouse', 'received_at_agency'];
            $newStatus = in_array('received_at_agency', self::statusValues($db), true) ? 'received_at_agency' : 'received';
        }

        $sets = ['status = ?', 'updated_at = NOW()'];
        $params = [$newStatus];
        if (self::hasColumn($db, 'parcels', 'current_agency_id')) {
            $sets[] = 'current_agency_id = ?';
            $params[] = $agencyId;
        }
        $params[] = (int) $parcel['id'];

        $db->prepare('UPDATE parcels SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($params);
        self::logScan($db, $agencyId, $userId, $code, 'receive_in', (int) $parcel['id']);
        self::insertHistory($db, (int) $parcel['id'], $newStatus, 'Received at warehouse', $userId);

        return ['success' => true];
    }

    /**
     * @return array{success: bool, error?: string}
     */
    public static function markOutgoing(\PDO $db, int $agencyId, int $userId, string $code): array
    {
        $parcel = self::lookupParcel($db, $agencyId, $code);
        if (!$parcel) {
            return ['success' => false, 'error' => 'Parcel not found'];
        }

        $newStatus = 'in_transit';
        $db->prepare('UPDATE parcels SET status = ?, updated_at = NOW() WHERE id = ?')->execute([$newStatus, (int) $parcel['id']]);
        self::logScan($db, $agencyId, $userId, $code, 'dispatch_out', (int) $parcel['id']);
        self::insertHistory($db, (int) $parcel['id'], $newStatus, 'Dispatched from warehouse', $userId);

        return ['success' => true];
    }

    /**
     * @return array{success: bool, error?: string}
     */
    public static function assignSlot(\PDO $db, int $agencyId, int $userId, string $code, int $slotId): array
    {
        if (!self::hasColumn($db, 'parcels', 'current_slot_id')) {
            return ['success' => false, 'error' => 'Slot assignment not available'];
        }

        $parcel = self::lookupParcel($db, $agencyId, $code);
        if (!$parcel) {
            return ['success' => false, 'error' => 'Parcel not found'];
        }

        $ws = self::warehouseScope($agencyId);
        $chk = $db->prepare("
            SELECT s.id FROM storage_slots s
            JOIN storage_zones z ON z.id = s.zone_id
            JOIN warehouses w ON w.id = z.warehouse_id
            WHERE s.id = ? AND s.status != 'damaged'{$ws['clause']}
        ");
        $chk->execute(array_merge([$slotId], $ws['params']));
        if (!$chk->fetch()) {
            return ['success' => false, 'error' => 'Invalid slot'];
        }

        $status = self::hasColumn($db, 'parcels', 'status') ? ', status = \'in_warehouse\'' : '';
        $db->prepare("UPDATE parcels SET current_slot_id = ?, updated_at = NOW(){$status} WHERE id = ?")
            ->execute([$slotId, (int) $parcel['id']]);

        self::logScan($db, $agencyId, $userId, $code, 'assign_slot', (int) $parcel['id']);

        return ['success' => true];
    }

    /**
     * @return array{success: bool, id?: int, error?: string}
     */
    public static function queueSort(\PDO $db, int $agencyId, int $userId, string $code, string $lane = 'A'): array
    {
        self::ensureTables($db);
        if (!self::hasTable($db, 'warehouse_sort_queue')) {
            return ['success' => false, 'error' => 'Sort module not installed'];
        }
        $parcel = self::lookupParcel($db, $agencyId, $code);
        if (!$parcel) {
            return ['success' => false, 'error' => 'Parcel not found'];
        }

        $stmt = $db->prepare('
            INSERT INTO warehouse_sort_queue (agency_id, parcel_id, sort_lane, status, created_by)
            VALUES (?, ?, ?, \'pending\', ?)
        ');
        $stmt->execute([$agencyId, (int) $parcel['id'], $lane, $userId]);
        self::logScan($db, $agencyId, $userId, $code, 'sort_queue', (int) $parcel['id']);

        return ['success' => true, 'id' => (int) $db->lastInsertId()];
    }

    /** @return list<array<string, mixed>> */
    public static function listSortQueue(\PDO $db, int $agencyId): array
    {
        self::ensureTables($db);
        if (!self::hasTable($db, 'warehouse_sort_queue')) {
            return [];
        }

        $stmt = $db->prepare("
            SELECT q.*, p.tracking_number, p.receiver_name
            FROM warehouse_sort_queue q
            JOIN parcels p ON p.id = q.parcel_id
            WHERE q.agency_id = ? AND q.status = 'pending'
            ORDER BY q.sort_lane, q.created_at
            LIMIT 100
        ");
        $stmt->execute([$agencyId]);

        return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @return array{success: bool, id?: int, error?: string}
     */
    public static function queueLoading(\PDO $db, int $agencyId, int $userId, string $code): array
    {
        self::ensureTables($db);
        if (!self::hasTable($db, 'warehouse_loading_queue')) {
            return ['success' => false, 'error' => 'Loading module not installed'];
        }
        $parcel = self::lookupParcel($db, $agencyId, $code);
        if (!$parcel) {
            return ['success' => false, 'error' => 'Parcel not found'];
        }

        $stmt = $db->prepare('
            INSERT INTO warehouse_loading_queue (agency_id, parcel_id, status, created_by)
            VALUES (?, ?, \'pending\', ?)
        ');
        $stmt->execute([$agencyId, (int) $parcel['id'], $userId]);
        self::logScan($db, $agencyId, $userId, $code, 'loading_queue', (int) $parcel['id']);

        return ['success' => true, 'id' => (int) $db->lastInsertId()];
    }

    /** @return list<array<string, mixed>> */
    public static function listLoadingQueue(\PDO $db, int $agencyId): array
    {
        self::ensureTables($db);
        if (!self::hasTable($db, 'warehouse_loading_queue')) {
            return [];
        }

        $stmt = $db->prepare("
            SELECT q.*, p.tracking_number, p.receiver_name, p.weight_kg
            FROM warehouse_loading_queue q
            JOIN parcels p ON p.id = q.parcel_id
            WHERE q.agency_id = ? AND q.status = 'pending'
            ORDER BY q.created_at
            LIMIT 100
        ");
        $stmt->execute([$agencyId]);

        return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    }

    public static function markLoaded(\PDO $db, int $agencyId, int $queueId): bool
    {
        if (!self::hasTable($db, 'warehouse_loading_queue')) {
            return false;
        }
        $stmt = $db->prepare('UPDATE warehouse_loading_queue SET status = \'loaded\', updated_at = NOW() WHERE id = ? AND agency_id = ?');
        $stmt->execute([$queueId, $agencyId]);

        return $stmt->rowCount() > 0;
    }

    /** @return array<string, mixed> */
    public static function reports(\PDO $db, int $agencyId, int $days = 7): array
    {
        self::ensureTables($db);
        $days = max(1, min($days, 30));
        $scans = 0;
        if (self::hasTable($db, 'warehouse_scan_log')) {
            $scans = self::scalarInt($db, "
                SELECT COUNT(*) FROM warehouse_scan_log
                WHERE agency_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL {$days} DAY)
            ", [$agencyId]);
        }

        return array_merge(self::dashboardKpis($db, $agencyId), [
            'days' => $days,
            'scans' => $scans,
        ]);
    }

    /** @return list<array<string, mixed>> */
    public static function listSlots(\PDO $db, int $agencyId): array
    {
        $ws = self::warehouseScope($agencyId);
        $stmt = $db->prepare("
            SELECT s.id, s.name, s.status, z.name AS zone_name, w.name AS warehouse_name
            FROM storage_slots s
            JOIN storage_zones z ON z.id = s.zone_id
            JOIN warehouses w ON w.id = z.warehouse_id
            WHERE s.status != 'damaged'{$ws['clause']}
            ORDER BY w.name, z.name, s.name
            LIMIT 300
        ");
        $stmt->execute($ws['params']);

        return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    }

    public static function provisionWarehouse(\PDO $db, int $agencyId): int
    {
        return wms_provision_warehouse($db, $agencyId);
    }

    private static function logScan(\PDO $db, int $agencyId, int $userId, string $code, string $action, ?int $parcelId): void
    {
        if (!self::hasTable($db, 'warehouse_scan_log')) {
            return;
        }
        try {
            $db->prepare('INSERT INTO warehouse_scan_log (agency_id, user_id, scan_code, action, parcel_id) VALUES (?, ?, ?, ?, ?)')
                ->execute([$agencyId, $userId, $code, $action, $parcelId]);
        } catch (\Throwable) {
        }
    }

    private static function insertHistory(\PDO $db, int $parcelId, string $status, string $notes, int $userId): void
    {
        $table = $db->query("SHOW TABLES LIKE 'parcel_status_history'")->fetch()
            ? 'parcel_status_history'
            : 'parcel_tracking_history';
        try {
            if ($table === 'parcel_status_history') {
                $db->prepare('INSERT INTO parcel_status_history (parcel_id, from_status, to_status, notes, handled_by) VALUES (?, NULL, ?, ?, ?)')
                    ->execute([$parcelId, $status, $notes, $userId]);
            } else {
                $db->prepare('INSERT INTO parcel_tracking_history (parcel_id, status, notes, handled_by) VALUES (?, ?, ?, ?)')
                    ->execute([$parcelId, $status, $notes, $userId]);
            }
        } catch (\Throwable) {
        }
    }

    /** @return list<string> */
    private static function statusValues(\PDO $db): array
    {
        return [];
    }

    private static function hasTable(\PDO $db, string $table): bool
    {
        try {
            return (bool) $db->query('SHOW TABLES LIKE ' . $db->quote($table))->fetch();
        } catch (\Throwable) {
            return false;
        }
    }

    private static function hasColumn(\PDO $db, string $table, string $column): bool
    {
        try {
            return (bool) $db->query("SHOW COLUMNS FROM {$table} LIKE " . $db->quote($column))->fetch();
        } catch (\Throwable) {
            return false;
        }
    }
}
