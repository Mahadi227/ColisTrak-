<?php

declare(strict_types=1);

namespace App\Services;

require_once __DIR__ . '/AdminSchema.php';
require_once __DIR__ . '/DriverPortalService.php';

/**
 * Driver notifications — sync operational alerts and inbox stats.
 */
final class DriverNotificationsService
{
    public static function hasTable(\PDO $db): bool
    {
        return admin_schema_has_table($db, 'notifications');
    }

    /**
     * @return array{total: int, unread: int, today: int, missions: int, parcels: int}
     */
    public static function stats(\PDO $db, int $driverId): array
    {
        if (!self::hasTable($db)) {
            return ['total' => 0, 'unread' => 0, 'today' => 0, 'missions' => 0, 'parcels' => 0];
        }

        $hasType = admin_schema_has_column($db, 'notifications', 'notifiable_type')
            || admin_schema_has_column($db, 'notifications', 'type');
        $typeExpr = admin_schema_has_column($db, 'notifications', 'notifiable_type')
            ? 'LOWER(COALESCE(notifiable_type, \'\'))'
            : 'LOWER(COALESCE(type, \'\'))';

        $sql = 'SELECT COUNT(*) AS total,
                       COALESCE(SUM(CASE WHEN is_read = 0 THEN 1 ELSE 0 END), 0) AS unread,
                       COALESCE(SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END), 0) AS today';

        if ($hasType) {
            $sql .= ",
                       COALESCE(SUM(CASE WHEN {$typeExpr} IN ('mission', 'missions', 'transport') THEN 1 ELSE 0 END), 0) AS missions,
                       COALESCE(SUM(CASE WHEN {$typeExpr} IN ('parcel', 'parcels', 'colis') THEN 1 ELSE 0 END), 0) AS parcels";
        } else {
            $sql .= ', 0 AS missions, 0 AS parcels';
        }

        $sql .= ' FROM notifications WHERE user_id = ?';

        $stmt = $db->prepare($sql);
        $stmt->execute([$driverId]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC) ?: [];

