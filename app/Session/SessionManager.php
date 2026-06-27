<?php

declare(strict_types=1);

namespace App\Session;

final class SessionManager
{
    private static bool $started = false;

    public static function start(): void
    {
        if (self::$started || session_status() === PHP_SESSION_ACTIVE) {
            self::$started = true;

            return;
        }

        if (session_status() === PHP_SESSION_DISABLED) {
            throw new \RuntimeException('PHP sessions are disabled.');
        }

        $cfg = SessionConfig::all();

        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.use_only_cookies', '1');
            ini_set('session.use_strict_mode', '1');
            ini_set('session.cookie_httponly', '1');
            ini_set('session.gc_maxlifetime', (string) $cfg['lifetime']);

            session_set_cookie_params([
                'lifetime' => $cfg['lifetime'],
                'path'     => $cfg['cookie_path'],
                'domain'   => '',
                'secure'   => $cfg['cookie_secure'],
                'httponly' => true,
                'samesite' => $cfg['cookie_samesite'],
            ]);

            session_start();
        }

        self::$started = true;
    }

    public static function regenerate(bool $deleteOld = true): void
    {
        self::start();
        session_regenerate_id($deleteOld);
    }

    public static function initSecurityMeta(): void
    {
        self::start();
        $_SESSION['_security'] = [
            'created_at'    => time(),
            'last_activity' => time(),
            'fingerprint'   => self::fingerprint(),
        ];
    }

    public static function touch(): void
    {
        self::start();
        if (!isset($_SESSION['_security']) || !is_array($_SESSION['_security'])) {
            self::initSecurityMeta();

            return;
        }

        $_SESSION['_security']['last_activity'] = time();
    }

    public static function fingerprint(): string
    {
        $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');

        return hash('sha256', $ua);
    }

    public static function destroy(): void
    {
        self::start();

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
        self::$started = false;
    }

    public static function sendNoCacheHeaders(): void
    {
        if (headers_sent()) {
            return;
        }

        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: 0');
    }

    public static function isStarted(): bool
    {
        return self::$started || session_status() === PHP_SESSION_ACTIVE;
    }
}
