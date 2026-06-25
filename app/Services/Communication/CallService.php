<?php

declare(strict_types=1);

namespace App\Services\Communication;

require_once __DIR__ . '/CommSchema.php';
require_once __DIR__ . '/CommPermission.php';
require_once __DIR__ . '/CommNotificationService.php';
require_once __DIR__ . '/RecordingService.php';
require_once __DIR__ . '/PushNotificationService.php';
require_once __DIR__ . '/../AdminSchema.php';

final class CallService
{
    private static bool $phase2Ready = false;

    public static function ensurePhase2(\PDO $db): void
    {
        if (self::$phase2Ready) {
            return;
        }

        CommSchema::ensureTables($db);
        $migration = dirname(__DIR__, 3) . '/database/migrations/017_comm_voip_support.sql';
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

        self::seedDefaultQueue($db);
        self::$phase2Ready = true;
    }

    /** @return array{iceServers: list<array<string, mixed>>, recording_enabled: bool} */
    public static function rtcConfig(\PDO $db): array
    {
        $settings = self::loadWebRtcSettings($db);
        $servers = [];

        $stunRaw = trim((string) ($settings['webrtc.stun_urls'] ?? ''));
        if ($stunRaw === '') {
            $stunRaw = 'stun:stun.l.google.com:19302,stun:stun1.l.google.com:19302';
        }
        foreach (array_filter(array_map('trim', explode(',', $stunRaw))) as $url) {
            $servers[] = ['urls' => $url];
        }

        $turnUrl = trim((string) ($settings['webrtc.turn_url'] ?? ''));
        if ($turnUrl !== '') {
            $entry = ['urls' => $turnUrl];
            $user = trim((string) ($settings['webrtc.turn_username'] ?? ''));
            $cred = trim((string) ($settings['webrtc.turn_credential'] ?? ''));
            if ($user !== '') {
                $entry['username'] = $user;
            }
            if ($cred !== '') {
                $entry['credential'] = $cred;
            }
            $servers[] = $entry;
        }

        return [
            'iceServers' => $servers,
            'recording_enabled' => RecordingService::isEnabled($db),
        ];
    }

