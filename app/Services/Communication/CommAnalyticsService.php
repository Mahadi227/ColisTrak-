<?php

declare(strict_types=1);

namespace App\Services\Communication;

require_once __DIR__ . '/CommSchema.php';
require_once __DIR__ . '/CommPermission.php';
require_once __DIR__ . '/ThreadService.php';
require_once __DIR__ . '/CallService.php';
require_once __DIR__ . '/LiveKitService.php';
require_once __DIR__ . '/../AdminSchema.php';

final class CommAnalyticsService
{
    public static function ensureReady(\PDO $db): void
    {
        CommSchema::ensureTables($db);
        CallService::ensurePhase2($db);
        LiveKitService::ensurePhase5($db);
    }

    /**
     * Lightweight stats for admin header widget.
     *
     * @return array<string, mixed>
     */
    public static function summary(\PDO $db, int $userId, string $roleSlug, ?int $agencyId): array
    {
        self::ensureReady($db);

        $unreadMessages = 0;
        if (CommSchema::hasTables($db)) {
            $threads = ThreadService::listForUser($db, $userId, $roleSlug, $agencyId, 'fr', 100);
            $unreadMessages = array_sum(array_column($threads, 'unread_count'));
        }

        return [
            'unread_messages' => $unreadMessages,
            'unread_dispatch' => self::countUnreadDispatch($db, $agencyId, $roleSlug),
            'active_calls' => self::countActiveCalls($db, $agencyId),
            'queue_waiting' => self::countQueueWaiting($db),
            'badge_total' => $unreadMessages + self::countUnreadDispatch($db, $agencyId, $roleSlug),
        ];
    }

    /**
     * @return array{success: bool, error?: string, data?: array<string, mixed>}
     */
    public static function getBundle(
        \PDO $db,
        int $userId,
        string $roleSlug,
        ?int $agencyId,
        int $days = 7
    ): array {
        self::ensureReady($db);

        if (!self::canViewAnalytics($db, $userId, $roleSlug)) {
            return ['success' => false, 'error' => 'forbidden'];
        }

        $days = max(3, min(30, $days));
        $agencyFilter = self::agencySql('t.agency_id', $agencyId, $roleSlug);
        $callAgencyFilter = self::agencySql('c.agency_id', $agencyId, $roleSlug);

        return [
            'success' => true,
            'data' => [
                'period_days' => $days,
                'kpis' => [
                    'messages_today' => self::scalar($db, self::messagesSql($agencyFilter, 'today'), self::agencyParams($agencyId, $roleSlug)),
                    'messages_period' => self::scalar($db, self::messagesSql($agencyFilter, 'period', $days), self::agencyParams($agencyId, $roleSlug)),
                    'calls_today' => self::scalar($db, self::callsSql($callAgencyFilter, 'today'), self::agencyParams($agencyId, $roleSlug)),
                    'calls_answered' => self::scalar($db, self::callsSql($callAgencyFilter, 'answered', $days), self::agencyParams($agencyId, $roleSlug)),
                    'calls_missed' => self::scalar($db, self::callsSql($callAgencyFilter, 'missed', $days), self::agencyParams($agencyId, $roleSlug)),
                    'avg_call_duration_sec' => self::avgCallDuration($db, $callAgencyFilter, $days, $agencyId, $roleSlug),
                    'dispatch_unread' => self::countUnreadDispatch($db, $agencyId, $roleSlug),
                    'queue_waiting' => self::countQueueWaiting($db),
                    'agents_online' => self::countAgentsOnline($db, $agencyId, $roleSlug),
                    'conferences_active' => self::countActiveConferences($db, $agencyId, $roleSlug),
                    'recordings_period' => self::countRecordings($db, $days, $agencyId, $roleSlug),
                    'tickets_open' => self::countOpenTickets($db, $agencyId),
                ],
                'series' => [
                    'messages' => self::dailySeries($db, 'messages', $days, $agencyId, $roleSlug),
                    'calls' => self::dailySeries($db, 'calls', $days, $agencyId, $roleSlug),
                ],
                'call_outcomes' => self::callOutcomes($db, $days, $agencyId, $roleSlug),
                'top_agents' => self::topAgents($db, $days, $agencyId, $roleSlug),
            ],
        ];
    }

