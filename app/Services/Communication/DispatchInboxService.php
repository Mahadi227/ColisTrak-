<?php

declare(strict_types=1);

namespace App\Services\Communication;

require_once __DIR__ . '/CommSchema.php';
require_once __DIR__ . '/CommPermission.php';
require_once __DIR__ . '/SupportWorkspaceService.php';
require_once __DIR__ . '/../AdminSchema.php';

/**
 * Dispatch inbox — staff view of all driver dispatch threads.
 */
final class DispatchInboxService
{
    public static function ensureTables(\PDO $db): void
    {
        LiveKitService::ensurePhase5($db);
    }

    /**
     * @return array{success: bool, error?: string, data?: array<string, mixed>}
     */
    public static function getInbox(
        \PDO $db,
        int $agentId,
        string $roleSlug,
        ?int $agencyId,
        string $locale = 'fr',
        ?string $filter = null,
        int $limit = 50
    ): array {
        self::ensureTables($db);
        CommSchema::ensureTables($db);

        if (!CommPermission::canViewAllThreads($db, $agentId, $roleSlug)) {
            return ['success' => false, 'error' => 'forbidden'];
        }

        $threads = self::listDispatchThreads($db, $agentId, $agencyId, $roleSlug, $filter, $limit);

        return [
            'success' => true,
            'data' => [
                'stats' => self::inboxStats($db, $agencyId, $roleSlug),
                'threads' => $threads,
            ],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function driverContextForThread(\PDO $db, int $threadId, string $roleSlug, ?int $agencyId): ?array
    {
        self::ensureTables($db);
        $driverId = self::driverIdForThread($db, $threadId);
        if ($driverId <= 0) {
            return null;
        }

        $ctx = SupportWorkspaceService::customerContext($db, $driverId);
        $ctx['thread_id'] = $threadId;
        $ctx['driver_id'] = $driverId;

        return $ctx;
    }

    /**
     * @return array{success: bool, error?: string}
     */
    public static function claimThread(\PDO $db, int $threadId, int $agentId, string $roleSlug): array
    {
        self::ensureTables($db);
        if (!CommPermission::canViewAllThreads($db, $agentId, $roleSlug)) {
            return ['success' => false, 'error' => 'forbidden'];
        }

        if (!admin_schema_has_table($db, 'comm_dispatch_assignments')) {
            return ['success' => true];
        }

        $db->prepare('
            INSERT INTO comm_dispatch_assignments (thread_id, agent_id)
            VALUES (?, ?)
        ')->execute([$threadId, $agentId]);

        return ['success' => true];
    }

    /** @return array<string, int> */
    private static function inboxStats(\PDO $db, ?int $agencyId, string $roleSlug): array
    {
        if (!CommSchema::hasTables($db)) {
            return ['total' => 0, 'unread' => 0, 'active_today' => 0];
        }

        $sql = '
            SELECT COUNT(*) AS total,
                   SUM(CASE WHEN t.last_message_at >= CURDATE() THEN 1 ELSE 0 END) AS active_today
            FROM comm_threads t
            WHERE t.thread_type = \'dispatch\' AND t.status = \'open\'
        ';
        $params = [];
        if ($agencyId && !in_array($roleSlug, ['super_admin', 'admin'], true)) {
            $sql .= ' AND (t.agency_id = ? OR t.agency_id IS NULL)';
            $params[] = $agencyId;
        }
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC) ?: [];

        return [
            'total' => (int) ($row['total'] ?? 0),
            'unread' => self::countUnreadDispatch($db, $agencyId, $roleSlug),
            'active_today' => (int) ($row['active_today'] ?? 0),
        ];
    }

    private static function countUnreadDispatch(\PDO $db, ?int $agencyId, string $roleSlug): int
    {
        $sql = '
            SELECT COUNT(*) FROM comm_threads t
            WHERE t.thread_type = \'dispatch\'
              AND EXISTS (
                SELECT 1 FROM comm_messages m
                WHERE m.thread_id = t.id
                  AND m.sender_type = \'user\'
                  AND m.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                  AND m.id > COALESCE(
                      (SELECT MAX(p.last_read_message_id) FROM comm_thread_participants p
                       WHERE p.thread_id = t.id AND p.role_in_thread != \'driver\'), 0)
              )
        ';
        $params = [];
        if ($agencyId && !in_array($roleSlug, ['super_admin', 'admin'], true)) {
            $sql .= ' AND (t.agency_id = ? OR t.agency_id IS NULL)';
            $params[] = $agencyId;
        }
        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    /** @return list<array<string, mixed>> */
    private static function listDispatchThreads(
        \PDO $db,
        int $agentId,
        ?int $agencyId,
        string $roleSlug,
        ?string $filter,
        int $limit
    ): array {
        if (!CommSchema::hasTables($db)) {
            return [];
        }

        $sql = '
            SELECT t.*,
                   d.participant_id AS driver_id,
                   u.first_name, u.last_name, u.phone, u.email,
                   a.name AS agency_name,
                   pr.status AS presence_status,
                   (SELECT body FROM comm_messages m WHERE m.thread_id = t.id ORDER BY m.id DESC LIMIT 1) AS last_preview,
                   (SELECT COUNT(*) FROM comm_messages m
                    WHERE m.thread_id = t.id
                      AND m.id > COALESCE(
                          (SELECT last_read_message_id FROM comm_thread_participants
                           WHERE thread_id = t.id AND participant_type = \'user\' AND participant_id = ? LIMIT 1), 0)
                      AND NOT (m.sender_type = \'user\' AND m.sender_id = ?)) AS unread_count,
                   (SELECT CONCAT(ag.first_name, \' \', ag.last_name)
                    FROM comm_dispatch_assignments da
                    JOIN users ag ON ag.id = da.agent_id
                    WHERE da.thread_id = t.id AND da.released_at IS NULL
                    ORDER BY da.id DESC LIMIT 1) AS assigned_agent
            FROM comm_threads t
            INNER JOIN comm_thread_participants d ON d.thread_id = t.id
                AND d.role_in_thread = \'driver\' AND d.participant_type = \'user\'
            INNER JOIN users u ON u.id = d.participant_id
            LEFT JOIN agencies a ON a.id = t.agency_id
            LEFT JOIN comm_presence pr ON pr.user_id = d.participant_id
            WHERE t.thread_type = \'dispatch\'
        ';
        $params = [$agentId, $agentId];

        if ($agencyId && !in_array($roleSlug, ['super_admin', 'admin'], true)) {
            $sql .= ' AND (t.agency_id = ? OR t.agency_id IS NULL)';
            $params[] = $agencyId;
        }

        if ($filter === 'unread') {
            $sql .= ' AND EXISTS (
                SELECT 1 FROM comm_messages m
                WHERE m.thread_id = t.id
                  AND m.id > COALESCE(
                      (SELECT last_read_message_id FROM comm_thread_participants
                       WHERE thread_id = t.id AND participant_type = \'user\' AND participant_id = ? LIMIT 1), 0)
                  AND NOT (m.sender_type = \'user\' AND m.sender_id = ?)
            )';
            $params[] = $agentId;
            $params[] = $agentId;
        } elseif ($filter === 'today') {
            $sql .= ' AND t.last_message_at >= CURDATE()';
        }

        $sql .= ' ORDER BY COALESCE(t.last_message_at, t.created_at) DESC LIMIT ' . (int) $limit;
        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return array_map(static function (array $row): array {
            $name = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));

            return [
                'id' => (int) $row['id'],
                'uuid' => (string) $row['uuid'],
                'thread_type' => (string) $row['thread_type'],
                'subject' => $name !== '' ? $name : (string) $row['subject'],
                'driver_id' => (int) $row['driver_id'],
                'driver_name' => $name,
                'driver_phone' => (string) ($row['phone'] ?? ''),
                'agency_id' => isset($row['agency_id']) ? (int) $row['agency_id'] : null,
                'agency_name' => (string) ($row['agency_name'] ?? ''),
                'status' => (string) $row['status'],
                'presence' => (string) ($row['presence_status'] ?? 'offline'),
                'last_message_at' => $row['last_message_at'] ?? null,
                'last_preview' => ThreadService::previewTextPublic((string) ($row['last_preview'] ?? '')),
                'unread_count' => (int) ($row['unread_count'] ?? 0),
                'assigned_agent' => (string) ($row['assigned_agent'] ?? ''),
                'mission_id' => ($row['context_type'] ?? '') === 'mission' ? (int) ($row['context_id'] ?? 0) : null,
            ];
        }, $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: []);
    }

    private static function driverIdForThread(\PDO $db, int $threadId): int
    {
        $stmt = $db->prepare('
            SELECT participant_id FROM comm_thread_participants
            WHERE thread_id = ? AND role_in_thread = \'driver\' AND participant_type = \'user\'
            LIMIT 1
        ');
        $stmt->execute([$threadId]);

        return (int) $stmt->fetchColumn();
    }
}
