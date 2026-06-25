<?php

declare(strict_types=1);

namespace App\Services\Communication;

require_once __DIR__ . '/CommNotificationService.php';
require_once __DIR__ . '/ConferenceService.php';
require_once __DIR__ . '/../AdminSchema.php';

final class PushNotificationService
{
    public static function ensureTables(\PDO $db): void
    {
        ConferenceService::ensureTables($db);
    }

    /**
     * @return array{success: bool, error?: string}
     */
    public static function registerDevice(
        \PDO $db,
        int $userId,
        string $token,
        string $platform = 'web',
        ?string $label = null
    ): array {
        self::ensureTables($db);
        $token = trim($token);
        if ($token === '' || !admin_schema_has_table($db, 'user_push_devices')) {
            return ['success' => false, 'error' => 'invalid_token'];
        }

        $platform = in_array($platform, ['web', 'android', 'ios', 'fcm'], true) ? $platform : 'web';

        $db->prepare('
            INSERT INTO user_push_devices (user_id, platform, token, device_label, is_active, last_used_at)
            VALUES (?, ?, ?, ?, 1, NOW())
            ON DUPLICATE KEY UPDATE user_id = VALUES(user_id), platform = VALUES(platform),
                device_label = VALUES(device_label), is_active = 1, last_used_at = NOW()
        ')->execute([$userId, $platform, $token, $label]);

        return ['success' => true];
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function sendToUser(\PDO $db, int $userId, string $title, string $body, array $payload = []): int
    {
        self::ensureTables($db);
        $sent = 0;

        CommNotificationService::notifyUser($db, $userId, self::mapEventType($payload), $payload);

        if (!admin_schema_has_table($db, 'notification_queue')) {
            return $sent;
        }

        $tokens = self::tokensForUser($db, $userId);
        foreach ($tokens as $token) {
            self::enqueuePush($db, $token, $title, $body, $payload);
            $sent++;
        }

        return $sent;
    }

    public static function notifyIncomingCall(
        \PDO $db,
        int $calleeId,
        int $callId,
        string $callUuid,
        int $initiatorId,
        string $callType
    ): void {
        self::sendToUser($db, $calleeId, 'Incoming call', 'ColisTrak call center', [
            'event' => 'incoming_call',
            'call_id' => $callId,
            'call_uuid' => $callUuid,
            'initiator_id' => $initiatorId,
            'call_type' => $callType,
        ]);
    }

    public static function notifyConferenceInvite(
        \PDO $db,
        int $conferenceId,
        string $roomUuid,
        string $title,
        int $excludeUserId
    ): void {
        if (!admin_schema_has_table($db, 'comm_conference_participants')) {
            return;
        }

        $stmt = $db->prepare('
            SELECT user_id FROM comm_conference_participants
            WHERE conference_id = ? AND user_id != ? AND left_at IS NULL
        ');
        $stmt->execute([$conferenceId, $excludeUserId]);
        foreach ($stmt->fetchAll(\PDO::FETCH_COLUMN) ?: [] as $uid) {
            self::sendToUser($db, (int) $uid, 'Meeting invite', $title, [
                'event' => 'conference_invite',
                'room_uuid' => $roomUuid,
                'conference_id' => $conferenceId,
            ]);
        }
    }

    /** Process pending push queue (call from cron). */
    public static function processQueue(\PDO $db, int $limit = 50): int
    {
        if (!admin_schema_has_table($db, 'notification_queue')) {
            return 0;
        }

        $settings = self::loadFcmSettings($db);
        $stmt = $db->prepare('
            SELECT id, recipient, subject, body, payload
            FROM notification_queue
            WHERE channel = \'push\' AND status = \'pending\'
            ORDER BY id ASC LIMIT ' . (int) $limit . '
        ');
        $stmt->execute();
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        $processed = 0;

        foreach ($rows as $row) {
            $ok = self::dispatchFcm(
                (string) $row['recipient'],
                (string) ($row['subject'] ?? 'ColisTrak'),
                (string) $row['body'],
                $row['payload'] ? json_decode((string) $row['payload'], true) : [],
                $settings
            );
            $db->prepare('UPDATE notification_queue SET status = ? WHERE id = ?')
                ->execute([$ok ? 'sent' : 'failed', (int) $row['id']]);
            if ($ok) {
                $processed++;
            }
        }

        return $processed;
    }

    /** @return list<string> */
    private static function tokensForUser(\PDO $db, int $userId): array
    {
        if (!admin_schema_has_table($db, 'user_push_devices')) {
            return [];
        }
        $stmt = $db->prepare('SELECT token FROM user_push_devices WHERE user_id = ? AND is_active = 1');
        $stmt->execute([$userId]);

        return array_map('strval', $stmt->fetchAll(\PDO::FETCH_COLUMN) ?: []);
    }

    /** @param array<string, mixed> $payload */
    private static function enqueuePush(\PDO $db, string $token, string $title, string $body, array $payload): void
    {
        $stmt = $db->prepare('
            INSERT INTO notification_queue (channel, recipient, subject, body, payload, status)
            VALUES (\'push\', ?, ?, ?, ?, \'pending\')
        ');
        $stmt->execute([
            $token,
            $title,
            $body,
            json_encode($payload, JSON_UNESCAPED_UNICODE),
        ]);
    }

    /** @param array<string, mixed> $payload */
    private static function dispatchFcm(
        string $token,
        string $title,
        string $body,
        array $payload,
        array $settings
    ): bool {
        $settings = self::loadFcmSettings($db);
        if (($settings['push.enabled'] ?? '0') !== '1') {
            return false;
        }

        $serverKey = trim((string) ($settings['push.fcm_server_key'] ?? ''));
        if ($serverKey === '') {
            return false;
        }

        $data = [
            'to' => $token,
            'notification' => ['title' => $title, 'body' => $body],
            'data' => $payload,
        ];

        $ch = curl_init('https://fcm.googleapis.com/fcm/send');
        if ($ch === false) {
            return false;
        }

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: key=' . $serverKey,
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => json_encode($data, JSON_UNESCAPED_UNICODE),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
        ]);

        $response = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false || $code < 200 || $code >= 300) {
            return false;
        }

        $json = json_decode((string) $response, true);

        return is_array($json) && (($json['success'] ?? 0) >= 1 || ($json['message_id'] ?? null) !== null);
    }

    /** @param array<string, mixed> $payload */
    private static function mapEventType(array $payload): string
    {
        $event = (string) ($payload['event'] ?? 'mention');

        return match ($event) {
            'incoming_call' => 'incoming_call',
            'conference_invite' => 'video_invite',
            'missed_call' => 'missed_call',
            default => 'mention',
        };
    }

    /** @return array<string, string> */
    private static function loadFcmSettings(\PDO $db): array
    {
        $keys = ['push.fcm_server_key', 'push.enabled'];
        $out = ['push.fcm_server_key' => '', 'push.enabled' => '0'];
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
