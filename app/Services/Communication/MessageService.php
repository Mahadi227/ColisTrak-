<?php

declare(strict_types=1);

namespace App\Services\Communication;

require_once __DIR__ . '/CommSchema.php';
require_once __DIR__ . '/ThreadService.php';
require_once __DIR__ . '/MediaService.php';

final class MessageService
{
    /**
     * @return list<array<string, mixed>>
     */
    public static function listMessages(
        \PDO $db,
        int $threadId,
        int $userId,
        string $roleSlug,
        ?int $afterId,
        string $mediaBaseUrl,
        string $locale = 'fr'
    ): array {
        if (!ThreadService::verifyAccess($db, $threadId, $userId, $roleSlug)) {
            return [];
        }

        $sql = '
            SELECT id, thread_id, sender_type, sender_id, sender_role, sender_name,
                   message_type, body, media_path, media_mime, media_duration_sec, created_at
            FROM comm_messages
            WHERE thread_id = ? AND deleted_at IS NULL
        ';
        $params = [$threadId];

        if ($afterId !== null && $afterId > 0) {
            $sql .= ' AND id > ?';
            $params[] = $afterId;
        }

        $sql .= ' ORDER BY id ASC LIMIT 200';

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];

        return array_map(
            static fn (array $row) => self::formatMessage($row, $userId, $mediaBaseUrl, $locale),
            $rows
        );
    }

    /**
     * @return array{success: bool, error?: string, message?: array<string, mixed>}
     */
    public static function sendText(
        \PDO $db,
        int $threadId,
        int $userId,
        string $roleSlug,
        string $senderName,
        string $body,
        string $mediaBaseUrl = '',
        string $locale = 'fr'
    ): array {
        CommSchema::ensureTables($db);
        $body = trim($body);

        if ($body === '') {
            return ['success' => false, 'error' => 'empty_message'];
        }

        if (!ThreadService::verifyAccess($db, $threadId, $userId, $roleSlug)) {
            return ['success' => false, 'error' => 'thread_not_found'];
        }

        $senderRole = CommPermission::isDriverRole($roleSlug) ? 'driver' : 'dispatch';
        $messageId = self::insertMessage(
            $db,
            $threadId,
            'user',
            $userId,
            $senderRole,
            $senderName !== '' ? $senderName : 'User',
            'text',
            $body,
            null,
            null,
            null
        );

        ThreadService::touchThread($db, $threadId);
        CommNotificationService::notifyThreadParticipants($db, $threadId, $userId, 'new_message', $messageId);

        $row = self::fetchMessageById($db, $messageId);

        return [
            'success' => true,
            'message' => $row ? self::formatMessage($row, $userId, $mediaBaseUrl, $locale) : null,
        ];
    }

    /**
     * @param array<string, mixed> $file
     * @return array{success: bool, error?: string, message?: array<string, mixed>}
     */
    public static function sendVoice(
        \PDO $db,
        int $threadId,
        int $userId,
        string $roleSlug,
        string $senderName,
        array $file,
        ?int $durationSec,
        string $mediaBaseUrl = '',
        string $locale = 'fr'
    ): array {
        CommSchema::ensureTables($db);

        if (!ThreadService::verifyAccess($db, $threadId, $userId, $roleSlug)) {
            return ['success' => false, 'error' => 'thread_not_found'];
        }

        $saved = MediaService::saveVoiceUpload($file, $userId, $threadId);
        if (!$saved['success']) {
            return ['success' => false, 'error' => $saved['error'] ?? 'upload_failed'];
        }

        $senderRole = CommPermission::isDriverRole($roleSlug) ? 'driver' : 'dispatch';
        $messageId = self::insertMessage(
            $db,
            $threadId,
            'user',
            $userId,
            $senderRole,
            $senderName !== '' ? $senderName : 'User',
            'voice',
            null,
            $saved['path'],
            $saved['mime'],
            $durationSec
        );

        ThreadService::touchThread($db, $threadId);
        CommNotificationService::notifyThreadParticipants($db, $threadId, $userId, 'voice_note', $messageId);

        $row = self::fetchMessageById($db, $messageId);

        return [
            'success' => true,
            'message' => $row ? self::formatMessage($row, $userId, $mediaBaseUrl, $locale) : null,
        ];
    }

    public static function markRead(\PDO $db, int $threadId, int $userId, string $roleSlug): void
    {
        if (!ThreadService::verifyAccess($db, $threadId, $userId, $roleSlug)) {
            return;
        }

        $stmt = $db->prepare('SELECT MAX(id) FROM comm_messages WHERE thread_id = ?');
        $stmt->execute([$threadId]);
        $lastId = (int) ($stmt->fetchColumn() ?: 0);

        if ($lastId <= 0) {
            return;
        }

        $role = CommPermission::isDriverRole($roleSlug) ? 'driver' : 'dispatch';
        $db->prepare('
            INSERT INTO comm_thread_participants (thread_id, participant_type, participant_id, role_in_thread, last_read_message_id)
            VALUES (?, \'user\', ?, ?, ?)
            ON DUPLICATE KEY UPDATE last_read_message_id = GREATEST(COALESCE(last_read_message_id, 0), VALUES(last_read_message_id))
        ')->execute([$threadId, $userId, $role, $lastId]);
    }

    /**
     * @return array{total: int, unread: int, today: int, voice: int, last_at: ?string, last_label: string}
     */
    public static function threadStats(\PDO $db, int $threadId, int $userId, string $roleSlug): array
    {
        if (!ThreadService::verifyAccess($db, $threadId, $userId, $roleSlug)) {
            return self::emptyStats();
        }

        $readStmt = $db->prepare('
            SELECT last_read_message_id FROM comm_thread_participants
            WHERE thread_id = ? AND participant_type = \'user\' AND participant_id = ?
            LIMIT 1
        ');
        $readStmt->execute([$threadId, $userId]);
        $lastRead = (int) ($readStmt->fetchColumn() ?: 0);

        $stmt = $db->prepare('
            SELECT COUNT(*) AS total,
                   COALESCE(SUM(CASE WHEN id > ? AND NOT (sender_type = \'user\' AND sender_id = ?) THEN 1 ELSE 0 END), 0) AS unread,
                   COALESCE(SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END), 0) AS today,
                   COALESCE(SUM(CASE WHEN message_type = \'voice\' THEN 1 ELSE 0 END), 0) AS voice,
                   MAX(created_at) AS last_at
            FROM comm_messages
            WHERE thread_id = ? AND deleted_at IS NULL
        ');
        $stmt->execute([$lastRead, $userId, $threadId]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC) ?: [];
        $lastAt = $row['last_at'] ?? null;

        return [
            'total' => (int) ($row['total'] ?? 0),
            'unread' => (int) ($row['unread'] ?? 0),
            'today' => (int) ($row['today'] ?? 0),
            'voice' => (int) ($row['voice'] ?? 0),
            'last_at' => $lastAt ? (string) $lastAt : null,
            'last_label' => $lastAt ? self::timeLabel((string) $lastAt) : '',
        ];
    }

    public static function insertSystemMessage(\PDO $db, int $threadId, string $body): int
    {
        return self::insertMessage(
            $db,
            $threadId,
            'system',
            0,
            'system',
            'ColisTrak',
            'system',
            $body,
            null,
            null,
            null
        );
    }

    /** @return array<string, mixed>|null */
    public static function getMessageForMedia(\PDO $db, int $messageId, int $userId, string $roleSlug): ?array
    {
        $stmt = $db->prepare('
            SELECT m.id, m.thread_id, m.media_path, m.media_mime, m.message_type
            FROM comm_messages m
            WHERE m.id = ? AND m.message_type IN (\'voice\', \'file\') AND m.deleted_at IS NULL
            LIMIT 1
        ');
        $stmt->execute([$messageId]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }

        if (!ThreadService::verifyAccess($db, (int) $row['thread_id'], $userId, $roleSlug)) {
            return null;
        }

        return $row;
    }

    /** @return array<string, mixed>|null */
    public static function fetchMessageById(\PDO $db, int $messageId): ?array
    {
        $stmt = $db->prepare('SELECT * FROM comm_messages WHERE id = ? LIMIT 1');
        $stmt->execute([$messageId]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public static function insertMessage(
        \PDO $db,
        int $threadId,
        string $senderType,
        int $senderId,
        string $senderRole,
        string $senderName,
        string $messageType,
        ?string $body,
        ?string $mediaPath,
        ?string $mediaMime,
        ?int $durationSec
    ): int {
        $stmt = $db->prepare('
            INSERT INTO comm_messages
                (thread_id, sender_type, sender_id, sender_role, sender_name, message_type, body, media_path, media_mime, media_duration_sec)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $threadId,
            $senderType,
            $senderId,
            $senderRole,
            $senderName,
            $messageType,
            $body,
            $mediaPath,
            $mediaMime,
            $durationSec,
        ]);

        return (int) $db->lastInsertId();
    }

    /** @param array<string, mixed> $row */
    public static function formatMessage(array $row, int $viewerId, string $baseMediaUrl, string $locale): array
    {
        $senderRole = (string) ($row['sender_role'] ?? '');
        $isMine = ($row['sender_type'] ?? '') === 'user' && (int) ($row['sender_id'] ?? 0) === $viewerId;
        $type = (string) ($row['message_type'] ?? 'text');

        $mediaUrl = null;
        if (in_array($type, ['voice', 'file'], true) && !empty($row['media_path'])) {
            $mediaUrl = MediaService::mediaUrl($baseMediaUrl, (int) $row['id']);
        }

        return [
            'id' => (int) $row['id'],
            'thread_id' => (int) $row['thread_id'],
            'sender_id' => (int) ($row['sender_id'] ?? 0),
            'sender_role' => $senderRole,
            'sender_name' => (string) ($row['sender_name'] ?? ''),
            'message_type' => $type,
            'body' => $row['body'] ?? null,
            'media_url' => $mediaUrl,
            'media_mime' => $row['media_mime'] ?? null,
            'media_duration_sec' => isset($row['media_duration_sec']) ? (int) $row['media_duration_sec'] : null,
            'is_mine' => $isMine,
            'is_read' => true,
            'created_at' => (string) ($row['created_at'] ?? ''),
            'time_label' => self::timeLabel((string) ($row['created_at'] ?? '')),
            'date_label' => self::dateLabel((string) ($row['created_at'] ?? ''), $locale),
        ];
    }

    /** @return array{total: int, unread: int, today: int, voice: int, last_at: ?string, last_label: string} */
    public static function emptyStats(): array
    {
        return [
            'total' => 0,
            'unread' => 0,
            'today' => 0,
            'voice' => 0,
            'last_at' => null,
            'last_label' => '',
        ];
    }

    private static function timeLabel(string $datetime): string
    {
        if ($datetime === '') {
            return '';
        }

        return date('H:i', strtotime($datetime));
    }

    private static function dateLabel(string $datetime, string $locale): string
    {
        if ($datetime === '') {
            return '';
        }

        $ts = strtotime($datetime);
        $today = strtotime('today');
        $yesterday = strtotime('yesterday');

        if ($ts >= $today) {
            return $locale === 'en' ? 'Today' : 'Aujourd\'hui';
        }
        if ($ts >= $yesterday) {
            return $locale === 'en' ? 'Yesterday' : 'Hier';
        }

        return date('d/m/Y', $ts);
    }
}
