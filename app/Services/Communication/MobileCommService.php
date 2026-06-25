<?php

declare(strict_types=1);

namespace App\Services\Communication;

require_once __DIR__ . '/../../Core/JwtAuth.php';
require_once __DIR__ . '/CallService.php';
require_once __DIR__ . '/LiveKitService.php';
require_once __DIR__ . '/CommNotificationService.php';
require_once __DIR__ . '/ThreadService.php';
require_once __DIR__ . '/CommPermission.php';
require_once __DIR__ . '/CommAnalyticsService.php';

use App\Core\JwtAuth;

/**
 * Flutter / mobile client bootstrap bundle.
 */
final class MobileCommService
{
    /** @return array<string, mixed> */
    public static function bootstrap(\PDO $db, array $ctx, string $locale, string $appBase = ''): array
    {
        LiveKitService::ensurePhase5($db);
        $userId = (int) $ctx['user_id'];
        $roleSlug = (string) $ctx['role_slug'];
        $base = rtrim($appBase, '/') . '/';

        $wsToken = JwtAuth::issueWsTicket($userId, 120);
        $threads = ThreadService::listForUser($db, $userId, $roleSlug, $ctx['agency_id'] ?? null, $locale, 20);
        $unread = array_sum(array_column($threads, 'unread_count'));

        return [
            'user' => [
                'id' => $userId,
                'name' => (string) ($ctx['name'] ?? ''),
                'role' => $roleSlug,
                'agency_id' => $ctx['agency_id'] ?? null,
            ],
            'realtime' => [
                'ws_url' => ($_ENV['COMM_WS_URL'] ?? null) ?: 'ws://localhost:8090',
                'ws_token' => $wsToken,
                'ws_expires_in' => 120,
            ],
            'webrtc' => CallService::rtcConfig($db),
            'livekit' => LiveKitService::publicConfig($db),
            'capabilities' => self::capabilities($db, $userId, $roleSlug),
            'unread' => [
                'messages' => $unread,
                'notifications' => count(CommNotificationService::listUnread($db, $userId, 50)),
            ],
            'endpoints' => [
                'comm' => $base . 'api/v1/comm.php',
                'auth' => $base . 'api/v1/auth.php',
                'manifest' => $base . 'api/v1/comm.php?action=api_manifest',
            ],
            'client' => [
                'min_version' => '1.0.0',
                'platform' => 'flutter',
            ],
        ];
    }

    /** @return list<string> */
    private static function capabilities(\PDO $db, int $userId, string $roleSlug): array
    {
        $caps = ['chat', 'presence', 'notifications'];
        if (CommPermission::canSendChat($db, $userId, $roleSlug)) {
            $caps[] = 'voice_notes';
        }
        if (CommPermission::hasNamed($db, $userId, $roleSlug, 'comm.call.initiate')
            || CommPermission::hasNamed($db, $userId, $roleSlug, 'comm.call.receive')) {
            $caps[] = 'voice_call';
            $caps[] = 'video_call';
        }
        if (CommPermission::hasNamed($db, $userId, $roleSlug, 'comm.recordings.view')) {
            $caps[] = 'recordings';
        }
        if (CommPermission::canViewAllThreads($db, $userId, $roleSlug)) {
            $caps[] = 'dispatch_inbox';
        }
        if (CommAnalyticsService::canViewAnalytics($db, $userId, $roleSlug)) {
            $caps[] = 'analytics';
        }
        if (LiveKitService::isEnabled($db)) {
            $caps[] = 'livekit_sfu';
        }
        $caps[] = 'push';

        return array_values(array_unique($caps));
    }
}