    /**
     * @return array{success: bool, error?: string, data?: array<string, mixed>}
     */
    public static function initiate(
        \PDO $db,
        int $initiatorId,
        string $roleSlug,
        int $calleeId,
        string $callType = 'audio',
        ?int $threadId = null,
        ?string $contextType = null,
        ?int $contextId = null,
        ?int $agencyId = null
    ): array {
        self::ensurePhase2($db);

        if (!CommPermission::hasNamed($db, $initiatorId, $roleSlug, 'comm.call.initiate')) {
            return ['success' => false, 'error' => 'forbidden'];
        }

        if ($calleeId <= 0 || $calleeId === $initiatorId) {
            return ['success' => false, 'error' => 'invalid_callee'];
        }

        if (!self::userExists($db, $calleeId)) {
            return ['success' => false, 'error' => 'callee_not_found'];
        }

        $active = self::findActiveCallForUser($db, $initiatorId);
        if ($active) {
            return ['success' => false, 'error' => 'already_in_call', 'data' => $active];
        }

        $uuid = self::uuid();
        $callType = $callType === 'video' ? 'video' : 'audio';

        $stmt = $db->prepare('
            INSERT INTO comm_calls (uuid, call_type, thread_id, agency_id, initiator_id, callee_id, status, started_at)
            VALUES (?, ?, ?, ?, ?, ?, \'ringing\', NOW())
        ');
        $stmt->execute([$uuid, $callType, $threadId, $agencyId, $initiatorId, $calleeId]);

        $callId = (int) $db->lastInsertId();
        self::addParticipant($db, $callId, $initiatorId, 'caller');
        self::addParticipant($db, $callId, $calleeId, 'callee');
        self::logEvent($db, $callId, 'initiated', $initiatorId, ['callee_id' => $calleeId]);

        PushNotificationService::notifyIncomingCall(
            $db,
            $calleeId,
            $callId,
            $uuid,
            $initiatorId,
            $callType
        );

        $call = self::fetchCall($db, $callId, $initiatorId);

        return ['success' => true, 'data' => $call];
    }

    /**
     * @return array{success: bool, error?: string, data?: array<string, mixed>}
     */
    public static function answer(\PDO $db, int $callId, int $userId, string $roleSlug): array
    {
        self::ensurePhase2($db);
        $call = self::getCallRow($db, $callId);
        if (!$call) {
            return ['success' => false, 'error' => 'not_found'];
        }

        if ((int) ($call['callee_id'] ?? 0) !== $userId
            && !CommPermission::hasNamed($db, $userId, $roleSlug, 'comm.call.receive')) {
            return ['success' => false, 'error' => 'forbidden'];
        }

        if (($call['status'] ?? '') !== 'ringing') {
            return ['success' => false, 'error' => 'invalid_state'];
        }

        $db->prepare('UPDATE comm_calls SET status = \'active\', answered_at = NOW() WHERE id = ?')->execute([$callId]);
        self::logEvent($db, $callId, 'answered', $userId);
        PresenceService::heartbeat($db, $userId, 'busy');

        return ['success' => true, 'data' => self::fetchCall($db, $callId, $userId)];
    }

    /**
     * @return array{success: bool, error?: string, data?: array<string, mixed>}
     */
    public static function reject(\PDO $db, int $callId, int $userId): array
    {
        self::ensurePhase2($db);
        $call = self::getCallRow($db, $callId);
        if (!$call || !self::userInCall($call, $userId)) {
            return ['success' => false, 'error' => 'not_found'];
        }

        if (!in_array($call['status'], ['ringing', 'active'], true)) {
            return ['success' => false, 'error' => 'invalid_state'];
        }

        $status = ($call['status'] === 'ringing' && (int) $call['callee_id'] === $userId) ? 'rejected' : 'ended';
        self::finalizeCall($db, $callId, $status);
        self::logEvent($db, $callId, $status, $userId);

        return ['success' => true, 'data' => self::fetchCall($db, $callId, $userId)];
    }

    /**
     * @return array{success: bool, error?: string, data?: array<string, mixed>}
     */
    public static function end(\PDO $db, int $callId, int $userId): array
    {
        self::ensurePhase2($db);
        $call = self::getCallRow($db, $callId);
        if (!$call || !self::userInCall($call, $userId)) {
            return ['success' => false, 'error' => 'not_found'];
        }

        if (in_array($call['status'], ['ended', 'rejected', 'missed', 'failed', 'transferred'], true)) {
            return ['success' => true, 'data' => self::fetchCall($db, $callId, $userId)];
        }

        $status = 'ended';
        if ($call['status'] === 'ringing') {
            $status = ((int) $call['callee_id'] === $userId) ? 'rejected' : 'missed';
        }

        self::finalizeCall($db, $callId, $status);
        self::logEvent($db, $callId, 'ended', $userId);
        PresenceService::heartbeat($db, $userId, 'online');

        return ['success' => true, 'data' => self::fetchCall($db, $callId, $userId)];
    }

    /**
     * @return array{success: bool, error?: string}
     */
    public static function hold(\PDO $db, int $callId, int $userId, bool $hold): array
    {
        self::ensurePhase2($db);
        $call = self::getCallRow($db, $callId);
        if (!$call || !self::userInCall($call, $userId) || $call['status'] !== 'active') {
            return ['success' => false, 'error' => 'not_found'];
        }

        $db->prepare('UPDATE comm_calls SET status = ? WHERE id = ?')->execute([$hold ? 'hold' : 'active', $callId]);
        $db->prepare('UPDATE comm_call_participants SET hold = ? WHERE call_id = ? AND user_id = ?')
            ->execute([$hold ? 1 : 0, $callId, $userId]);
        self::logEvent($db, $callId, $hold ? 'hold' : 'unhold', $userId);

        return ['success' => true];
    }

    /**
     * @return array{success: bool, error?: string}
     */
    public static function setMute(\PDO $db, int $callId, int $userId, bool $muteAudio, ?bool $muteVideo = null): array
    {
        self::ensurePhase2($db);
        $call = self::getCallRow($db, $callId);
        if (!$call || !self::userInCall($call, $userId)) {
            return ['success' => false, 'error' => 'not_found'];
        }

        if ($muteVideo !== null) {
            $db->prepare('UPDATE comm_call_participants SET mute_audio = ?, mute_video = ? WHERE call_id = ? AND user_id = ?')
                ->execute([$muteAudio ? 1 : 0, $muteVideo ? 1 : 0, $callId, $userId]);
        } else {
            $db->prepare('UPDATE comm_call_participants SET mute_audio = ? WHERE call_id = ? AND user_id = ?')
                ->execute([$muteAudio ? 1 : 0, $callId, $userId]);
        }

        self::logEvent($db, $callId, $muteAudio ? 'mute' : 'unmute', $userId);

        return ['success' => true];
    }

    /**
     * @return array{success: bool, error?: string, data?: array<string, mixed>}
     */
    public static function transfer(\PDO $db, int $callId, int $userId, int $targetUserId): array
    {
        self::ensurePhase2($db);
        $call = self::getCallRow($db, $callId);
        if (!$call || !self::userInCall($call, $userId) || $call['status'] !== 'active') {
            return ['success' => false, 'error' => 'not_found'];
        }

        if (!self::userExists($db, $targetUserId)) {
            return ['success' => false, 'error' => 'target_not_found'];
        }

        $db->prepare('UPDATE comm_calls SET status = \'transferred\', callee_id = ? WHERE id = ?')
            ->execute([$targetUserId, $callId]);
        self::addParticipant($db, $callId, $targetUserId, 'callee');
        self::logEvent($db, $callId, 'transferred', $userId, ['target_user_id' => $targetUserId]);
        self::finalizeCall($db, $callId, 'transferred');

        $newCall = self::initiate(
            $db,
            $userId,
            'agent',
            $targetUserId,
            (string) $call['call_type'],
            isset($call['thread_id']) ? (int) $call['thread_id'] : null,
            $call['context_type'] ?? null,
            isset($call['context_id']) ? (int) $call['context_id'] : null,
            isset($call['agency_id']) ? (int) $call['agency_id'] : null
        );

        return $newCall;
    }

    /** @return array<string, mixed>|null */
    public static function findActiveCallForUser(\PDO $db, int $userId): ?array
    {
        self::ensurePhase2($db);
        $stmt = $db->prepare('
            SELECT * FROM comm_calls
            WHERE status IN (\'ringing\', \'active\', \'hold\')
              AND (initiator_id = ? OR callee_id = ?)
            ORDER BY id DESC LIMIT 1
        ');
        $stmt->execute([$userId, $userId]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $row ? self::fetchCall($db, (int) $row['id'], $userId) : null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function history(\PDO $db, int $userId, int $limit = 50): array
    {
        self::ensurePhase2($db);
        $stmt = $db->prepare('
            SELECT c.*,
                   ui.first_name AS initiator_first, ui.last_name AS initiator_last,
                   uc.first_name AS callee_first, uc.last_name AS callee_last
            FROM comm_calls c
            LEFT JOIN users ui ON ui.id = c.initiator_id
            LEFT JOIN users uc ON uc.id = c.callee_id
            WHERE c.initiator_id = ? OR c.callee_id = ?
            ORDER BY COALESCE(c.ended_at, c.started_at, c.created_at) DESC
            LIMIT ' . (int) $limit . '
        ');
        $stmt->execute([$userId, $userId]);
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];

        return array_map(static fn (array $row) => self::formatHistoryRow($row, $userId), $rows);
    }

    /** @return array<string, mixed>|null */
    public static function fetchCall(\PDO $db, int $callId, int $viewerId): ?array
    {
        $call = self::getCallRow($db, $callId);
        if (!$call) {
            return null;
        }

        $initiatorName = self::userName($db, (int) $call['initiator_id']);
        $calleeName = self::userName($db, (int) ($call['callee_id'] ?? 0));

        return [
            'id' => (int) $call['id'],
            'uuid' => (string) $call['uuid'],
            'call_type' => (string) $call['call_type'],
            'status' => (string) $call['status'],
            'thread_id' => isset($call['thread_id']) ? (int) $call['thread_id'] : null,
            'initiator_id' => (int) $call['initiator_id'],
            'callee_id' => isset($call['callee_id']) ? (int) $call['callee_id'] : null,
            'initiator_name' => $initiatorName,
            'callee_name' => $calleeName,
            'is_outgoing' => (int) $call['initiator_id'] === $viewerId,
            'peer_id' => (int) $call['initiator_id'] === $viewerId ? (int) ($call['callee_id'] ?? 0) : (int) $call['initiator_id'],
            'peer_name' => (int) $call['initiator_id'] === $viewerId ? $calleeName : $initiatorName,
            'started_at' => $call['started_at'] ?? null,
            'answered_at' => $call['answered_at'] ?? null,
            'ended_at' => $call['ended_at'] ?? null,
            'duration_sec' => isset($call['duration_sec']) ? (int) $call['duration_sec'] : null,
        ];
    }

    private static function finalizeCall(\PDO $db, int $callId, string $status): void
    {
        $call = self::getCallRow($db, $callId);
        if (!$call) {
            return;
        }

        $answeredAt = $call['answered_at'] ?? null;
        $duration = null;
        if ($answeredAt) {
            $duration = max(0, time() - strtotime((string) $answeredAt));
        }

        $db->prepare('
            UPDATE comm_calls SET status = ?, ended_at = NOW(), duration_sec = COALESCE(?, duration_sec)
            WHERE id = ?
        ')->execute([$status, $duration, $callId]);

        foreach ([(int) $call['initiator_id'], (int) ($call['callee_id'] ?? 0)] as $uid) {
            if ($uid > 0) {
                PresenceService::heartbeat($db, $uid, 'online');
            }
        }
    }

    /** @param array<string, mixed> $call */
    private static function userInCall(array $call, int $userId): bool
    {
        return $userId === (int) ($call['initiator_id'] ?? 0)
            || $userId === (int) ($call['callee_id'] ?? 0);
    }

    /** @return array<string, mixed>|null */
    private static function getCallRow(\PDO $db, int $callId): ?array
    {
        $stmt = $db->prepare('SELECT * FROM comm_calls WHERE id = ? LIMIT 1');
        $stmt->execute([$callId]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    private static function addParticipant(\PDO $db, int $callId, int $userId, string $role): void
    {
        $db->prepare('
            INSERT IGNORE INTO comm_call_participants (call_id, user_id, role, joined_at)
            VALUES (?, ?, ?, NOW())
        ')->execute([$callId, $userId, $role]);
    }

    /** @param array<string, mixed> $payload */
    private static function logEvent(\PDO $db, int $callId, string $type, ?int $actorId, array $payload = []): void
    {
        if (!admin_schema_has_table($db, 'comm_call_events')) {
            return;
        }

        $db->prepare('INSERT INTO comm_call_events (call_id, event_type, actor_id, payload) VALUES (?, ?, ?, ?)')
            ->execute([$callId, $type, $actorId, $payload ? json_encode($payload, JSON_THROW_ON_ERROR) : null]);
    }

    private static function userExists(\PDO $db, int $userId): bool
    {
        $stmt = $db->prepare('SELECT 1 FROM users WHERE id = ? AND status = \'active\' LIMIT 1');
        $stmt->execute([$userId]);

        return (bool) $stmt->fetchColumn();
    }

    private static function userName(\PDO $db, int $userId): string
    {
        if ($userId <= 0) {
            return '';
        }
        $stmt = $db->prepare('SELECT first_name, last_name FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $row ? trim($row['first_name'] . ' ' . $row['last_name']) : '';
    }

    /** @return array<string, string> */
    private static function loadWebRtcSettings(\PDO $db): array
    {
        $keys = ['webrtc.stun_urls', 'webrtc.turn_url', 'webrtc.turn_username', 'webrtc.turn_credential'];
        $out = array_fill_keys($keys, '');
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

    private static function seedDefaultQueue(\PDO $db): void
    {
        if (!admin_schema_has_table($db, 'comm_queues')) {
            return;
        }
        try {
            $count = (int) $db->query('SELECT COUNT(*) FROM comm_queues')->fetchColumn();
            if ($count === 0) {
                $db->exec("INSERT INTO comm_queues (name, agency_id, strategy) VALUES ('Support général', NULL, 'round_robin')");
            }
        } catch (\Throwable) {
        }
    }

    /** @param array<string, mixed> $row */
    private static function formatHistoryRow(array $row, int $viewerId): array
    {
        $isOut = (int) $row['initiator_id'] === $viewerId;
        $peerFirst = $isOut ? ($row['callee_first'] ?? '') : ($row['initiator_first'] ?? '');
        $peerLast = $isOut ? ($row['callee_last'] ?? '') : ($row['initiator_last'] ?? '');

        return [
            'id' => (int) $row['id'],
            'uuid' => (string) $row['uuid'],
            'call_type' => (string) $row['call_type'],
            'status' => (string) $row['status'],
            'direction' => $isOut ? 'outgoing' : 'incoming',
            'peer_name' => trim($peerFirst . ' ' . $peerLast),
            'duration_sec' => isset($row['duration_sec']) ? (int) $row['duration_sec'] : null,
            'started_at' => $row['started_at'] ?? $row['created_at'] ?? null,
            'ended_at' => $row['ended_at'] ?? null,
        ];
    }

    private static function uuid(): string
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
}
