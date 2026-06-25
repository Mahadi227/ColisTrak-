<?php

declare(strict_types=1);

namespace App\Services\Communication;

require_once __DIR__ . '/CallService.php';
require_once __DIR__ . '/QueueService.php';
require_once __DIR__ . '/ThreadService.php';
require_once __DIR__ . '/../AdminSchema.php';

final class SupportWorkspaceService
{
    /**
     * @return array<string, mixed>
     */
    public static function getBundle(\PDO $db, int $agentId, ?int $agencyId, string $locale = 'fr'): array
    {
        CallService::ensurePhase2($db);

        $queue = QueueService::dashboard($db, $agentId, $agencyId);

        return [
            'stats' => [
                'waiting_callbacks' => self::countPendingCallbacks($db, $agencyId),
                'open_tickets' => self::countOpenTickets($db, $agentId, $agencyId),
                'active_calls' => self::countActiveCalls($db, $agencyId),
                'queue_waiting' => (int) ($queue['stats']['waiting'] ?? self::countQueueWaiting($db)),
                'agents_available' => (int) ($queue['stats']['agents_available'] ?? 0),
            ],
            'callbacks' => self::pendingCallbacks($db, $agencyId, 15),
            'tickets' => self::recentTickets($db, $agentId, $agencyId, 10),
            'active_calls' => self::activeCallsList($db, $agencyId, 10),
            'threads' => ThreadService::listForUser($db, $agentId, 'agent', $agencyId, $locale, 8),
            'queue' => $queue,
        ];
    }

