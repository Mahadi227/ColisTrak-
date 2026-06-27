<?php

declare(strict_types=1);

namespace App\Session;

final class SessionValidator
{
    /**
     * @return null|string Null when valid; reason code when invalid.
     */
    public static function validate(): ?string
    {
        SessionManager::start();

        if (!isset($_SESSION['user_id'])) {
            return null;
        }

        $security = $_SESSION['_security'] ?? null;
        if (!is_array($security)) {
            SessionManager::initSecurityMeta();

            return null;
        }

        $cfg = SessionConfig::all();
        $now = time();
        $createdAt = (int) ($security['created_at'] ?? $now);
        $lastActivity = (int) ($security['last_activity'] ?? $now);

        if ($cfg['absolute_timeout'] > 0 && ($now - $createdAt) > $cfg['absolute_timeout']) {
            return 'absolute_timeout';
        }

        if ($cfg['idle_timeout'] > 0 && ($now - $lastActivity) > $cfg['idle_timeout']) {
            return 'idle_timeout';
        }

        if ($cfg['fingerprint']) {
            $stored = (string) ($security['fingerprint'] ?? '');
            if ($stored !== '' && !hash_equals($stored, SessionManager::fingerprint())) {
                return 'fingerprint_mismatch';
            }
        }

        return null;
    }
}
