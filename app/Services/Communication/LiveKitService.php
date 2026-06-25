<?php

declare(strict_types=1);

namespace App\Services\Communication;

require_once __DIR__ . '/../AdminSchema.php';

/**
 * LiveKit SFU access tokens (HS256 JWT, no external SDK).
 */
final class LiveKitService
{
    private static bool $ready = false;

    public static function ensurePhase5(\PDO $db): void
    {
        if (self::$ready) {
            return;
        }

        ConferenceService::ensureTables($db);
        $migration = dirname(__DIR__, 3) . '/database/migrations/020_comm_phase5.sql';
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

    public static function isEnabled(\PDO $db): bool
    {
        $cfg = self::loadSettings($db);

        return ($cfg['livekit.enabled'] ?? '0') === '1'
            && trim((string) ($cfg['livekit.url'] ?? '')) !== ''
            && trim((string) ($cfg['livekit.api_key'] ?? '')) !== ''
            && trim((string) ($cfg['livekit.api_secret'] ?? '')) !== '';
    }

    /** @return array<string, string> */
    public static function publicConfig(\PDO $db): array
    {
        $cfg = self::loadSettings($db);
        $enabled = self::isEnabled($db);

        return [
            'enabled' => $enabled,
            'url' => $enabled ? rtrim((string) $cfg['livekit.url'], '/') : '',
        ];
    }

    /**
     * @return array{success: bool, error?: string, data?: array<string, mixed>}
     */
    public static function tokenForRoom(
        \PDO $db,
        string $roomName,
        int $userId,
        string $displayName,
        bool $canPublish = true
    ): array {
        self::ensurePhase5($db);
        if (!self::isEnabled($db)) {
            return ['success' => false, 'error' => 'livekit_disabled'];
        }

        $cfg = self::loadSettings($db);
        $apiKey = trim((string) $cfg['livekit.api_key']);
        $apiSecret = trim((string) $cfg['livekit.api_secret']);
        $identity = 'user_' . $userId;
        $ttl = max(300, min(86400, (int) ($cfg['livekit.token_ttl'] ?? 3600)));

        $token = self::mintToken($apiKey, $apiSecret, $roomName, $identity, $displayName, $canPublish, $ttl);

        return [
            'success' => true,
            'data' => [
                'token' => $token,
                'url' => rtrim((string) $cfg['livekit.url'], '/'),
                'room' => $roomName,
                'identity' => $identity,
                'expires_in' => $ttl,
            ],
        ];
    }

    public static function roomNameForConference(string $conferenceUuid): string
    {
        return 'colistrak_' . preg_replace('/[^a-zA-Z0-9_]/', '', str_replace('-', '_', $conferenceUuid));
    }

    private static function mintToken(
        string $apiKey,
        string $apiSecret,
        string $room,
        string $identity,
        string $name,
        bool $canPublish,
        int $ttl
    ): string {
        $now = time();
        $payload = [
            'iss' => $apiKey,
            'sub' => $identity,
            'name' => $name,
            'iat' => $now,
            'nbf' => $now,
            'exp' => $now + $ttl,
            'video' => [
                'room' => $room,
                'roomJoin' => true,
                'canPublish' => $canPublish,
                'canSubscribe' => true,
                'canPublishData' => true,
            ],
        ];

        $header = self::b64(json_encode(['typ' => 'JWT', 'alg' => 'HS256'], JSON_THROW_ON_ERROR));
        $body = self::b64(json_encode($payload, JSON_THROW_ON_ERROR));
        $sig = self::b64(hash_hmac('sha256', "{$header}.{$body}", $apiSecret, true));

        return "{$header}.{$body}.{$sig}";
    }

    /** @return array<string, string> */
    private static function loadSettings(\PDO $db): array
    {
        $keys = ['livekit.enabled', 'livekit.url', 'livekit.api_key', 'livekit.api_secret', 'livekit.token_ttl'];
        $out = array_fill_keys($keys, '');
        $out['livekit.enabled'] = '0';
        $out['livekit.token_ttl'] = '3600';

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

    private static function b64(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