    /** @return list<array<string, mixed>> */
    public static function apiManifest(string $apiBase): array
    {
        $base = rtrim($apiBase, '/');

        return [
            'version' => '1.0',
            'module' => 'ucc',
            'base_url' => $base,
            'auth' => [
                ['action' => 'login', 'method' => 'POST', 'path' => str_replace('/comm.php', '/auth.php', $base)],
                ['action' => 'me', 'method' => 'GET', 'path' => str_replace('/comm.php', '/auth.php', $base) . '?action=me'],
                ['action' => 'ws_ticket', 'method' => 'GET', 'path' => str_replace('/comm.php', '/auth.php', $base)],
            ],
            'endpoints' => [
                ['action' => 'mobile_bootstrap', 'method' => 'GET', 'auth' => true],
                ['action' => 'dashboard', 'method' => 'GET', 'auth' => true],
                ['action' => 'threads', 'method' => 'GET', 'auth' => true],
                ['action' => 'messages', 'method' => 'GET|POST', 'auth' => true],
                ['action' => 'voice', 'method' => 'POST', 'auth' => true, 'multipart' => true],
                ['action' => 'call_initiate', 'method' => 'POST', 'auth' => true],
                ['action' => 'call_answer', 'method' => 'POST', 'auth' => true],
                ['action' => 'call_end', 'method' => 'POST', 'auth' => true],
                ['action' => 'call_history', 'method' => 'GET', 'auth' => true],
                ['action' => 'push_register', 'method' => 'POST', 'auth' => true],
                ['action' => 'conference_create', 'method' => 'POST', 'auth' => true],
                ['action' => 'conference_join', 'method' => 'POST', 'auth' => true],
                ['action' => 'livekit_token', 'method' => 'POST', 'auth' => true],
                ['action' => 'dispatch_inbox', 'method' => 'GET', 'auth' => true, 'permission' => 'comm.chat.view_all'],
                ['action' => 'analytics', 'method' => 'GET', 'auth' => true, 'permission' => 'comm.analytics.view'],
                ['action' => 'analytics_export', 'method' => 'GET', 'auth' => true, 'formats' => ['csv', 'html']],
                ['action' => 'sla_status', 'method' => 'GET', 'auth' => true],
                ['action' => 'comm_summary', 'method' => 'GET', 'auth' => true],
            ],
        ];
    }

    public static function canViewAnalytics(\PDO $db, int $userId, string $roleSlug): bool
    {
        if (in_array($roleSlug, ['super_admin', 'admin'], true)) {
            return true;
        }

        return CommPermission::hasNamed($db, $userId, $roleSlug, 'comm.analytics.view');
    }

    private static function countUnreadDispatch(\PDO $db, ?int $agencyId, string $roleSlug): int
    {
        if (!CommSchema::hasTables($db)) {
            return 0;
        }

        $sql = '
            SELECT COUNT(*) FROM comm_threads t
            WHERE t.thread_type = \'dispatch\' AND t.status = \'open\'
              AND EXISTS (
                SELECT 1 FROM comm_messages m
                WHERE m.thread_id = t.id AND m.sender_type = \'user\'
                  AND m.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
              )
        ';
        $params = [];
        if ($agencyId && !in_array($roleSlug, ['super_admin', 'admin'], true)) {
            $sql .= ' AND (t.agency_id = ? OR t.agency_id IS NULL)';
            $params[] = $agencyId;
        }

        return self::scalar($db, $sql, $params);
    }

    private static function countActiveCalls(\PDO $db, ?int $agencyId): int
    {
        if (!admin_schema_has_table($db, 'comm_calls')) {
            return 0;
        }

        $sql = 'SELECT COUNT(*) FROM comm_calls WHERE status IN (\'ringing\', \'active\', \'hold\')';
        $params = [];
        if ($agencyId) {
            $sql .= ' AND (agency_id = ? OR agency_id IS NULL)';
            $params[] = $agencyId;
        }

        return self::scalar($db, $sql, $params);
    }

    private static function countQueueWaiting(\PDO $db): int
    {
        if (!admin_schema_has_table($db, 'comm_queue_entries')) {
            return 0;
        }

        return self::scalar($db, 'SELECT COUNT(*) FROM comm_queue_entries WHERE status = \'waiting\'');
    }