    /**
     * @return array{success: bool, error?: string}
     */
    public static function claimCallback(\PDO $db, int $agentId, int $callbackId): array
    {
        CallService::ensurePhase2($db);
        if (!admin_schema_has_table($db, 'driver_call_logs')) {
            return ['success' => false, 'error' => 'not_found'];
        }

        $stmt = $db->prepare('
            SELECT id, driver_id, phone_dialed, notes, agency_id
            FROM driver_call_logs
            WHERE id = ? AND request_type = \'callback\' AND status = \'callback_pending\'
            LIMIT 1
        ');
        $stmt->execute([$callbackId]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        if (!$row) {
            return ['success' => false, 'error' => 'not_found'];
        }

        $db->prepare('UPDATE driver_call_logs SET status = \'completed\', updated_at = NOW() WHERE id = ?')
            ->execute([$callbackId]);

        if (admin_schema_has_table($db, 'comm_queue_entries')) {
            $db->prepare('
                INSERT INTO comm_queue_entries (callback_log_id, status, assigned_to, assigned_at)
                VALUES (?, \'assigned\', ?, NOW())
            ')->execute([$callbackId, $agentId]);
        }

        return ['success' => true];
    }

    /**
     * @return array{success: bool, error?: string, data?: array<string, mixed>}
     */
    public static function createTicket(
        \PDO $db,
        int $agentId,
        string $subject,
        string $description,
        ?int $parcelId = null,
        ?int $customerId = null,
        ?int $callId = null,
        ?int $threadId = null,
        ?int $agencyId = null,
        string $priority = 'normal'
    ): array {
        CallService::ensurePhase2($db);
        if (!admin_schema_has_table($db, 'support_tickets')) {
            return ['success' => false, 'error' => 'module_unavailable'];
        }

        $subject = trim($subject);
        if ($subject === '') {
            return ['success' => false, 'error' => 'subject_required'];
        }

        $ref = 'TKT-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $allowed = ['low', 'normal', 'high', 'urgent'];
        $priority = in_array($priority, $allowed, true) ? $priority : 'normal';

        $stmt = $db->prepare('
            INSERT INTO support_tickets
                (reference, created_by, assigned_to, agency_id, customer_id, parcel_id, thread_id, call_id, subject, description, priority)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $ref,
            $agentId,
            $agentId,
            $agencyId,
            $customerId,
            $parcelId,
            $threadId,
            $callId,
            $subject,
            $description !== '' ? $description : null,
            $priority,
        ]);

        $id = (int) $db->lastInsertId();

        return [
            'success' => true,
            'data' => [
                'id' => $id,
                'reference' => $ref,
                'subject' => $subject,
                'status' => 'open',
                'priority' => $priority,
            ],
        ];
    }

    /** @return array<string, mixed>|null */
    public static function customerContext(\PDO $db, int $driverId): ?array
    {
        $stmt = $db->prepare('
            SELECT u.id, u.first_name, u.last_name, u.email, u.phone, u.agency_id,
                   a.name AS agency_name
            FROM users u
            LEFT JOIN agencies a ON a.id = u.agency_id
            WHERE u.id = ? LIMIT 1
        ');
        $stmt->execute([$driverId]);
        $user = $stmt->fetch(\PDO::FETCH_ASSOC);
        if (!$user) {
            return null;
        }

        $parcels = [];
        if (admin_schema_has_table($db, 'transport_missions') && admin_schema_has_table($db, 'parcels')) {
            $pStmt = $db->prepare('
                SELECT p.id, p.tracking_number, p.status
                FROM transport_missions tm
                JOIN mission_parcels mp ON mp.mission_id = tm.id
                JOIN parcels p ON p.id = mp.parcel_id
                WHERE tm.driver_id = ? AND tm.status IN (\'scheduled\', \'in_progress\')
                ORDER BY p.updated_at DESC LIMIT 5
            ');
            $pStmt->execute([$driverId]);
            $parcels = $pStmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        }

        return [
            'user' => [
                'id' => (int) $user['id'],
                'name' => trim($user['first_name'] . ' ' . $user['last_name']),
                'email' => (string) ($user['email'] ?? ''),
                'phone' => (string) ($user['phone'] ?? ''),
                'agency' => (string) ($user['agency_name'] ?? ''),
            ],
            'parcels' => $parcels,
        ];
    }

    private static function countPendingCallbacks(\PDO $db, ?int $agencyId): int
    {
        if (!admin_schema_has_table($db, 'driver_call_logs')) {
            return 0;
        }
        $sql = 'SELECT COUNT(*) FROM driver_call_logs WHERE request_type = \'callback\' AND status = \'callback_pending\'';
        $params = [];
        if ($agencyId) {
            $sql .= ' AND (agency_id = ? OR agency_id IS NULL)';
            $params[] = $agencyId;
        }
        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    private static function countOpenTickets(\PDO $db, int $agentId, ?int $agencyId): int
    {
        if (!admin_schema_has_table($db, 'support_tickets')) {
            return 0;
        }
        $sql = 'SELECT COUNT(*) FROM support_tickets WHERE status IN (\'open\', \'pending\')';
        $params = [];
        if ($agencyId) {
            $sql .= ' AND (agency_id = ? OR agency_id IS NULL)';
            $params[] = $agencyId;
        }
        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    private static function countActiveCalls(\PDO $db, ?int $agencyId): int
    {
        if (!admin_schema_has_table($db, 'comm_calls')) {
            return 0;
        }
        $sql = 'SELECT COUNT(*) FROM comm_calls WHERE status IN (\'ringing\', \'active\', \'hold\')';
        $params = [];
        if ($agencyId && admin_schema_has_column($db, 'comm_calls', 'agency_id')) {
            $sql .= ' AND (agency_id = ? OR agency_id IS NULL)';
            $params[] = $agencyId;
        }
        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    private static function countQueueWaiting(\PDO $db): int
    {
        if (!admin_schema_has_table($db, 'comm_queue_entries')) {
            return 0;
        }

        return (int) $db->query('SELECT COUNT(*) FROM comm_queue_entries WHERE status = \'waiting\'')->fetchColumn();
    }

    /** @return list<array<string, mixed>> */
    private static function pendingCallbacks(\PDO $db, ?int $agencyId, int $limit): array
    {
        if (!admin_schema_has_table($db, 'driver_call_logs')) {
            return [];
        }
        $sql = '
            SELECT l.id, l.driver_id, l.phone_dialed, l.notes, l.created_at,
                   u.first_name, u.last_name
            FROM driver_call_logs l
            LEFT JOIN users u ON u.id = l.driver_id
            WHERE l.request_type = \'callback\' AND l.status = \'callback_pending\'
        ';
        $params = [];
        if ($agencyId) {
            $sql .= ' AND (l.agency_id = ? OR l.agency_id IS NULL)';
            $params[] = $agencyId;
        }
        $sql .= ' ORDER BY l.created_at ASC LIMIT ' . (int) $limit;
        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return array_map(static function (array $row): array {
            return [
                'id' => (int) $row['id'],
                'driver_id' => (int) $row['driver_id'],
                'driver_name' => trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')),
                'phone' => (string) ($row['phone_dialed'] ?? ''),
                'notes' => (string) ($row['notes'] ?? ''),
                'created_at' => (string) $row['created_at'],
            ];
        }, $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: []);
    }

    /** @return list<array<string, mixed>> */
    private static function recentTickets(\PDO $db, int $agentId, ?int $agencyId, int $limit): array
    {
        if (!admin_schema_has_table($db, 'support_tickets')) {
            return [];
        }
        $sql = 'SELECT id, reference, subject, status, priority, created_at FROM support_tickets WHERE 1=1';
        $params = [];
        if ($agencyId) {
            $sql .= ' AND (agency_id = ? OR agency_id IS NULL)';
            $params[] = $agencyId;
        }
        $sql .= ' ORDER BY created_at DESC LIMIT ' . (int) $limit;
        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    }

    /** @return list<array<string, mixed>> */
    private static function activeCallsList(\PDO $db, ?int $agencyId, int $limit): array
    {
        if (!admin_schema_has_table($db, 'comm_calls')) {
            return [];
        }
        $sql = '
            SELECT c.id, c.uuid, c.status, c.call_type, c.initiator_id, c.callee_id,
                   ui.first_name AS i_first, ui.last_name AS i_last,
                   uc.first_name AS c_first, uc.last_name AS c_last
            FROM comm_calls c
            LEFT JOIN users ui ON ui.id = c.initiator_id
            LEFT JOIN users uc ON uc.id = c.callee_id
            WHERE c.status IN (\'ringing\', \'active\', \'hold\')
        ';
        $params = [];
        if ($agencyId && admin_schema_has_column($db, 'comm_calls', 'agency_id')) {
            $sql .= ' AND (c.agency_id = ? OR c.agency_id IS NULL)';
            $params[] = $agencyId;
        }
        $sql .= ' ORDER BY c.id DESC LIMIT ' . (int) $limit;
        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return array_map(static function (array $row): array {
            return [
                'id' => (int) $row['id'],
                'uuid' => (string) $row['uuid'],
                'status' => (string) $row['status'],
                'call_type' => (string) $row['call_type'],
                'initiator_name' => trim(($row['i_first'] ?? '') . ' ' . ($row['i_last'] ?? '')),
                'callee_name' => trim(($row['c_first'] ?? '') . ' ' . ($row['c_last'] ?? '')),
            ];
        }, $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: []);
    }
}
