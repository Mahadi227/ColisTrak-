<?php

declare(strict_types=1);

namespace App\Services\Communication;

require_once __DIR__ . '/CommSchema.php';
require_once __DIR__ . '/../AdminSchema.php';

final class PresenceService
{
    public static function heartbeat(\PDO $db, int $userId, string $status = 'online'): void
    {
        CommSchema::ensureTables($db);

        if (!admin_schema_has_table($db, 'comm_presence')) {
            return;
        }

        $db->prepare('
            INSERT INTO comm_presence (user_id, status, last_seen_at)
            VALUES (?, ?, NOW())
            ON DUPLICATE KEY UPDATE status = VALUES(status), last_seen_at = NOW(), updated_at = NOW()
        ')->execute([$userId, $status]);
    }

    /** @return array<string, mixed>|null */
    public static function get(\PDO $db, int $userId): ?array
    {
        if (!admin_schema_has_table($db, 'comm_presence')) {
            return null;
        }

        $stmt = $db->prepare('SELECT * FROM comm_presence WHERE user_id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $row ?: null;
    }
}
