<?php

declare(strict_types=1);

namespace App\Services\Communication;

require_once __DIR__ . '/CallService.php';
require_once __DIR__ . '/CommNotificationService.php';
require_once __DIR__ . '/ConferenceService.php';
require_once __DIR__ . '/PresenceService.php';
require_once __DIR__ . '/../AdminSchema.php';

final class QueueService
{
    public static function ensureTables(\PDO $db): void
    {
        ConferenceService::ensureTables($db);
    }

    /**
     * @return array<string, mixed>
     */
    public static function dashboard(\PDO $db, int $agentId, ?int $agencyId): array
    {
        self::ensureTables($db);

        $queues = [];
        if (admin_schema_has_table($db, 'comm_queues')) {
            $stmt = $db->query('SELECT id, name, strategy FROM comm_queues WHERE is_active = 1 ORDER BY id');
            $queues = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        }

        $waiting = self::waitingEntries($db, $agencyId);
        $agents = self::availableAgents($db, $agencyId);

        return [
            'queues' => $queues,
            'waiting' => $waiting,
            'agents' => $agents,
            'stats' => [
                'waiting' => count($waiting),
                'agents_available' => count(array_filter($agents, static fn ($a) => ($a['status'] ?? '') === 'available')),
            ],
        ];
    }

    /**
     * @return array{success: bool, error?: string, data?: array<string, mixed>}
     */
    public static function setAgentStatus(\PDO $db, int $userId, string $status): array
    {
        self::ensureTables($db);
        if (!admin_schema_has_table($db, 'comm_queue_members')) {
            return ['success' => false, 'error' => 'module_unavailable'];
        }

        $allowed = ['available', 'busy', 'away'];
        if (!in_array($status, $allowed, true)) {
            return ['success' => false, 'error' => 'invalid_status'];
        }

        $db->prepare('
            INSERT INTO comm_queue_members (queue_id, user_id, status)
            SELECT id, ?, ? FROM comm_queues WHERE is_active = 1 LIMIT 1
            ON DUPLICATE KEY UPDATE status = VALUES(status)
        ')->execute([$userId, $status]);

        PresenceService::heartbeat($db, $userId, $status === 'available' ? 'online' : $status);

        return ['success' => true, 'data' => ['status' => $status]];
    }

    /**
     * @return array{success: bool, error?: string, data?: array<string, mixed>}
     */
    public static function assignNext(\PDO $db, int $agentId, ?int $queueId = null): array
    {
        self::ensureTables($db);
        if (!admin_schema_has_table($db, 'comm_queue_entries')) {
            return ['success' => false, 'error' => 'module_unavailable'];
        }

        $sql = '
            SELECT e.id, e.callback_log_id, e.priority, e.enqueued_at
            FROM comm_queue_entries e
            WHERE e.status = \'waiting\'
        ';
        $params = [];
        if ($queueId) {
            $sql .= ' AND (e.queue_id = ? OR e.queue_id IS NULL)';
            $params[] = $queueId;
        }
        $sql .= ' ORDER BY e.priority DESC, e.enqueued_at ASC LIMIT 1 FOR UPDATE';

        $db->beginTransaction();
        try {
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $entry = $stmt->fetch(\PDO::FETCH_ASSOC);
            if (!$entry) {
                $db->rollBack();

                return ['success' => false, 'error' => 'queue_empty'];
            }

            $db->prepare('
                UPDATE comm_queue_entries SET status = \'assigned\', assigned_to = ?, assigned_at = NOW() WHERE id = ?
            ')->execute([$agentId, (int) $entry['id']]);

            if (admin_schema_has_table($db, 'comm_queue_members')) {
                $db->prepare('UPDATE comm_queue_members SET status = \'busy\', last_assigned_at = NOW() WHERE user_id = ?')
                    ->execute([$agentId]);
            }

            $db->commit();

            $callback = null;
            if (!empty($entry['callback_log_id']) && admin_schema_has_table($db, 'driver_call_logs')) {
                $cStmt = $db->prepare('
                    SELECT l.*, u.first_name, u.last_name FROM driver_call_logs l
                    LEFT JOIN users u ON u.id = l.driver_id WHERE l.id = ? LIMIT 1
                ');
                $cStmt->execute([(int) $entry['callback_log_id']]);
                $callback = $cStmt->fetch(\PDO::FETCH_ASSOC) ?: null;
            }

            return [
                'success' => true,
                'data' => [
                    'entry_id' => (int) $entry['id'],
                    'callback' => $callback,
                ],
            ];
        } catch (\Throwable $e) {
            $db->rollBack();

            return ['success' => false, 'error' => 'assign_failed'];
        }
    }

    public static function completeEntry(\PDO $db, int $entryId, int $agentId): void
    {
        if (!admin_schema_has_table($db, 'comm_queue_entries')) {
            return;
        }

        $db->prepare('
            UPDATE comm_queue_entries SET status = \'completed\', completed_at = NOW()
            WHERE id = ? AND assigned_to = ?
        ')->execute([$entryId, $agentId]);

        self::setAgentStatus($db, $agentId, 'available');
    }

    /** @return list<array<string, mixed>> */
    private static function waitingEntries(\PDO $db, ?int $agencyId): array
    {
        if (!admin_schema_has_table($db, 'comm_queue_entries')) {
            return [];
        }

        $stmt = $db->query('
            SELECT e.id, e.priority, e.enqueued_at, e.wait_reason, e.callback_log_id,
                   l.driver_id, l.phone_dialed, l.notes,
                   u.first_name, u.last_name
            FROM comm_queue_entries e
            LEFT JOIN driver_call_logs l ON l.id = e.callback_log_id
            LEFT JOIN users u ON u.id = l.driver_id
            WHERE e.status = \'waiting\'
            ORDER BY e.priority DESC, e.enqueued_at ASC
            LIMIT 30
        ');

        return array_map(static function (array $row): array {
            return [
                'id' => (int) $row['id'],
                'priority' => (int) ($row['priority'] ?? 5),
                'enqueued_at' => (string) ($row['enqueued_at'] ?? ''),
                'wait_reason' => (string) ($row['wait_reason'] ?? ''),
                'driver_name' => trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')),
                'phone' => (string) ($row['phone_dialed'] ?? ''),
                'notes' => (string) ($row['notes'] ?? ''),
            ];
        }, $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: []);
    }

    /** @return list<array<string, mixed>> */
    private static function availableAgents(\PDO $db, ?int $agencyId): array
    {
        if (!admin_schema_has_table($db, 'comm_queue_members')) {
            return [];
        }

        $sql = '
            SELECT m.user_id, m.status, m.priority, m.last_assigned_at,
                   u.first_name, u.last_name, u.agency_id
            FROM comm_queue_members m
            JOIN users u ON u.id = m.user_id
            WHERE u.status = \'active\'
        ';
        $params = [];
        if ($agencyId) {
            $sql .= ' AND (u.agency_id = ? OR u.agency_id IS NULL)';
            $params[] = $agencyId;
        }
        $sql .= ' ORDER BY m.status ASC, m.last_assigned_at ASC';
        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return array_map(static function (array $row): array {
            return [
                'user_id' => (int) $row['user_id'],
                'name' => trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')),
                'status' => (string) $row['status'],
                'priority' => (int) ($row['priority'] ?? 5),
            ];
        }, $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: []);
    }
}
