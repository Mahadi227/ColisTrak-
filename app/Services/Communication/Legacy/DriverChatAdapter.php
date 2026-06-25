<?php

declare(strict_types=1);

namespace App\Services\Communication\Legacy;

require_once __DIR__ . '/../CommSchema.php';
require_once __DIR__ . '/../ThreadService.php';
require_once __DIR__ . '/../MessageService.php';
require_once __DIR__ . '/../MediaService.php';
require_once __DIR__ . '/../../DriverChatService.php';

use App\Services\Communication\CommSchema;
use App\Services\Communication\MediaService;
use App\Services\Communication\MessageService;
use App\Services\Communication\ThreadService;
use App\Services\DriverChatService;

/**
 * Bridges legacy driver_chat_* tables with unified comm_* model.
 */
final class DriverChatAdapter
{
    public static function buildPageBundle(
        \PDO $db,
        int $driverId,
        string $driverName,
        ?int $agencyId,
        ?int $missionId,
        string $locale,
        string $baseMediaUrl = ''
    ): array {
        if (!self::isUnifiedEnabled($db)) {
            return DriverChatService::buildPageBundle($db, $driverId, $driverName, $agencyId, $missionId, $locale, $baseMediaUrl);
        }

        $opened = self::openDispatchThread($db, $driverId, $driverName, $agencyId, $missionId, $locale);
        $threadId = (int) ($opened['thread']['id'] ?? 0);

        if ($threadId <= 0) {
            return [
                'thread' => [],
                'contact' => $opened['contact'],
                'stats' => MessageService::emptyStats(),
                'messages' => [],
                'quick_replies' => DriverChatService::quickReplies($locale),
            ];
        }

        $messages = self::listMessages($db, $threadId, $driverId, null, $baseMediaUrl, $locale);
        self::markRead($db, $threadId, $driverId);

        return [
            'thread' => $opened['thread'],
            'contact' => $opened['contact'],
            'stats' => self::threadStats($db, $threadId, $driverId),
            'messages' => $messages,
            'quick_replies' => DriverChatService::quickReplies($locale),
        ];
    }

    public static function isUnifiedEnabled(\PDO $db): bool
    {
        CommSchema::ensureTables($db);

        return CommSchema::hasTables($db);
    }

    /**
     * @return array{thread: array<string, mixed>, contact: array<string, string>}
     */
    public static function openDispatchThread(
        \PDO $db,
        int $driverId,
        string $driverName,
        ?int $agencyId,
        ?int $missionId,
        string $locale = 'fr'
    ): array {
        if (!self::isUnifiedEnabled($db)) {
            return DriverChatService::openDispatchThread($db, $driverId, $driverName, $agencyId, $missionId, $locale);
        }

        $opened = ThreadService::ensureDriverDispatchThread($db, $driverId, $driverName, $agencyId, $missionId, $locale);
        self::syncLegacyIfNeeded($db, $opened['thread'], $driverId, $driverName, $agencyId, $missionId, $locale);

        return $opened;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function listMessages(
        \PDO $db,
        int $threadId,
        int $driverId,
        ?int $afterId,
        string $baseMediaUrl,
        string $locale,
        string $roleSlug = 'driver'
    ): array {
        if (!self::isUnifiedEnabled($db)) {
            return DriverChatService::listMessages($db, $threadId, $driverId, $afterId, $baseMediaUrl, $locale);
        }

        return MessageService::listMessages($db, $threadId, $driverId, $roleSlug, $afterId, $baseMediaUrl, $locale);
    }

    public static function markRead(\PDO $db, int $threadId, int $driverId, string $roleSlug = 'driver'): void
    {
        if (!self::isUnifiedEnabled($db)) {
            DriverChatService::markRead($db, $threadId, $driverId);

            return;
        }

        MessageService::markRead($db, $threadId, $driverId, $roleSlug);
    }

    /**
     * @return array{success: bool, error?: string, message?: array<string, mixed>}
     */
    public static function sendText(
        \PDO $db,
        int $threadId,
        int $driverId,
        string $driverName,
        string $body,
        string $baseMediaUrl,
        string $locale,
        string $roleSlug = 'driver'
    ): array {
        if (!self::isUnifiedEnabled($db)) {
            return DriverChatService::sendText($db, $threadId, $driverId, $driverName, $body, $baseMediaUrl, $locale);
        }

        return MessageService::sendText($db, $threadId, $driverId, $roleSlug, $driverName, $body, $baseMediaUrl, $locale);
    }

    /**
     * @param array<string, mixed> $file
     * @return array{success: bool, error?: string, message?: array<string, mixed>}
     */
    public static function sendVoice(
        \PDO $db,
        int $threadId,
        int $driverId,
        string $driverName,
        array $file,
        ?int $durationSec,
        string $baseMediaUrl,
        string $locale,
        string $roleSlug = 'driver'
    ): array {
        if (!self::isUnifiedEnabled($db)) {
            return DriverChatService::sendVoice($db, $threadId, $driverId, $driverName, $file, $durationSec, $baseMediaUrl, $locale);
        }

        return MessageService::sendVoice($db, $threadId, $driverId, $roleSlug, $driverName, $file, $durationSec, $baseMediaUrl, $locale);
    }

    public static function threadStats(\PDO $db, int $threadId, int $driverId, string $roleSlug = 'driver'): array
    {
        if (!self::isUnifiedEnabled($db)) {
            return DriverChatService::threadStats($db, $threadId, $driverId);
        }

        return MessageService::threadStats($db, $threadId, $driverId, $roleSlug);
    }

    /** @return array<string, mixed>|null */
    public static function getMessageForMedia(\PDO $db, int $messageId, int $driverId, string $roleSlug = 'driver'): ?array
    {
        if (!self::isUnifiedEnabled($db)) {
            return DriverChatService::getMessageForMedia($db, $messageId, $driverId);
        }

        return MessageService::getMessageForMedia($db, $messageId, $driverId, $roleSlug);
    }

    public static function absoluteMediaPath(string $relativePath): string
    {
        if (str_starts_with($relativePath, 'comm/')) {
            return MediaService::absolutePath($relativePath);
        }

        return DriverChatService::absoluteMediaPath($relativePath);
    }

    /** @param array<string, mixed> $commThread */
    private static function syncLegacyIfNeeded(
        \PDO $db,
        array $commThread,
        int $driverId,
        string $driverName,
        ?int $agencyId,
        ?int $missionId,
        string $locale
    ): void {
        if ($commThread === [] || !DriverChatService::hasTables($db)) {
            return;
        }

        $commId = (int) ($commThread['id'] ?? 0);
        if ($commId <= 0) {
            return;
        }

        $row = ThreadService::fetchThreadById($db, $commId);
        if ($row && !empty($row['legacy_driver_thread_id'])) {
            return;
        }

        DriverChatService::ensureTables($db);
        $legacy = DriverChatService::openDispatchThread($db, $driverId, $driverName, $agencyId, $missionId, $locale);
        $legacyId = (int) ($legacy['thread']['id'] ?? 0);
        if ($legacyId > 0) {
            ThreadService::linkLegacyDriverThread($db, $commId, $legacyId);
        }
    }
}
