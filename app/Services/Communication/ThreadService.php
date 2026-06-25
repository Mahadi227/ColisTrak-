<?php

declare(strict_types=1);

namespace App\Services\Communication;

require_once __DIR__ . '/CommSchema.php';
require_once __DIR__ . '/CommPermission.php';
require_once __DIR__ . '/../DriverSupportService.php';

final class ThreadService
{
    /**
     * @return list<array<string, mixed>>
     */
    public static function listForUser(
        \PDO $db,
        int $userId,
        string $roleSlug,
        ?int $agencyId,
        string $locale = 'fr',
        int $limit = 50
    ): array {
        CommSchema::ensureTables($db);

        if (!CommSchema::hasTables($db)) {
            return [];
        }

        $canViewAll = CommPermission::canViewAllThreads($db, $userId, $roleSlug);
        $isDriver = CommPermission::isDriverRole($roleSlug);

        if ($canViewAll && !$isDriver) {
            $sql = '
                SELECT t.*,
                       (SELECT body FROM comm_messages m WHERE m.thread_id = t.id ORDER BY m.id DESC LIMIT 1) AS last_preview,
                       (SELECT TRIM(CONCAT(u2.first_name, \' \', u2.last_name))
                        FROM comm_thread_participants p2
                        JOIN users u2 ON u2.id = p2.participant_id
                        WHERE p2.thread_id = t.id AND p2.role_in_thread = \'driver\' LIMIT 1) AS driver_name,
                       (SELECT COUNT(*) FROM comm_messages m
                        WHERE m.thread_id = t.id
                          AND m.id > COALESCE(
                              (SELECT last_read_message_id FROM comm_thread_participants
                               WHERE thread_id = t.id AND participant_type = \'user\' AND participant_id = ? LIMIT 1), 0)
                          AND NOT (m.sender_type = \'user\' AND m.sender_id = ?)) AS unread_count
                FROM comm_threads t
            ';
            $params = [$userId, $userId];

            if ($agencyId && !in_array($roleSlug, ['super_admin', 'admin'], true)) {
                $sql .= ' WHERE t.agency_id = ? OR t.agency_id IS NULL';
                $params[] = $agencyId;
            }

            $sql .= ' ORDER BY COALESCE(t.last_message_at, t.created_at) DESC LIMIT ' . (int) $limit;
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
        } else {
            $stmt = $db->prepare('
                SELECT t.*,
                       (SELECT body FROM comm_messages m WHERE m.thread_id = t.id ORDER BY m.id DESC LIMIT 1) AS last_preview,
                       (SELECT COUNT(*) FROM comm_messages m
                        WHERE m.thread_id = t.id
                          AND m.id > COALESCE(p.last_read_message_id, 0)
                          AND NOT (m.sender_type = \'user\' AND m.sender_id = ?)) AS unread_count
                FROM comm_threads t
                INNER JOIN comm_thread_participants p ON p.thread_id = t.id
                WHERE p.participant_type = \'user\' AND p.participant_id = ? AND p.left_at IS NULL
                ORDER BY COALESCE(t.last_message_at, t.created_at) DESC
                LIMIT ' . (int) $limit . '
            ');
            $stmt->execute([$userId, $userId]);
        }

        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];

        return array_map(static fn (array $row) => self::formatThreadSummary($row, $locale), $rows);
    }

    /**
     * @return array{thread: array<string, mixed>, contact: array<string, string>}
     */
    public static function ensureDriverDispatchThread(
        \PDO $db,
        int $driverId,
        string $driverName,
        ?int $agencyId,
        ?int $missionId,
        string $locale = 'fr'
    ): array {
        CommSchema::ensureTables($db);

        $contact = \DriverSupportService::dispatchContact($db, $agencyId, $locale);

        if (!CommSchema::hasTables($db)) {
            return ['thread' => [], 'contact' => $contact];
        }

        $agencyId = $agencyId && $agencyId > 0 ? $agencyId : null;
        $thread = self::findDriverDispatchThread($db, $driverId, $agencyId);

        if ($thread === null) {
            $uuid = self::uuid();
            $title = $locale === 'en' ? 'Dispatch' : 'Répartition';
            $stmt = $db->prepare('
                INSERT INTO comm_threads (uuid, thread_type, subject, agency_id, context_type, context_id, created_by, last_message_at)
                VALUES (?, \'dispatch\', ?, ?, \'mission\', ?, ?, NOW())
            ');
            $stmt->execute([$uuid, $title, $agencyId, $missionId, $driverId]);
            $threadId = (int) $db->lastInsertId();

            self::addParticipant($db, $threadId, 'user', $driverId, 'driver');
            self::addParticipant($db, $threadId, 'system', 0, 'dispatch');

            $welcome = $locale === 'en'
                ? 'Hello! You can message dispatch here. Send text or hold the mic for a voice note.'
                : 'Bonjour ! Vous pouvez écrire à la répartition ici. Envoyez un texte ou maintenez le micro pour un message vocal.';

            MessageService::insertSystemMessage($db, $threadId, $welcome);
            $thread = self::fetchThreadById($db, $threadId);
        } elseif ($missionId && empty($thread['context_id'])) {
            $db->prepare('UPDATE comm_threads SET context_id = ?, context_type = \'mission\' WHERE id = ?')
                ->execute([$missionId, $thread['id']]);
            $thread['context_id'] = $missionId;
        }

        return [
            'thread' => self::formatThreadForDriver($thread ?? [], $driverId),
            'contact' => $contact,
        ];
    }

    public static function verifyAccess(\PDO $db, int $threadId, int $userId, string $roleSlug): bool
    {
        if ($threadId <= 0) {
            return false;
        }

        if (CommPermission::canViewAllThreads($db, $userId, $roleSlug)) {
            $stmt = $db->prepare('SELECT id FROM comm_threads WHERE id = ? LIMIT 1');
            $stmt->execute([$threadId]);

            return (bool) $stmt->fetchColumn();
        }

        $stmt = $db->prepare('
            SELECT 1 FROM comm_thread_participants
            WHERE thread_id = ? AND participant_type = \'user\' AND participant_id = ? AND left_at IS NULL
            LIMIT 1
        ');
        $stmt->execute([$threadId, $userId]);

        return (bool) $stmt->fetchColumn();
    }

    public static function touchThread(\PDO $db, int $threadId): void
    {
        $db->prepare('UPDATE comm_threads SET last_message_at = NOW() WHERE id = ?')->execute([$threadId]);
    }

    /** @return array<string, mixed>|null */
    public static function fetchThreadById(\PDO $db, int $threadId): ?array
    {
        $stmt = $db->prepare('SELECT * FROM comm_threads WHERE id = ? LIMIT 1');
        $stmt->execute([$threadId]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public static function linkLegacyDriverThread(\PDO $db, int $commThreadId, int $legacyThreadId): void
    {
        $db->prepare('UPDATE comm_threads SET legacy_driver_thread_id = ? WHERE id = ? AND legacy_driver_thread_id IS NULL')
            ->execute([$legacyThreadId, $commThreadId]);
    }

    /** @return array<string, mixed>|null */
    private static function findDriverDispatchThread(\PDO $db, int $driverId, ?int $agencyId): ?array
    {
        $stmt = $db->prepare('
            SELECT t.*
            FROM comm_threads t
            INNER JOIN comm_thread_participants p ON p.thread_id = t.id
            WHERE t.thread_type = \'dispatch\'
              AND p.participant_type = \'user\'
              AND p.participant_id = ?
              AND (t.agency_id <=> ?)
            ORDER BY t.id DESC
            LIMIT 1
        ');
        $stmt->execute([$driverId, $agencyId]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    private static function addParticipant(
        \PDO $db,
        int $threadId,
        string $type,
        int $participantId,
        string $role
    ): void {
        $stmt = $db->prepare('
            INSERT IGNORE INTO comm_thread_participants (thread_id, participant_type, participant_id, role_in_thread)
            VALUES (?, ?, ?, ?)
        ');
        $stmt->execute([$threadId, $type, $participantId, $role]);
    }

    /** @param array<string, mixed> $row */
    private static function formatThreadSummary(array $row, string $locale): array
    {
        $subject = (string) $row['subject'];
        if (($row['thread_type'] ?? '') === 'dispatch') {
            $driverName = trim((string) ($row['driver_name'] ?? ''));
            if ($driverName !== '') {
                $subject = $driverName;
            }
        }

        return [
            'id' => (int) $row['id'],
            'uuid' => (string) $row['uuid'],
            'thread_type' => (string) $row['thread_type'],
            'subject' => $subject,
            'agency_id' => isset($row['agency_id']) ? (int) $row['agency_id'] : null,
            'status' => (string) $row['status'],
            'last_message_at' => $row['last_message_at'] ?? null,
            'last_preview' => self::previewText((string) ($row['last_preview'] ?? '')),
            'unread_count' => (int) ($row['unread_count'] ?? 0),
            'context_type' => $row['context_type'] ?? null,
            'context_id' => isset($row['context_id']) ? (int) $row['context_id'] : null,
        ];
    }

    /** @param array<string, mixed> $row */
    private static function formatThreadForDriver(array $row, int $driverId): array
    {
        if ($row === []) {
            return [];
        }

        return [
            'id' => (int) $row['id'],
            'uuid' => (string) $row['uuid'],
            'driver_id' => $driverId,
            'agency_id' => isset($row['agency_id']) ? (int) $row['agency_id'] : null,
            'mission_id' => ($row['context_type'] ?? '') === 'mission' ? (int) ($row['context_id'] ?? 0) : null,
            'title' => (string) $row['subject'],
            'status' => (string) $row['status'],
            'last_message_at' => $row['last_message_at'] ?? null,
        ];
    }

    private static function previewText(string $text): string
    {
        $text = trim(preg_replace('/\s+/', ' ', $text) ?? '');

        return mb_strlen($text) > 80 ? mb_substr($text, 0, 77) . '…' : $text;
    }

    public static function previewTextPublic(string $text): string
    {
        return self::previewText($text);
    }

    private static function uuid(): string
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
}
