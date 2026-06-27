<?php

declare(strict_types=1);

namespace App\Security;

final class SecurityHeaders
{
    public static function apply(): void
    {
        if (headers_sent()) {
            return;
        }

        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(self), microphone=(self), geolocation=(self)');
        header('X-XSS-Protection: 0');

        $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        if ($isHttps || ($_ENV['APP_ENV'] ?? '') === 'production') {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }

        if (!self::isDev()) {
            header(
                "Content-Security-Policy: default-src 'self'; "
                . "script-src 'self' 'unsafe-inline' cdnjs.cloudflare.com unpkg.com; "
                . "style-src 'self' 'unsafe-inline' fonts.googleapis.com cdnjs.cloudflare.com; "
                . "font-src 'self' fonts.gstatic.com cdnjs.cloudflare.com; "
                . "img-src 'self' data: blob: https:; "
                . "connect-src 'self' https: wss:; "
                . "frame-ancestors 'self';"
            );
        }
    }

    private static function isDev(): bool
    {
        return in_array($_ENV['APP_ENV'] ?? 'local', ['local', 'development'], true);
    }
}
