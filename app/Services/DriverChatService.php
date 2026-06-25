<?php

declare(strict_types=1);

namespace App\Services;

require_once __DIR__ . '/AdminSchema.php';
require_once __DIR__ . '/DriverSupportService.php';

/**
 * Driver ↔ dispatch chat — text and voice messages.
 */
final class DriverChatService
{
    private static bool $tablesReady = false;

    public static function hasTables(\PDO $db): bool
    {
        return admin_schema_has_table($db, 'driver_chat_threads')
            && admin_schema_has_table($db, 'driver_chat_messages');
    }

    public static function ensureTables(\PDO $db): void
    {
        if (self::$tablesReady) {
            return;
        }

        $migration = dirname(__DIR__, 2) . '/database/migrations/014_driver_chat.sql';
        if (is_readable($migration)) {
            $sql = file_get_contents($migration);
            if ($sql !== false) {
                foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
                    if ($statement === '' || str_starts_with($statement, '--')) {
                        continue;
                    }
                    try {
                        $db->exec($statement);
                    } catch (\PDOException) {
                        // ignore duplicate
                    }
                }
            }
        }

        admin_schema_forget_table_cache('driver_chat_threads');
        admin_schema_forget_table_cache('driver_chat_messages');

        self::$tablesReady = true;
    }

    /**
     * @return array{thread: array<string, mixed>, contact: array<string, string>}
     */
    public static function openDispatchThread(
        \PDO $db,
        int $driverId,
        string $driverName,
        ?int $agencyId,
        ?int $missionId,
        string $locale = 'fr'
    ): array {
        self::ensureTables($db);

        if (!self::hasTables($db)) {
            return [
                'thread' => [],
                'contact' => self::dispatchContact($db, $agencyId, $locale),
            ];
        }

        $agencyId = $agencyId && $agencyId > 0 ? $agencyId : null;
        $thread = self::findThread($db, $driverId, $agencyId);

        if ($thread === null) {
            $stmt = $db->prepare('
                INSERT INTO driver_chat_threads (driver_id, agency_id, mission_id, title, last_message_at)
                VALUES (?, ?, ?, ?, NOW())
            ');
            $title = $locale === 'en' ? 'Dispatch' : 'Répartition';
            $stmt->execute([$driverId, $agencyId, $missionId, $title]);
            $threadId = (int) $db->lastInsertId();

            $welcome = $locale === 'en'
                ? 'Hello! You can message dispatch here. Send text or hold the mic for a voice note.'
                : 'Bonjour ! Vous pouvez écrire à la répartition ici. Envoyez un texte ou maintenez le micro pour un message vocal.';

            self::insertMessage($db, $threadId, 0, 'system', $locale === 'en' ? 'ColisTrak' : 'ColisTrak', 'text', $welcome, null, null, null);
            $thread = self::fetchThreadById($db, $threadId, $driverId);
        } elseif ($missionId && empty($thread['mission_id'])) {
            $upd = $db->prepare('UPDATE driver_chat_threads SET mission_id = ? WHERE id = ? AND driver_id = ?');
            $upd->execute([$missionId, $thread['id'], $driverId]);
            $thread['mission_id'] = $missionId;
        }

        return [
            'thread' => $thread ?? [],
            'contact' => self::dispatchContact($db, $agencyId, $locale),
        ];
    }

    /**
     * @return array{
     *   thread: array<string, mixed>,
     *   contact: array<string, string>,
     *   stats: array<string, mixed>,
     *   messages: list<array<string, mixed>>,
     *   quick_replies: list<array<string, string>>
     * }
     */
    public static function buildPageBundle(
        \PDO $db,
        int $driverId,
        string $driverName,
        ?int $agencyId,
        ?int $missionId,
        string $locale,
        string $baseMediaUrl = ''
    ): array {
        self::ensureTables($db);

        $opened = self::openDispatchThread($db, $driverId, $driverName, $agencyId, $missionId, $locale);
        $threadId = (int) ($opened['thread']['id'] ?? 0);

        if ($threadId <= 0) {
            return [
                'thread' => [],
                'contact' => $opened['contact'],
                'stats' => self::emptyStats(),
                'messages' => [],
                'quick_replies' => self::quickReplies($locale),
            ];
        }

        $messages = self::listMessages($db, $threadId, $driverId, null, $baseMediaUrl, $locale);
        self::markRead($db, $threadId, $driverId);

        return [
            'thread' => $opened['thread'],
            'contact' => $opened['contact'],
            'stats' => self::threadStats($db, $threadId, $driverId),
            'messages' => $messages,
            'quick_replies' => self::quickReplies($locale),
        ];
    }

    /**
     * @return array{total: int, unread: int, today: int, voice: int, last_at: ?string, last_label: string}
     */
    public static function threadStats(\PDO $db, int $threadId, int $driverId): array
    {
        if (!self::verifyThreadAccess($db, $threadId, $driverId)) {
            return self::emptyStats();
        }

        $stmt = $db->prepare('
            SELECT COUNT(*) AS total,
                   COALESCE(SUM(CASE WHEN sender_role != \'driver\' AND is_read = 0 THEN 1 ELSE 0 END), 0) AS unread,
                   COALESCE(SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END), 0) AS today,
                   COALESCE(SUM(CASE WHEN message_type = \'voice\' THEN 1 ELSE 0 END), 0) AS voice,
                   MAX(created_at) AS last_at
            FROM driver_chat_messages
            WHERE thread_id = ?
        ');
        $stmt->execute([$threadId]);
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

    /**
     * @return list<array<string, mixed>>
     */
    public static function listMessages(
        \PDO $db,
        int $threadId,
        int $driverId,
        ?int $afterId = null,
        string $baseMediaUrl = '',
        string $locale = 'fr'
    ): array {
        if (!self::verifyThreadAccess($db, $threadId, $driverId)) {
            return [];
        }

        $sql = '
            SELECT id, thread_id, sender_id, sender_role, sender_name, message_type,
                   body, media_path, media_mime, media_duration_sec, is_read, created_at
            FROM driver_chat_messages
            WHERE thread_id = ?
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

        return array_map(static fn (array $row) => self::formatMessage($row, $driverId, $baseMediaUrl, $locale), $rows);
    }

    /**
     * @return array{success: bool, error?: string, message?: array<string, mixed>}
     */
    public static function sendText(
        \PDO $db,
        int $threadId,
        int $driverId,
        string $driverName,
        string $body,
        string $baseMediaUrl = '',
        string $locale = 'fr'
    ): array {
        self::ensureTables($db);
        $body = trim($body);

        if ($body === '') {
            return ['success' => false, 'error' => 'empty_message'];
        }

        if (!self::verifyThreadAccess($db, $threadId, $driverId)) {
            return ['success' => false, 'error' => 'thread_not_found'];
        }

        $messageId = self::insertMessage(
            $db,
            $threadId,
            $driverId,
            'driver',
            $driverName !== '' ? $driverName : 'Driver',
            'text',
            $body,
            null,
            null,
            null
        );

        self::touchThread($db, $threadId);
        $row = self::fetchMessageById($db, $messageId);

        return [
            'success' => true,
            'message' => $row ? self::formatMessage($row, $driverId, $baseMediaUrl, $locale) : null,
        ];
    }

    /**
     * @param array<string, mixed> $file $_FILES entry
     * @return array{success: bool, error?: string, message?: array<string, mixed>}
     */
    public static function sendVoice(
        \PDO $db,
        int $threadId,
        int $driverId,
        string $driverName,
        array $file,
        ?int $durationSec,
        string $baseMediaUrl = '',
        string $locale = 'fr'
    ): array {
        self::ensureTables($db);

        if (!self::verifyThreadAccess($db, $threadId, $driverId)) {
            return ['success' => false, 'error' => 'thread_not_found'];
        }

        $saved = self::saveVoiceFile($file, $driverId, $threadId);
        if (!$saved['success']) {
            return ['success' => false, 'error' => $saved['error'] ?? 'upload_failed'];
        }

        $messageId = self::insertMessage(
            $db,
            $threadId,
            $driverId,
            'driver',
            $driverName !== '' ? $driverName : 'Driver',
            'voice',
            null,
            $saved['path'],
            $saved['mime'],
            $durationSec
        );

        self::touchThread($db, $threadId);
        $row = self::fetchMessageById($db, $messageId);

        return [
            'success' => true,
            'message' => $row ? self::formatMessage($row, $driverId, $baseMediaUrl, $locale) : null,
        ];
    }

    /** @return array{total: int, unread: int, today: int, voice: int, last_at: ?string, last_label: string} */
    private static function emptyStats(): array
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

    /** @return list<array{text: string, icon: string}> */
    public static function quickReplies(string $locale): array
    {
        if ($locale === 'en') {
            return [
                ['text' => 'On my way', 'icon' => 'truck'],
                ['text' => 'Parcel delivered', 'icon' => 'circle-check'],
                ['text' => 'Need assistance', 'icon' => 'life-ring'],
                ['text' => 'Traffic delay', 'icon' => 'clock'],
            ];
        }

        return [
            ['text' => 'Je suis en route', 'icon' => 'truck'],
            ['text' => 'Colis livré', 'icon' => 'circle-check'],
            ['text' => 'Besoin d\'aide', 'icon' => 'life-ring'],
            ['text' => 'Retard circulation', 'icon' => 'clock'],
        ];
    }

    public static function markRead(\PDO $db, int $threadId, int $driverId): void
    {
        if (!self::verifyThreadAccess($db, $threadId, $driverId)) {
            return;
        }

        $stmt = $db->prepare("
            UPDATE driver_chat_messages
            SET is_read = 1
            WHERE thread_id = ?
              AND sender_role != 'driver'
              AND is_read = 0
        ");
        $stmt->execute([$threadId]);
    }

    /** @return array<string, mixed>|null */
    public static function getMessageForMedia(\PDO $db, int $messageId, int $driverId): ?array
    {
        $stmt = $db->prepare('
            SELECT m.id, m.media_path, m.media_mime, m.message_type, t.driver_id
            FROM driver_chat_messages m
            JOIN driver_chat_threads t ON t.id = m.thread_id
            WHERE m.id = ? AND t.driver_id = ?
            LIMIT 1
        ');
        $stmt->execute([$messageId, $driverId]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public static function absoluteMediaPath(string $relativePath): string
    {
        return dirname(__DIR__, 2) . '/' . ltrim(str_replace(['../', '..\\'], '', $relativePath), '/');
    }

    /**
     * @return array{name: string, phone: string, email: string, hours: string}
     */
    private static function dispatchContact(\PDO $db, ?int $agencyId, string $locale): array
    {
        return DriverSupportService::dispatchContact($db, $agencyId, $locale);
    }

    /** @return array<string, mixed>|null */
    private static function findThread(\PDO $db, int $driverId, ?int $agencyId): ?array
    {
        if ($agencyId !== null) {
            $stmt = $db->prepare('SELECT * FROM driver_chat_threads WHERE driver_id = ? AND agency_id = ? LIMIT 1');
            $stmt->execute([$driverId, $agencyId]);
        } else {
            $stmt = $db->prepare('SELECT * FROM driver_chat_threads WHERE driver_id = ? AND agency_id IS NULL LIMIT 1');
            $stmt->execute([$driverId]);
        }

        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /** @return array<string, mixed>|null */
    private static function fetchThreadById(\PDO $db, int $threadId, int $driverId): ?array
    {
        $stmt = $db->prepare('SELECT * FROM driver_chat_threads WHERE id = ? AND driver_id = ? LIMIT 1');
        $stmt->execute([$threadId, $driverId]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $row ? self::formatThread($row) : null;
    }

    /** @param array<string, mixed> $row */
    private static function formatThread(array $row): array
    {
        return [
            'id' => (int) ($row['id'] ?? 0),
            'title' => (string) ($row['title'] ?? 'Dispatch'),
            'status' => (string) ($row['status'] ?? 'open'),
            'mission_id' => isset($row['mission_id']) ? (int) $row['mission_id'] : null,
            'last_message_at' => $row['last_message_at'] ?? null,
        ];
    }

    private static function verifyThreadAccess(\PDO $db, int $threadId, int $driverId): bool
    {
        $stmt = $db->prepare('SELECT 1 FROM driver_chat_threads WHERE id = ? AND driver_id = ? LIMIT 1');
        $stmt->execute([$threadId, $driverId]);

        return (bool) $stmt->fetchColumn();
    }

    private static function insertMessage(
        \PDO $db,
        int $threadId,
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
            INSERT INTO driver_chat_messages
                (thread_id, sender_id, sender_role, sender_name, message_type, body, media_path, media_mime, media_duration_sec)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $threadId,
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

    private static function touchThread(\PDO $db, int $threadId): void
    {
        $db->prepare('UPDATE driver_chat_threads SET last_message_at = NOW() WHERE id = ?')->execute([$threadId]);
    }

    /** @return array<string, mixed>|null */
    private static function fetchMessageById(\PDO $db, int $messageId): ?array
    {
        $stmt = $db->prepare('SELECT * FROM driver_chat_messages WHERE id = ? LIMIT 1');
        $stmt->execute([$messageId]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private static function formatMessage(array $row, int $driverId, string $baseMediaUrl, string $locale = 'fr'): array
    {
        $role = (string) ($row['sender_role'] ?? 'driver');
        $type = (string) ($row['message_type'] ?? 'text');
        $messageId = (int) ($row['id'] ?? 0);
        $mediaUrl = null;
        $createdAt = (string) ($row['created_at'] ?? '');
        $ts = $createdAt !== '' ? strtotime($createdAt) : false;

        if ($type === 'voice' && !empty($row['media_path']) && $baseMediaUrl !== '') {
            $mediaUrl = $baseMediaUrl . (str_contains($baseMediaUrl, '?') ? '&' : '?') . 'action=chat_media&id=' . $messageId;
        }

        return [
            'id' => $messageId,
            'thread_id' => (int) ($row['thread_id'] ?? 0),
            'sender_role' => $role,
            'sender_name' => (string) ($row['sender_name'] ?? ''),
            'message_type' => $type,
            'body' => $row['body'] ?? null,
            'media_url' => $mediaUrl,
            'media_duration_sec' => isset($row['media_duration_sec']) ? (int) $row['media_duration_sec'] : null,
            'is_mine' => $role === 'driver' && (int) ($row['sender_id'] ?? 0) === $driverId,
            'is_system' => $role === 'system',
            'is_read' => (bool) ($row['is_read'] ?? false),
            'created_at' => $createdAt,
            'time_label' => self::timeLabel($createdAt),
            'date_key' => $ts !== false ? date('Y-m-d', $ts) : '',
            'date_label' => $ts !== false ? self::dateLabel($ts, $locale) : '',
            'relative_label' => $ts !== false ? self::relativeLabel($ts, $locale) : '',
        ];
    }

    private static function dateLabel(int $timestamp, string $locale): string
    {
        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $key = date('Y-m-d', $timestamp);

        if ($key === $today) {
            return $locale === 'en' ? 'Today' : 'Aujourd\'hui';
        }
        if ($key === $yesterday) {
            return $locale === 'en' ? 'Yesterday' : 'Hier';
        }

        return date($locale === 'en' ? 'M j, Y' : 'd/m/Y', $timestamp);
    }

    private static function relativeLabel(int $timestamp, string $locale): string
    {
        $diff = time() - $timestamp;
        if ($diff < 60) {
            return $locale === 'en' ? 'Just now' : 'À l\'instant';
        }
        $mins = (int) floor($diff / 60);
        if ($mins < 60) {
            return $locale === 'en' ? $mins . ' min ago' : 'Il y a ' . $mins . ' min';
        }
        $hours = (int) floor($mins / 60);
        if ($hours < 24) {
            return $locale === 'en' ? $hours . ' h ago' : 'Il y a ' . $hours . ' h';
        }

        return self::timeLabel(date('Y-m-d H:i:s', $timestamp));
    }

    private static function timeLabel(string $datetime): string
    {
        if ($datetime === '') {
            return '';
        }

        $ts = strtotime($datetime);
        if ($ts === false) {
            return $datetime;
        }

        return date('H:i', $ts);
    }

    /**
     * @param array<string, mixed> $file
     * @return array{success: bool, error?: string, path?: string, mime?: string}
     */
    private static function saveVoiceFile(array $file, int $driverId, int $threadId): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['success' => false, 'error' => 'upload_failed'];
        }

        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > 6_000_000) {
            return ['success' => false, 'error' => 'file_too_large'];
        }

        $mime = (string) ($file['type'] ?? 'audio/webm');
        $allowed = [
            'audio/webm' => 'webm',
            'audio/ogg' => 'ogg',
            'audio/mpeg' => 'mp3',
            'audio/mp4' => 'm4a',
            'video/webm' => 'webm',
        ];
        $ext = $allowed[$mime] ?? null;

        if ($ext === null) {
            $nameExt = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
            $ext = in_array($nameExt, ['webm', 'ogg', 'mp3', 'm4a'], true) ? $nameExt : null;
        }

        if ($ext === null) {
            return ['success' => false, 'error' => 'invalid_type'];
        }

        $baseDir = dirname(__DIR__, 2) . '/storage/uploads/chat_voice/' . $driverId . '/';
        if (!is_dir($baseDir) && !mkdir($baseDir, 0775, true) && !is_dir($baseDir)) {
            return ['success' => false, 'error' => 'upload_failed'];
        }

        $filename = 'thread' . $threadId . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $dest = $baseDir . $filename;

        if (!move_uploaded_file((string) ($file['tmp_name'] ?? ''), $dest)) {
            return ['success' => false, 'error' => 'upload_failed'];
        }

        return [
            'success' => true,
            'path' => 'storage/uploads/chat_voice/' . $driverId . '/' . $filename,
            'mime' => $mime,
        ];
    }
}
