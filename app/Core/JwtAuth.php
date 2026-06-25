<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Minimal HS256 JWT for mobile / API clients (no external dependency).
 */
final class JwtAuth
{
  private const ALG = 'HS256';

    /** @return array{access_token: string, refresh_token: string, expires_in: int, token_type: string} */
    public static function issueTokenPair(array $user): array
    {
        $ttl = (int) (require dirname(__DIR__, 2) . '/config/auth.php')['jwt_ttl'] ?: 900;
        $refreshTtl = max($ttl * 4, 86400);
        $now = time();

        $access = self::encode([
            'sub' => (int) $user['id'],
            'role' => (string) ($user['role_slug'] ?? $user['role'] ?? ''),
            'agency_id' => isset($user['agency_id']) ? (int) $user['agency_id'] : null,
            'type' => 'access',
            'iat' => $now,
            'exp' => $now + $ttl,
        ]);

        $refresh = self::encode([
            'sub' => (int) $user['id'],
            'type' => 'refresh',
            'iat' => $now,
            'exp' => $now + $refreshTtl,
        ]);

        return [
            'access_token' => $access,
            'refresh_token' => $refresh,
            'expires_in' => $ttl,
            'token_type' => 'Bearer',
        ];
    }

    public static function issueWsTicket(int $userId, int $ttlSeconds = 60): string
    {
        $now = time();

        return self::encode([
            'sub' => $userId,
            'type' => 'ws',
            'iat' => $now,
            'exp' => $now + $ttlSeconds,
        ]);
    }

    /** @return array<string, mixed>|null */
    public static function decode(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        [$headerB64, $payloadB64, $sigB64] = $parts;
        $expected = self::sign("{$headerB64}.{$payloadB64}");
        if (!hash_equals($expected, self::base64UrlDecode($sigB64))) {
            return null;
        }

        $payload = json_decode(self::base64UrlDecode($payloadB64), true);
        if (!is_array($payload)) {
            return null;
        }

        if (isset($payload['exp']) && (int) $payload['exp'] < time()) {
            return null;
        }

        return $payload;
    }

    /** @param array<string, mixed> $payload */
    public static function encode(array $payload): string
    {
        $header = self::base64UrlEncode(json_encode(['typ' => 'JWT', 'alg' => self::ALG], JSON_THROW_ON_ERROR));
        $body = self::base64UrlEncode(json_encode($payload, JSON_THROW_ON_ERROR));
        $signature = self::sign("{$header}.{$body}");

        return "{$header}.{$body}.{$signature}";
    }

    private static function sign(string $data): string
    {
        $secret = (require dirname(__DIR__, 2) . '/config/auth.php')['jwt_secret'] ?? 'insecure-dev-secret';

        return self::base64UrlEncode(hash_hmac('sha256', $data, $secret, true));
    }

    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder > 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        return (string) base64_decode(strtr($data, '-_', '+/'), true);
    }
}
