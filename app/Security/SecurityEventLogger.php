<?php

declare(strict_types=1);

namespace App\Security;

use PDO;

require_once __DIR__ . '/../Services/AdminSchema.php';

final class SecurityEventLogger
{
    /** @var list<string> */
    private const LEVEL_MAP = [
        'auth.login.success'       => 'info',
        'auth.logout'              => 'info',
        'auth.session.expired'     => 'info',
        'auth.password.changed'    => 'info',
        'auth.login.failed'        => 'warning',
        'auth.permission.denied'   => 'warning',
        'auth.account.locked'      => 'error',
        'auth.session.invalid'     => 'warning',
    ];

    public static function log(
        PDO $db,
        string $eventType,
        ?int $userId = null,
        ?array $context = null,
        ?string $emailAttempted = null,
    ): void {
        self::ensureTable($db);
        $context = array_merge($context ?? [], [
            'event'           => $eventType,
            'user_agent'      => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 512),
            'email_attempted' => $emailAttempted,
        ]);

        $level = self::LEVEL_MAP[$eventType] ?? 'info';
        $description = self::describe($eventType);

        if (self::hasSecurityEventsTable($db)) {
            self::writeSecurityEvent($db, $eventType, $userId, $emailAttempted, $context);
        }

        if ($userId !== null && $userId > 0) {
            admin_schema_log_activity($db, $userId, $description, $level, $context);
        } elseif (admin_schema_has_table($db, 'activity_logs')) {
            self::writeAnonymousActivity($db, $description, $level, $context);
        }
    }

    private static function describe(string $eventType): string
    {
        return match ($eventType) {
            'auth.login.success'     => 'User logged in',
            'auth.logout'            => 'User logged out',
            'auth.login.failed'      => 'Failed login attempt',
            'auth.session.expired'   => 'Session expired',
            'auth.session.invalid'   => 'Invalid session detected',
            'auth.permission.denied' => 'Permission denied',
            'auth.password.changed'  => 'Password changed',
            'auth.account.locked'    => 'Account locked',
            default                  => 'Security event: ' . $eventType,
        };
    }

    private static function hasSecurityEventsTable(PDO $db): bool
    {
        return admin_schema_has_table($db, 'security_events');
    }

    private static function ensureTable(PDO $db): void
    {
        static $done = false;
        if ($done || self::hasSecurityEventsTable($db)) {
            $done = true;

            return;
        }

        $migration = dirname(__DIR__, 2) . '/database/migrations/025_security_events.sql';
        if (!is_readable($migration)) {
            return;
        }

        $sql = file_get_contents($migration);
        if ($sql === false) {
            return;
        }

        try {
            $db->exec($sql);
            admin_schema_forget_table_cache('security_events');
            $done = true;
        } catch (\Throwable) {
        }
    }

    /** @param array<string, mixed> $context */
    private static function writeSecurityEvent(
        PDO $db,
        string $eventType,
        ?int $userId,
        ?string $emailAttempted,
        array $context,
    ): void {
        try {
            $stmt = $db->prepare('
                INSERT INTO security_events (event_type, user_id, email_attempted, ip_address, user_agent, context)
                VALUES (?, ?, ?, ?, ?, ?)
            ');
            $stmt->execute([
                $eventType,
                $userId,
                $emailAttempted,
                $_SERVER['REMOTE_ADDR'] ?? null,
                substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 512),
                json_encode($context, JSON_UNESCAPED_UNICODE),
            ]);
        } catch (\Throwable) {
        }
    }

    /** @param array<string, mixed> $context */
    private static function writeAnonymousActivity(PDO $db, string $description, string $level, array $context): void
    {
        try {
            admin_schema_ensure_account_tables($db);
            $stmt = $db->prepare('
                INSERT INTO activity_logs (user_id, description, log_level, context, ip_address)
                VALUES (NULL, ?, ?, ?, ?)
            ');
            $stmt->execute([
                $description,
                $level,
                json_encode($context, JSON_UNESCAPED_UNICODE),
                $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        } catch (\Throwable) {
        }
    }
}
