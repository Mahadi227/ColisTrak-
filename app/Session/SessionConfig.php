<?php

declare(strict_types=1);

namespace App\Session;

final class SessionConfig
{
    /** @var array<string, mixed>|null */
    private static ?array $config = null;

    /** @return array<string, mixed> */
    public static function all(): array
    {
        if (self::$config === null) {
            self::$config = require dirname(__DIR__, 2) . '/config/auth.php';
        }

        $isProduction = ($_ENV['APP_ENV'] ?? 'local') === 'production';
        $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

        return [
            'lifetime'          => (int) (self::$config['session_lifetime'] ?? 7200),
            'idle_timeout'      => (int) (self::$config['session_idle_timeout'] ?? 1800),
            'absolute_timeout'  => (int) (self::$config['session_absolute_timeout'] ?? 28800),
            'fingerprint'       => (bool) (self::$config['session_fingerprint'] ?? true),
            'cookie_secure'     => filter_var(
                $_ENV['SESSION_SECURE'] ?? ($isProduction || $isHttps),
                FILTER_VALIDATE_BOOLEAN
            ),
            'cookie_samesite'   => (string) ($_ENV['SESSION_SAME_SITE'] ?? 'Strict'),
            'cookie_path'       => (string) ($_ENV['SESSION_COOKIE_PATH'] ?? '/'),
        ];
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return self::all()[$key] ?? $default;
    }
}