        return [
            'total' => (int) ($row['total'] ?? 0),
            'unread' => (int) ($row['unread'] ?? 0),
            'today' => (int) ($row['today'] ?? 0),
            'missions' => (int) ($row['missions'] ?? 0),
            'parcels' => (int) ($row['parcels'] ?? 0),
        ];
    }

    public static function syncForDriver(\PDO $db, int $driverId, string $locale = 'fr'): void
    {
        if (!self::hasTable($db)) {
            return;
        }

        self::seedWelcome($db, $driverId, $locale);
        self::syncMissionAlerts($db, $driverId, $locale);
        self::syncDeliveryAlerts($db, $driverId, $locale);
    }

    private static function seedWelcome(\PDO $db, int $driverId, string $locale): void
    {
        $stmt = $db->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ?');
        $stmt->execute([$driverId]);
        if ((int) $stmt->fetchColumn() > 0) {
            return;
        }

        $isEn = $locale === 'en';
        self::createNotification(
            $db,
            $driverId,
            $isEn ? 'Welcome to ColisTrak' : 'Bienvenue sur ColisTrak',
            $isEn
                ? 'Your notification center is ready. Mission updates and delivery alerts will appear here.'
                : 'Votre centre de notifications est prêt. Les mises à jour de mission et alertes livraison apparaîtront ici.',
            'system'
        );
    }

    private static function syncMissionAlerts(\PDO $db, int $driverId, string $locale): void
    {
        $missions = \DriverPortalService::missionsForDriver($db, $driverId, null);
        $isEn = $locale === 'en';

        foreach ($missions as $mission) {
            $status = (string) ($mission['status'] ?? '');
            if (!in_array($status, ['scheduled', 'in_progress'], true)) {
                continue;
            }

            $missionId = (int) ($mission['id'] ?? 0);
            if ($missionId <= 0) {
                continue;
            }

            if (self::notificationExists($db, $driverId, 'mission', $missionId)) {
                continue;
            }

            $ref = (string) ($mission['reference'] ?? ('#' . $missionId));
            if ($status === 'in_progress') {
                $title = $isEn ? 'Mission in progress' : 'Mission en cours';
                $message = $isEn
                    ? "Mission {$ref} is active. Open the map or today's route to continue."
                    : "La mission {$ref} est active. Ouvrez la carte ou la tournée du jour pour continuer.";
            } else {
                $title = $isEn ? 'Mission scheduled' : 'Mission planifiée';
                $message = $isEn
                    ? "Mission {$ref} is scheduled. Review your route before departure."
                    : "La mission {$ref} est planifiée. Consultez votre tournée avant le départ.";
            }

            self::createNotification($db, $driverId, $title, $message, 'mission', $missionId);
        }
    }

    private static function syncDeliveryAlerts(\PDO $db, int $driverId, string $locale): void
    {
        $missions = \DriverPortalService::missionsForDriver($db, $driverId, 'in_progress');
        if ($missions === []) {
            return;
        }

        $missionId = (int) ($missions[0]['id'] ?? 0);
        if ($missionId <= 0) {
            return;
        }

        $detail = \DriverPortalService::missionDetail($db, $driverId, $missionId);
        if (!$detail) {
            return;
        }

        $pending = 0;
        foreach ($detail['parcels'] ?? [] as $parcel) {
            $status = (string) ($parcel['status'] ?? '');
            if (!in_array($status, ['delivered', 'returned', 'lost', 'cancelled'], true)) {
                $pending++;
            }
        }

        if ($pending <= 0) {
            return;
        }

        if (self::notificationExistsToday($db, $driverId, 'parcel', $missionId)) {
            return;
        }

        $isEn = $locale === 'en';
        $title = $isEn ? 'Deliveries pending' : 'Livraisons en attente';
        $message = $isEn
            ? "You have {$pending} parcel(s) left on your active route."
            : "Il vous reste {$pending} colis sur votre tournée active.";

        self::createNotification($db, $driverId, $title, $message, 'parcel', $missionId);
    }

    private static function notificationExists(\PDO $db, int $userId, string $type, int $notifiableId): bool
    {
        if (admin_schema_has_column($db, 'notifications', 'notifiable_type')) {
            $stmt = $db->prepare(
                'SELECT 1 FROM notifications WHERE user_id = ? AND notifiable_type = ? AND notifiable_id = ? LIMIT 1'
            );
            $stmt->execute([$userId, $type, $notifiableId]);

            return (bool) $stmt->fetch();
        }

        if (admin_schema_has_column($db, 'notifications', 'type')) {
            $stmt = $db->prepare(
                'SELECT 1 FROM notifications WHERE user_id = ? AND type = ? AND title LIKE ? LIMIT 1'
            );
            $stmt->execute([$userId, $type, '%#' . $notifiableId . '%']);

            return (bool) $stmt->fetch();
        }

        return false;
    }

    private static function notificationExistsToday(\PDO $db, int $userId, string $type, int $notifiableId): bool
    {
        if (admin_schema_has_column($db, 'notifications', 'notifiable_type')) {
            $stmt = $db->prepare(
                'SELECT 1 FROM notifications WHERE user_id = ? AND notifiable_type = ? AND notifiable_id = ? AND DATE(created_at) = CURDATE() LIMIT 1'
            );
            $stmt->execute([$userId, $type, $notifiableId]);

            return (bool) $stmt->fetch();
        }

        return false;
    }

    private static function createNotification(
        \PDO $db,
        int $userId,
        string $title,
        string $message,
        string $type,
        ?int $notifiableId = null
    ): void {
        $columns = ['user_id', 'title', 'message', 'is_read'];
        $values = [$userId, $title, $message, 0];

        if (admin_schema_has_column($db, 'notifications', 'channel')) {
            $columns[] = 'channel';
            $values[] = 'internal';
        }
        if (admin_schema_has_column($db, 'notifications', 'notifiable_type')) {
            $columns[] = 'notifiable_type';
            $values[] = $type;
            if ($notifiableId !== null && admin_schema_has_column($db, 'notifications', 'notifiable_id')) {
                $columns[] = 'notifiable_id';
                $values[] = $notifiableId;
            }
        } elseif (admin_schema_has_column($db, 'notifications', 'type')) {
            $columns[] = 'type';
            $values[] = $type;
        }

        $placeholders = implode(', ', array_fill(0, count($columns), '?'));
        $columnList = implode(', ', $columns);
        $stmt = $db->prepare("INSERT INTO notifications ({$columnList}) VALUES ({$placeholders})");
        $stmt->execute($values);
    }
}