    private static function countAgentsOnline(\PDO $db, ?int $agencyId, string $roleSlug): int
    {
        if (!admin_schema_has_table($db, 'comm_presence')) {
            return 0;
        }

        $sql = '
            SELECT COUNT(*) FROM comm_presence p
            JOIN users u ON u.id = p.user_id
            WHERE p.status = \'online\' AND p.last_seen_at >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)
        ';
        $params = [];
        if ($agencyId && !in_array($roleSlug, ['super_admin', 'admin'], true)) {
            $sql .= ' AND (u.agency_id = ? OR u.agency_id IS NULL)';
            $params[] = $agencyId;
        }

        return self::scalar($db, $sql, $params);
    }

    private static function countActiveConferences(\PDO $db, ?int $agencyId, string $roleSlug): int
    {
        if (!admin_schema_has_table($db, 'comm_conferences')) {
            return 0;
        }

        $sql = 'SELECT COUNT(*) FROM comm_conferences WHERE status = \'active\'';
        $params = [];
        if ($agencyId && !in_array($roleSlug, ['super_admin', 'admin'], true)) {
            $sql .= ' AND (agency_id = ? OR agency_id IS NULL)';
            $params[] = $agencyId;
        }

        return self::scalar($db, $sql, $params);
    }

    private static function countRecordings(\PDO $db, int $days, ?int $agencyId, string $roleSlug): int
    {
        if (!admin_schema_has_table($db, 'comm_call_recordings')) {
            return 0;
        }

        $sql = 'SELECT COUNT(*) FROM comm_call_recordings WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY)';
        $params = [$days - 1];
        if ($agencyId && !in_array($roleSlug, ['super_admin', 'admin'], true)) {
            $sql .= ' AND (agency_id = ? OR agency_id IS NULL)';
            $params[] = $agencyId;
        }

        return self::scalar($db, $sql, $params);
    }

    private static function countOpenTickets(\PDO $db, ?int $agencyId): int
    {
        if (!admin_schema_has_table($db, 'support_tickets')) {
            return 0;
        }

        $sql = 'SELECT COUNT(*) FROM support_tickets WHERE status IN (\'open\', \'in_progress\', \'pending\')';
        $params = [];
        if ($agencyId) {
            $sql .= ' AND (agency_id = ? OR agency_id IS NULL)';
            $params[] = $agencyId;
        }

        return self::scalar($db, $sql, $params);
    }

    private static function avgCallDuration(
        \PDO $db,
        string $agencyFilter,
        int $days,
        ?int $agencyId,
        string $roleSlug
    ): int {
        if (!admin_schema_has_table($db, 'comm_calls')) {
            return 0;
        }

        $sql = '
            SELECT COALESCE(AVG(duration_sec), 0) FROM comm_calls c
            WHERE c.status = \'ended\' AND c.duration_sec IS NOT NULL
              AND c.ended_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
        ' . $agencyFilter;
        $params = array_merge([$days - 1], self::agencyParams($agencyId, $roleSlug));

        return (int) round(self::scalarFloat($db, $sql, $params));
    }

    /** @return list<array{date: string, count: int}> */
    private static function dailySeries(
        \PDO $db,
        string $type,
        int $days,
        ?int $agencyId,
        string $roleSlug
    ): array {
        if ($type === 'messages' && !CommSchema::hasTables($db)) {
            return [];
        }
        if ($type === 'calls' && !admin_schema_has_table($db, 'comm_calls')) {
            return [];
        }

        $out = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-{$i} days"));
            if ($type === 'messages') {
                $sql = '
                    SELECT COUNT(*) FROM comm_messages m
                    JOIN comm_threads t ON t.id = m.thread_id
                    WHERE DATE(m.created_at) = ?
                ' . self::agencySql('t.agency_id', $agencyId, $roleSlug);
            } else {
                $sql = '
                    SELECT COUNT(*) FROM comm_calls c WHERE DATE(c.created_at) = ?
                ' . self::agencySql('c.agency_id', $agencyId, $roleSlug);
            }
            $params = array_merge([$date], self::agencyParams($agencyId, $roleSlug));
            $out[] = ['date' => $date, 'count' => self::scalar($db, $sql, $params)];
        }

