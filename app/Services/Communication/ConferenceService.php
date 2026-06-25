<?php

declare(strict_types=1);

namespace App\Services\Communication;

require_once __DIR__ . '/CallService.php';
require_once __DIR__ . '/CommNotificationService.php';
require_once __DIR__ . '/LiveKitService.php';
require_once __DIR__ . '/../AdminSchema.php';

final class ConferenceService
{
    private static bool $ready = false;

    public static function ensureTables(\PDO $db): void
    {
        if (self::$ready) {
            return;
        }

        CallService::ensurePhase2($db);
        LiveKitService::ensurePhase5($db);
        $migration = dirname(__DIR__, 3) . '/database/migrations/019_comm_phase4.sql';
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
                    }
                }
            }
        }

        self::$ready = true;
    }

    /**
     * @return array{success: bool, error?: string, data?: array<string, mixed>}
     */
    public static function create(
        \PDO $db,
        int $hostId,
        string $title,
        string $callType = 'video',
        ?int $agencyId = null,
        int $maxParticipants = 6
    ): array {
        self::ensureTables($db);
        $uuid = self::uuid();
        $title = trim($title) !== '' ? trim($title) : 'Meeting';
        $callType = $callType === 'audio' ? 'audio' : 'video';
        $maxParticipants = max(2, min(12, $maxParticipants));
        $useLiveKit = LiveKitService::isEnabled($db);
        $sfu = $useLiveKit ? 'livekit' : 'mesh';
        $lkRoom = $useLiveKit ? LiveKitService::roomNameForConference($uuid) : null;

        $stmt = $db->prepare('
            INSERT INTO comm_conferences (uuid, host_id, agency_id, title, call_type, status, max_participants, started_at, sfu_provider, livekit_room)
            VALUES (?, ?, ?, ?, ?, \'active\', ?, NOW(), ?, ?)
        ');
        $stmt->execute([$uuid, $hostId, $agencyId, $title, $callType, $maxParticipants, $sfu, $lkRoom]);
        $id = (int) $db->lastInsertId();

        self::addParticipant($db, $id, $hostId, 'host');

        return ['success' => true, 'data' => self::fetchRoom($db, $id, $hostId)];
    }

    /**
     * @return array{success: bool, error?: string, data?: array<string, mixed>}
     */
    public static function join(\PDO $db, string $roomUuid, int $userId): array
    {
        self::ensureTables($db);
        $room = self::findByUuid($db, $roomUuid);
        if (!$room || ($room['status'] ?? '') !== 'active') {
            return ['success' => false, 'error' => 'room_not_found'];
        }

        $count = self::participantCount($db, (int) $room['id']);
        if ($count >= (int) $room['max_participants']) {
            return ['success' => false, 'error' => 'room_full'];
        }

        self::addParticipant($db, (int) $room['id'], $userId, 'participant');

        return ['success' => true, 'data' => self::fetchRoom($db, (int) $room['id'], $userId)];
    }

    /** @return array<string, mixed>|null */
    public static function getByUuid(\PDO $db, string $roomUuid, int $viewerId): ?array
    {
        self::ensureTables($db);
        $room = self::findByUuid($db, $roomUuid);
        if (!$room) {
            return null;
        }

        return self::fetchRoom($db, (int) $room['id'], $viewerId);
    }

    public static function leave(\PDO $db, string $roomUuid, int $userId): void
    {
        self::ensureTables($db);
        $room = self::findByUuid($db, $roomUuid);
        if (!$room) {
            return;
        }

        $db->prepare('
            UPDATE comm_conference_participants SET left_at = NOW()
            WHERE conference_id = ? AND user_id = ? AND left_at IS NULL
        ')->execute([(int) $room['id'], $userId]);

        if ((int) $room['host_id'] === $userId) {
            $db->prepare('UPDATE comm_conferences SET status = \'ended\', ended_at = NOW() WHERE id = ?')
                ->execute([(int) $room['id']]);
        }
    }

    /** @return array<string, mixed>|null */
    public static function fetchRoom(\PDO $db, int $conferenceId, int $viewerId): ?array
    {
        $stmt = $db->prepare('SELECT * FROM comm_conferences WHERE id = ? LIMIT 1');
        $stmt->execute([$conferenceId]);
        $room = $stmt->fetch(\PDO::FETCH_ASSOC);
        if (!$room) {
            return null;
        }

        return [
            'id' => (int) $room['id'],
            'uuid' => (string) $room['uuid'],
            'title' => (string) $room['title'],
            'call_type' => (string) $room['call_type'],
            'status' => (string) $room['status'],
            'host_id' => (int) $room['host_id'],
            'is_host' => (int) $room['host_id'] === $viewerId,
            'max_participants' => (int) $room['max_participants'],
            'sfu_provider' => (string) ($room['sfu_provider'] ?? 'mesh'),
            'livekit_room' => $room['livekit_room'] ?? null,
            'livekit' => LiveKitService::publicConfig($db),
            'participants' => self::listParticipants($db, $conferenceId),
        ];
    }

    /** @return list<array<string, mixed>> */
    public static function listActive(\PDO $db, ?int $agencyId, int $limit = 20): array
    {
        self::ensureTables($db);
        $sql = '
            SELECT c.*, u.first_name, u.last_name,
                   (SELECT COUNT(*) FROM comm_conference_participants p WHERE p.conference_id = c.id AND p.left_at IS NULL) AS participant_count
            FROM comm_conferences c
            JOIN users u ON u.id = c.host_id
            WHERE c.status = \'active\'
        ';
        $params = [];
        if ($agencyId) {
            $sql .= ' AND (c.agency_id = ? OR c.agency_id IS NULL)';
            $params[] = $agencyId;
        }
        $sql .= ' ORDER BY c.started_at DESC LIMIT ' . (int) $limit;
        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return array_map(static function (array $row): array {
            return [
                'id' => (int) $row['id'],
                'uuid' => (string) $row['uuid'],
                'title' => (string) $row['title'],
                'call_type' => (string) $row['call_type'],
                'host_name' => trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')),
                'participant_count' => (int) ($row['participant_count'] ?? 0),
                'started_at' => $row['started_at'] ?? null,
            ];
        }, $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: []);
    }

    /** @return list<array<string, mixed>> */
    private static function listParticipants(\PDO $db, int $conferenceId): array
    {
        $stmt = $db->prepare('
            SELECT p.user_id, p.role, p.mute_audio, p.mute_video, p.screen_sharing,
                   u.first_name, u.last_name
            FROM comm_conference_participants p
            JOIN users u ON u.id = p.user_id
            WHERE p.conference_id = ? AND p.left_at IS NULL
            ORDER BY p.role DESC, p.joined_at ASC
        ');
        $stmt->execute([$conferenceId]);

        return array_map(static function (array $row): array {
            return [
                'user_id' => (int) $row['user_id'],
                'name' => trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')),
                'role' => (string) $row['role'],
                'mute_audio' => (bool) $row['mute_audio'],
                'mute_video' => (bool) $row['mute_video'],
                'screen_sharing' => (bool) $row['screen_sharing'],
            ];
        }, $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: []);
    }

    /** @return array<string, mixed>|null */
    private static function findByUuid(\PDO $db, string $uuid): ?array
    {
        $stmt = $db->prepare('SELECT * FROM comm_conferences WHERE uuid = ? LIMIT 1');
        $stmt->execute([$uuid]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    private static function participantCount(\PDO $db, int $conferenceId): int
    {
        $stmt = $db->prepare('SELECT COUNT(*) FROM comm_conference_participants WHERE conference_id = ? AND left_at IS NULL');
        $stmt->execute([$conferenceId]);

        return (int) $stmt->fetchColumn();
    }

    private static function addParticipant(\PDO $db, int $conferenceId, int $userId, string $role): void
    {
        $db->prepare('
            INSERT INTO comm_conference_participants (conference_id, user_id, role, joined_at)
            VALUES (?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE left_at = NULL, joined_at = NOW(), role = VALUES(role)
        ')->execute([$conferenceId, $userId, $role]);
    }

    private static function uuid(): string
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
}
