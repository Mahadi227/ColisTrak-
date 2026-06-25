<?php

declare(strict_types=1);

namespace App\Services\Communication;

require_once __DIR__ . '/CommSchema.php';
require_once __DIR__ . '/../AdminSchema.php';

final class CommNotificationService
{
    public static function notifyThreadParticipants(
        \PDO $db,
        int $threadId,
        int $excludeUserId,
        string $eventType,
        int $messageId
    ): void {
        if (!admin_schema_has_table($db, 'comm_notifications')) {
            return;
        }

        $stmt = $db->prepare('
            SELECT participant_id FROM comm_thread_participants
            WHERE thread_id = ? AND participant_type = \'user\' AND participant_id != ? AND left_at IS NULL
        ');
        $stmt->execute([$threadId, $excludeUserId]);

        $insert = $db->prepare('
            INSERT INTO comm_notifications (user_id, event_type, thread_id, message_id, payload)
            VALUES (?, ?, ?, ?, ?)
        ');

        foreach ($stmt->fetchAll(\PDO::FETCH_COLUMN) ?: [] as $userId) {
            $insert->execute([
                (int) $userId,
                $eventType,
                $threadId,
                $messageId,
                json_encode(['thread_id' => $threadId, 'message_id' => $messageId], JSON_THROW_ON_ERROR),
            ]);
        }
    }

    /** @param array<string, mixed> $payload */
    public static function notifyUser(
        \PDO $db,
        int $userId,
        string $eventType,
        array $payload,
        ?int $threadId = null,
        ?int $messageId = null
    ): void {
        if (!admin_schema_has_table($db, 'comm_notifications')) {
            return;
        }

        $allowed = ['incoming_call', 'missed_call', 'new_message', 'voice_note', 'video_invite', 'mention'];
        if (!in_array($eventType, $allowed, true)) {
            $eventType = 'mention';
        }

        $db->prepare('
            INSERT INTO comm_notifications (user_id, event_type, thread_id, message_id, payload)
            VALUES (?, ?, ?, ?, ?)
        ')->execute([
            $userId,
            $eventType,
            $threadId,
            $messageId,
            json_encode($payload, JSON_THROW_ON_ERROR),
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function listUnread(\PDO $db, int $userId, int $limit = 20): array
    {
        if (!admin_schema_has_table($db, 'comm_notifications')) {
            return [];
        }

        $stmt = $db->prepare('
            SELECT id, event_type, thread_id, message_id, payload, created_at
            FROM comm_notifications
            WHERE user_id = ? AND is_read = 0
            ORDER BY id DESC
            LIMIT ' . (int) $limit . '
        ');
        $stmt->execute([$userId]);

        return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    }

    public static function markRead(\PDO $db, int $userId, ?int $notificationId = null): void
    {
        if (!admin_schema_has_table($db, 'comm_notifications')) {
            return;
        }

        if ($notificationId) {
            $db->prepare('UPDATE comm_notifications SET is_read = 1, read_at = NOW() WHERE id = ? AND user_id = ?')
                ->execute([$notificationId, $userId]);

            return;
        }

        $db->prepare('UPDATE comm_notifications SET is_read = 1, read_at = NOW() WHERE user_id = ? AND is_read = 0')
            ->execute([$userId]);
    }
}