        return $out;
    }

    /** @return list<array{status: string, count: int}> */
    private static function callOutcomes(\PDO $db, int $days, ?int $agencyId, string $roleSlug): array
    {
        if (!admin_schema_has_table($db, 'comm_calls')) {
            return [];
        }

        $sql = '
            SELECT status, COUNT(*) AS cnt FROM comm_calls c
            WHERE c.created_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
        ' . self::agencySql('c.agency_id', $agencyId, $roleSlug) . '
            GROUP BY status ORDER BY cnt DESC
        ';
        $params = array_merge([$days - 1], self::agencyParams($agencyId, $roleSlug));
        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return array_map(static fn (array $r) => [
            'status' => (string) $r['status'],
            'count' => (int) $r['cnt'],
        ], $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: []);
    }

    /** @return list<array{user_id: int, name: string, calls: int}> */
    private static function topAgents(\PDO $db, int $days, ?int $agencyId, string $roleSlug): array
    {
        if (!admin_schema_has_table($db, 'comm_calls')) {
            return [];
        }

        $sql = '
            SELECT c.initiator_id AS user_id, u.first_name, u.last_name, COUNT(*) AS calls
            FROM comm_calls c
            JOIN users u ON u.id = c.initiator_id
            WHERE c.created_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
        ' . self::agencySql('c.agency_id', $agencyId, $roleSlug) . '
            GROUP BY c.initiator_id, u.first_name, u.last_name
            ORDER BY calls DESC LIMIT 8
        ';
        $params = array_merge([$days - 1], self::agencyParams($agencyId, $roleSlug));
        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return array_map(static fn (array $r) => [
            'user_id' => (int) $r['user_id'],
            'name' => trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')),
            'calls' => (int) $r['calls'],
        ], $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: []);
    }

    private static function messagesSql(string $agencyFilter, string $mode, int $days = 7): string
    {
        $sql = 'SELECT COUNT(*) FROM comm_messages m JOIN comm_threads t ON t.id = m.thread_id WHERE 1=1';
        if ($mode === 'today') {
            $sql .= ' AND DATE(m.created_at) = CURDATE()';
        } else {
            $sql .= ' AND m.created_at >= DATE_SUB(CURDATE(), INTERVAL ' . (int) ($days - 1) . ' DAY)';
        }

        return $sql . ' ' . $agencyFilter;
    }

    private static function callsSql(string $agencyFilter, string $mode, int $days = 7): string
    {
        $sql = 'SELECT COUNT(*) FROM comm_calls c WHERE 1=1';
        if ($mode === 'today') {
            $sql .= ' AND DATE(c.created_at) = CURDATE()';
        } elseif ($mode === 'answered') {
            $sql .= ' AND c.status = \'ended\' AND c.answered_at IS NOT NULL';
            $sql .= ' AND c.created_at >= DATE_SUB(CURDATE(), INTERVAL ' . (int) ($days - 1) . ' DAY)';
        } elseif ($mode === 'missed') {
            $sql .= ' AND c.status IN (\'missed\', \'rejected\')';
            $sql .= ' AND c.created_at >= DATE_SUB(CURDATE(), INTERVAL ' . (int) ($days - 1) . ' DAY)';
        } else {
            $sql .= ' AND c.created_at >= DATE_SUB(CURDATE(), INTERVAL ' . (int) ($days - 1) . ' DAY)';
        }

        return $sql . ' ' . $agencyFilter;
    }

    private static function agencySql(string $column, ?int $agencyId, string $roleSlug): string
    {
        if ($agencyId && !in_array($roleSlug, ['super_admin', 'admin'], true)) {
            return " AND ({$column} = ? OR {$column} IS NULL)";
        }

        return '';
    }

    /** @return list<int|string> */
    private static function agencyParams(?int $agencyId, string $roleSlug): array
    {
        if ($agencyId && !in_array($roleSlug, ['super_admin', 'admin'], true)) {
            return [$agencyId];
        }

        return [];
    }

  private static function scalar(\PDO $db, string $sql, array $params = []): int
    {
        try {
            $stmt = $db->prepare($sql);
            $stmt->execute($params);

            return (int) $stmt->fetchColumn();
        } catch (\Throwable) {
            return 0;
        }
    }

    private static function scalarFloat(\PDO $db, string $sql, array $params = []): float
    {
        try {
            $stmt = $db->prepare($sql);
            $stmt->execute($params);

            return (float) $stmt->fetchColumn();
        } catch (\Throwable) {
            return 0.0;
        }
    }
}
