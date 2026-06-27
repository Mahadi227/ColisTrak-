<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Agency Agent portal — front-desk operations, agency-scoped.
 */
final class AgentPortalService
{
    /** @var list<string> */
    public const ACCESS_ROLES = ['agent', 'receptionist'];

    public static function canAccessPortal(string $roleSlug): bool
    {
        return in_array($roleSlug, self::ACCESS_ROLES, true);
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

    /** @return array{clause: string, params: array<int, mixed>, agency_id: int} */
    public static function parcelScope(int $agencyId): array
    {
        return [
            'clause' => ' AND (p.origin_agency_id = ? OR p.destination_agency_id = ? OR p.current_agency_id = ?)',
            'params' => [$agencyId, $agencyId, $agencyId],
            'agency_id' => $agencyId,
        ];
    }

    private static function scalar(\PDO $db, string $sql, array $params = []): int
    {
        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    /** @return array<string, int> */
    public static function dashboardKpis(\PDO $db, int $agencyId): array
    {
        $ps = self::parcelScope($agencyId);
        $where = ' WHERE 1=1' . $ps['clause'];
        $params = $ps['params'];

        return [
            'created_today' => self::scalar(
                $db,
                "SELECT COUNT(*) FROM parcels p{$where} AND DATE(p.created_at) = CURDATE()",
                $params
            ),
            'pending' => self::scalar(
                $db,
                "SELECT COUNT(*) FROM parcels p{$where} AND p.status IN ('pending', 'received', 'received_at_agency', 'processing')",
                $params
            ),
            'ready_dispatch' => self::scalar(
                $db,
                "SELECT COUNT(*) FROM parcels p{$where} AND p.status IN ('received_at_agency', 'processing')",
                $params
            ),
            'delivered_today' => self::scalar(
                $db,
                "SELECT COUNT(*) FROM parcels p{$where} AND p.status = 'delivered' AND DATE(p.updated_at) = CURDATE()",
                $params
            ),
            'delivery_requests_pending' => self::deliveryRequestCount($db, $agencyId, 'pending'),
        ];
    }

    /** @return list<array<string, mixed>> */
    public static function listDestinationAgencies(\PDO $db, int $originAgencyId): array
    {
        $activeClause = self::hasColumn($db, 'agencies', 'is_active') ? 'is_active = 1 AND ' : '';
        $stmt = $db->prepare('
            SELECT id, name, code, city, type
            FROM agencies
            WHERE ' . $activeClause . 'id != ?
            ORDER BY type, name
            LIMIT 200
        ');
        $stmt->execute([$originAgencyId]);

        return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    }

    /** @return array<string, mixed>|null */
    public static function lookupParcel(\PDO $db, int $agencyId, string $code): ?array
    {
        $code = trim($code);
        if ($code === '') {
            return null;
        }

        $ps = self::parcelScope($agencyId);
        $hasBarcode = self::hasColumn($db, 'parcels', 'barcode_value');

        $sql = "
            SELECT p.*, oa.name AS origin_name, da.name AS destination_name
            FROM parcels p
            LEFT JOIN agencies oa ON oa.id = p.origin_agency_id
            LEFT JOIN agencies da ON da.id = p.destination_agency_id
            WHERE (p.tracking_number = ?" . ($hasBarcode ? ' OR p.barcode_value = ?' : '') . "){$ps['clause']}
            LIMIT 1
        ";
        $params = $hasBarcode ? [$code, $code] : [$code];
        $params = array_merge($params, $ps['params']);

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /** @return list<array<string, mixed>> */
    public static function parcelHistory(\PDO $db, int $agencyId, int $parcelId): array
    {
        $parcel = self::lookupParcelById($db, $agencyId, $parcelId);
        if (!$parcel) {
            return [];
        }

        $table = self::historyTable($db);

        try {
            if ($table === 'parcel_status_history') {
                $stmt = $db->prepare("
                    SELECT h.to_status AS status, h.notes, h.created_at,
                           u.first_name, u.last_name
                    FROM parcel_status_history h
                    LEFT JOIN users u ON u.id = h.handled_by
                    WHERE h.parcel_id = ?
                    ORDER BY h.created_at DESC
                    LIMIT 50
                ");
            } else {
                $stmt = $db->prepare("
                    SELECT h.status, h.notes, h.created_at,
                           u.first_name, u.last_name
                    FROM parcel_tracking_history h
                    LEFT JOIN users u ON u.id = h.handled_by
                    WHERE h.parcel_id = ?
                    ORDER BY h.created_at DESC
                    LIMIT 50
                ");
            }
            $stmt->execute([$parcelId]);

            return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable) {
            return [];
        }
    }

    /** @return array<string, mixed>|null */
    public static function lookupParcelById(\PDO $db, int $agencyId, int $parcelId): ?array
    {
        $ps = self::parcelScope($agencyId);
        $stmt = $db->prepare("
            SELECT p.*, oa.name AS origin_name, da.name AS destination_name
            FROM parcels p
            LEFT JOIN agencies oa ON oa.id = p.origin_agency_id
            LEFT JOIN agencies da ON da.id = p.destination_agency_id
            WHERE p.id = ?{$ps['clause']}
            LIMIT 1
        ");
        $stmt->execute(array_merge([$parcelId], $ps['params']));

        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public static function generateBarcodeValue(\PDO $db, int $agencyId): string
    {
        $prefix = 'CT';
        $date = date('Ymd');
        $seq = 1;

        if (self::hasTable($db, 'tracking_sequences')) {
            try {
                $stmt = $db->prepare('
                    INSERT INTO tracking_sequences (agency_id, seq_date, last_seq)
                    VALUES (?, ?, 1)
                    ON DUPLICATE KEY UPDATE last_seq = last_seq + 1
                ');
                $stmt->execute([$agencyId, $date]);
                $stmt = $db->prepare('SELECT last_seq FROM tracking_sequences WHERE agency_id = ? AND seq_date = ?');
                $stmt->execute([$agencyId, $date]);
                $seq = (int) ($stmt->fetchColumn() ?: 1);
            } catch (\Throwable) {
                $seq = random_int(1000, 9999);
            }
        } else {
            $seq = random_int(10000, 99999);
        }

        return sprintf('%s%02d%s%05d', $prefix, $agencyId % 100, $date, $seq);
    }

    public static function ensureDeliveryRequestsTable(\PDO $db): void
    {
        if (self::hasTable($db, 'delivery_requests')) {
            return;
        }

        $migration = dirname(__DIR__, 2) . '/database/migrations/023_agent_portal.sql';
        if (!is_readable($migration)) {
            return;
        }

        $sql = file_get_contents($migration);
        if ($sql === false) {
            return;
        }

        foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
            if ($statement === '' || str_starts_with($statement, '--') || stripos($statement, 'CREATE TABLE') === false) {
                continue;
            }
            try {
                $db->exec($statement);
            } catch (\Throwable) {
            }
        }
    }

    /** @return list<array<string, mixed>> */
    public static function listDeliveryRequests(\PDO $db, int $agencyId, ?string $status = null): array
    {
        self::ensureDeliveryRequestsTable($db);
        if (!self::hasTable($db, 'delivery_requests')) {
            return [];
        }

        $sql = 'SELECT * FROM delivery_requests WHERE agency_id = ?';
        $params = [$agencyId];

        if ($status !== null && $status !== '' && $status !== 'all') {
            $sql .= ' AND status = ?';
            $params[] = $status;
        }

        $sql .= ' ORDER BY created_at DESC LIMIT 100';

        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @param array<string, mixed> $data
     * @return array{success: bool, id?: int, error?: string}
     */
    public static function createDeliveryRequest(\PDO $db, int $agencyId, int $userId, array $data): array
    {
        self::ensureDeliveryRequestsTable($db);
        if (!self::hasTable($db, 'delivery_requests')) {
            return ['success' => false, 'error' => 'Delivery requests module not installed'];
        }

        $name = trim((string) ($data['requester_name'] ?? ''));
        $phone = trim((string) ($data['requester_phone'] ?? ''));
        $pickup = trim((string) ($data['pickup_address'] ?? ''));
        $delivery = trim((string) ($data['delivery_address'] ?? ''));

        if ($name === '' || $phone === '' || $pickup === '' || $delivery === '') {
            return ['success' => false, 'error' => 'Missing required fields'];
        }

        $stmt = $db->prepare('
            INSERT INTO delivery_requests (
                agency_id, customer_id, requester_name, requester_phone,
                pickup_address, delivery_address, parcel_count, preferred_date, notes, status, created_by
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, \'pending\', ?)
        ');
        $stmt->execute([
            $agencyId,
            !empty($data['customer_id']) ? (int) $data['customer_id'] : null,
            $name,
            $phone,
            $pickup,
            $delivery,
            max(1, (int) ($data['parcel_count'] ?? 1)),
            !empty($data['preferred_date']) ? $data['preferred_date'] : null,
            $data['notes'] ?? null,
            $userId,
        ]);

        return ['success' => true, 'id' => (int) $db->lastInsertId()];
    }

    /**
     * @return array{success: bool, error?: string}
     */
    public static function updateDeliveryRequestStatus(\PDO $db, int $agencyId, int $requestId, string $status): array
    {
        self::ensureDeliveryRequestsTable($db);
        $allowed = ['pending', 'scheduled', 'in_progress', 'completed', 'cancelled'];
        if (!in_array($status, $allowed, true)) {
            return ['success' => false, 'error' => 'Invalid status'];
        }

        $stmt = $db->prepare('UPDATE delivery_requests SET status = ?, updated_at = NOW() WHERE id = ? AND agency_id = ?');
        $stmt->execute([$status, $requestId, $agencyId]);

        return ['success' => $stmt->rowCount() > 0];
    }

    /** @return list<array<string, mixed>> */
    public static function listParcels(\PDO $db, int $agencyId, int $limit = 20): array
    {
        $ps = self::parcelScope($agencyId);
        $sql = "
            SELECT p.id, p.tracking_number, p.barcode_value, p.status, p.receiver_name,
                   p.created_at, p.updated_at, oa.name AS origin_name, da.name AS destination_name
            FROM parcels p
            LEFT JOIN agencies oa ON oa.id = p.origin_agency_id
            LEFT JOIN agencies da ON da.id = p.destination_agency_id
            WHERE 1=1{$ps['clause']}
            ORDER BY p.created_at DESC
            LIMIT " . max(1, min($limit, 100));

        $stmt = $db->prepare($sql);
        $stmt->execute($ps['params']);

        return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    }

    /** @return list<array<string, mixed>> */
    public static function lookupRecent(\PDO $db, int $agencyId): array
    {
        return self::listParcels($db, $agencyId, 10);
    }

    private static function deliveryRequestCount(\PDO $db, int $agencyId, string $status): int
    {
        self::ensureDeliveryRequestsTable($db);
        if (!self::hasTable($db, 'delivery_requests')) {
            return 0;
        }

        try {
            return self::scalar(
                $db,
                'SELECT COUNT(*) FROM delivery_requests WHERE agency_id = ? AND status = ?',
                [$agencyId, $status]
            );
        } catch (\Throwable) {
            return 0;
        }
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

    private static function hasColumn(\PDO $db, string $table, string $column): bool
    {
        try {
            return (bool) $db->query("SHOW COLUMNS FROM {$table} LIKE " . $db->quote($column))->fetch();
        } catch (\Throwable) {
            return false;
        }
    }
}
