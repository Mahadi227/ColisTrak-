<?php

declare(strict_types=1);

namespace App\Services\Communication;

require_once __DIR__ . '/CommAnalyticsService.php';
require_once __DIR__ . '/CommNotificationService.php';
require_once __DIR__ . '/CommSchema.php';
require_once __DIR__ . '/PushNotificationService.php';
require_once __DIR__ . '/../AdminSchema.php';

final class SlaAlertService
{
    public static function ensureTables(\PDO $db): void
    {
        CommAnalyticsService::ensureReady($db);
        $migration = dirname(__DIR__, 3) . '/database/migrations/021_comm_sla.sql';
        if (!is_readable($migration)) {
            return;
        }
        $sql = file_get_contents($migration);
        if ($sql === false) {
            return;
        }
        foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
            if ($statement === '' || str_starts_with($statement, '--')) {
                continue;
            }
            try {
                $db->exec($statement);
            } catch (\PDOException) {
            }
        }
    }

    /** Run SLA checks (cron). @return int alerts fired */
    public static function runChecks(\PDO $db): int
    {
        self::ensureTables($db);
        if (!self::isEnabled($db)) {
            return 0;
        }

        $settings = self::loadSettings($db);
        $cooldown = max(5, (int) ($settings['comm.sla_cooldown_minutes'] ?? 30));
        $fired = 0;

        $fired += self::checkQueueWait($db, $settings, $cooldown);
        $fired += self::checkMissedCalls($db, $settings, $cooldown);
        $fired += self::checkDispatchReply($db, $settings, $cooldown);

        return $fired;
    }

    /**
     * @return array{healthy: bool, alerts: list<array<string, mixed>>, settings: array<string, string>}
     */
    public static function status(\PDO $db, ?int $agencyId, string $roleSlug): array
    {
        self::ensureTables($db);
        $settings = self::loadSettings($db);
        $alerts = [];

        if (self::isEnabled($db)) {
            $queueWait = self::maxQueueWaitMinutes($db, $agencyId, $roleSlug);
            $threshold = (int) ($settings['comm.sla_queue_wait_minutes'] ?? 5);
            if ($queueWait >= $threshold) {
                $alerts[] = [
                    'type' => 'queue_wait',
                    'severity' => $queueWait >= $threshold * 2 ? 'critical' : 'warning',
                    'message' => "Queue wait {$queueWait} min (SLA {$threshold} min)",
                    'value' => $queueWait,
                ];
            }

            $missed = self::missedCallsLastHour($db, $agencyId, $roleSlug);
            $missedThreshold = (int) ($settings['comm.sla_missed_calls_threshold'] ?? 3);
            if ($missed >= $missedThreshold) {
                $alerts[] = [
                    'type' => 'missed_calls',
                    'severity' => 'critical',
                    'message' => "{$missed} missed calls in the last hour",
                    'value' => $missed,
                ];
            }
        }

        $recent = self::recentAlerts($db, $agencyId, 10);

        return [
            'healthy' => $alerts === [],
            'alerts' => $alerts,
            'recent' => $recent,
            'enabled' => self::isEnabled($db),
            'settings' => [
                'queue_wait_minutes' => (int) ($settings['comm.sla_queue_wait_minutes'] ?? 5),
                'missed_calls_threshold' => (int) ($settings['comm.sla_missed_calls_threshold'] ?? 3),
                'dispatch_reply_minutes' => (int) ($settings['comm.sla_dispatch_reply_minutes'] ?? 15),
            ],
        ];
    }

    private static function checkQueueWait(\PDO $db, array $settings, int $cooldown): int
    {
        if (!admin_schema_has_table($db, 'comm_queue_entries')) {
            return 0;
        }

        $threshold = (int) ($settings['comm.sla_queue_wait_minutes'] ?? 5);
        $stmt = $db->query('
            SELECT e.id, e.agency_id, TIMESTAMPDIFF(MINUTE, e.enqueued_at, NOW()) AS wait_min
            FROM comm_queue_entries e
            WHERE e.status = \'waiting\'
              AND e.enqueued_at <= DATE_SUB(NOW(), INTERVAL ' . (int) $threshold . ' MINUTE)
        ');
        $fired = 0;
        foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [] as $row) {
            $key = 'queue_wait:' . (int) $row['id'];
            if (self::wasRecentlyFired($db, $key, $cooldown)) {
                continue;
            }
            $wait = (int) ($row['wait_min'] ?? 0);
            $msg = "Queue SLA breach: callback waiting {$wait} minutes";
            self::fireAlert($db, $key, isset($row['agency_id']) ? (int) $row['agency_id'] : null, 'critical', $msg, ['entry_id' => (int) $row['id']]);
            $fired++;
        }

        return $fired;
    }

    private static function checkMissedCalls(\PDO $db, array $settings, int $cooldown): int
    {
        if (!admin_schema_has_table($db, 'comm_calls')) {
            return 0;
        }

        $threshold = (int) ($settings['comm.sla_missed_calls_threshold'] ?? 3);
        $count = (int) $db->query('
            SELECT COUNT(*) FROM comm_calls
            WHERE status IN (\'missed\', \'rejected\')
              AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
        ')->fetchColumn();

        if ($count < $threshold) {
            return 0;
        }

        $key = 'missed_calls_hour:' . date('Y-m-d-H');
        if (self::wasRecentlyFired($db, $key, $cooldown)) {
            return 0;
        }

        self::fireAlert($db, $key, null, 'warning', "{$count} missed calls in the last hour", ['count' => $count]);

        return 1;
    }

    private static function checkDispatchReply(\PDO $db, array $settings, int $cooldown): int
    {
        if (!CommSchema::hasTables($db)) {
            return 0;
        }

        $threshold = (int) ($settings['comm.sla_dispatch_reply_minutes'] ?? 15);
        $stmt = $db->query('
            SELECT t.id, t.agency_id,
                   TIMESTAMPDIFF(MINUTE, m.created_at, NOW()) AS wait_min
            FROM comm_threads t
            JOIN comm_messages m ON m.id = (
                SELECT MAX(m2.id) FROM comm_messages m2 WHERE m2.thread_id = t.id
            )
            WHERE t.thread_type = \'dispatch\' AND t.status = \'open\'
              AND m.sender_type = \'user\'
              AND m.created_at <= DATE_SUB(NOW(), INTERVAL ' . (int) $threshold . ' MINUTE)
        ');
        $fired = 0;
        foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [] as $row) {
            $key = 'dispatch_reply:' . (int) $row['id'];
            if (self::wasRecentlyFired($db, $key, $cooldown)) {
                continue;
            }
            $wait = (int) ($row['wait_min'] ?? 0);
            self::fireAlert(
                $db,
                $key,
                isset($row['agency_id']) ? (int) $row['agency_id'] : null,
                'warning',
                "Dispatch reply SLA: driver waiting {$wait} minutes",
                ['thread_id' => (int) $row['id']]
            );
            $fired++;
        }

        return $fired;
    }

    /** @param array<string, mixed> $context */
    private static function fireAlert(
        \PDO $db,
        string $alertKey,
        ?int $agencyId,
        string $severity,
        string $message,
        array $context = []
    ): void {
        if (!admin_schema_has_table($db, 'comm_sla_alert_log')) {
            return;
        }

        $db->prepare('
            INSERT INTO comm_sla_alert_log (alert_key, agency_id, severity, message, context_json)
            VALUES (?, ?, ?, ?, ?)
        ')->execute([
            $alertKey,
            $agencyId,
            $severity === 'critical' ? 'critical' : 'warning',
            $message,
            json_encode($context, JSON_UNESCAPED_UNICODE),
        ]);

        foreach (self::notifyTargets($db, $agencyId) as $userId) {
            CommNotificationService::notifyUser($db, $userId, 'mention', [
                'sla_alert' => true,
                'severity' => $severity,
                'message' => $message,
                'alert_key' => $alertKey,
            ] + $context);
            PushNotificationService::sendToUser($db, $userId, 'SLA Alert', $message, [
                'event' => 'sla_alert',
                'severity' => $severity,
                'alert_key' => $alertKey,
            ]);
        }
    }

    /** @return list<int> */
    private static function notifyTargets(\PDO $db, ?int $agencyId): array
    {
        if (!admin_schema_has_table($db, 'users')) {
            return [];
        }

        $sql = '
            SELECT DISTINCT u.id FROM users u
            JOIN roles r ON r.id = u.role_id
            LEFT JOIN role_permissions rp ON rp.role_id = r.id
            LEFT JOIN permissions p ON p.id = rp.permission_id
            WHERE u.status = \'active\'
              AND (p.slug IN (\'comm.chat.view_all\', \'comm.call_center.manage\') OR r.name IN (\'super_admin\', \'admin\'))
        ';
        $params = [];
        if ($agencyId) {
            $sql .= ' AND (u.agency_id = ? OR u.agency_id IS NULL)';
            $params[] = $agencyId;
        }
        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN) ?: []);
    }

    private static function wasRecentlyFired(\PDO $db, string $alertKey, int $cooldownMinutes): bool
    {
        if (!admin_schema_has_table($db, 'comm_sla_alert_log')) {
            return false;
        }
        $stmt = $db->prepare('
            SELECT 1 FROM comm_sla_alert_log
            WHERE alert_key = ? AND created_at >= DATE_SUB(NOW(), INTERVAL ? MINUTE)
            LIMIT 1
        ');
        $stmt->execute([$alertKey, $cooldownMinutes]);

        return (bool) $stmt->fetchColumn();
    }

    private static function maxQueueWaitMinutes(\PDO $db, ?int $agencyId, string $roleSlug): int
    {
        if (!admin_schema_has_table($db, 'comm_queue_entries')) {
            return 0;
        }
        $sql = '
            SELECT COALESCE(MAX(TIMESTAMPDIFF(MINUTE, enqueued_at, NOW())), 0)
            FROM comm_queue_entries WHERE status = \'waiting\'
        ';

        return (int) $db->query($sql)->fetchColumn();
    }

    private static function missedCallsLastHour(\PDO $db, ?int $agencyId, string $roleSlug): int
    {
        if (!admin_schema_has_table($db, 'comm_calls')) {
            return 0;
        }

        return (int) $db->query('
            SELECT COUNT(*) FROM comm_calls
            WHERE status IN (\'missed\', \'rejected\')
              AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
        ')->fetchColumn();
    }

    /** @return list<array<string, mixed>> */
    private static function recentAlerts(\PDO $db, ?int $agencyId, int $limit): array
    {
        if (!admin_schema_has_table($db, 'comm_sla_alert_log')) {
            return [];
        }
        $sql = 'SELECT alert_key, severity, message, created_at FROM comm_sla_alert_log WHERE 1=1';
        $params = [];
        if ($agencyId) {
            $sql .= ' AND (agency_id = ? OR agency_id IS NULL)';
            $params[] = $agencyId;
        }
        $sql .= ' ORDER BY id DESC LIMIT ' . (int) $limit;
        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    }

    public static function isEnabled(\PDO $db): bool
    {
        $s = self::loadSettings($db);

        return ($s['comm.sla.enabled'] ?? '0') === '1';
    }

    /** @return array<string, string> */
    private static function loadSettings(\PDO $db): array
    {
        $keys = [
            'comm.sla.enabled',
            'comm.sla_queue_wait_minutes',
            'comm.sla_missed_calls_threshold',
            'comm.sla_dispatch_reply_minutes',
            'comm.sla_cooldown_minutes',
        ];
        $out = [
            'comm.sla.enabled' => '0',
            'comm.sla_queue_wait_minutes' => '5',
            'comm.sla_missed_calls_threshold' => '3',
            'comm.sla_dispatch_reply_minutes' => '15',
            'comm.sla_cooldown_minutes' => '30',
        ];
        if (!admin_schema_has_table($db, 'system_settings')) {
            return $out;
        }
        $placeholders = implode(',', array_fill(0, count($keys), '?'));
        $stmt = $db->prepare("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ({$placeholders})");
        $stmt->execute($keys);
        foreach ($stmt->fetchAll(\PDO::FETCH_KEY_PAIR) ?: [] as $k => $v) {
            $out[(string) $k] = trim((string) $v);
        }

        return $out;
    }
}
