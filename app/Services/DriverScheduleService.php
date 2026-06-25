<?php

declare(strict_types=1);

namespace App\Services;

require_once __DIR__ . '/DriverPortalService.php';

/**
 * Driver schedule hub — mission timeline and stats.
 */
final class DriverScheduleService
{
    /**
     * @return array{
     *   scheduled: int,
     *   in_progress: int,
     *   completed: int,
     *   total: int
     * }
     */
    public static function scheduleStats(\PDO $db, int $driverId): array
    {
        $missions = \DriverPortalService::missionsForDriver($db, $driverId, null);
        $stats = ['scheduled' => 0, 'in_progress' => 0, 'completed' => 0, 'total' => count($missions)];

        foreach ($missions as $mission) {
            $status = (string) ($mission['status'] ?? '');
            if (isset($stats[$status])) {
                $stats[$status]++;
            }
        }

        return $stats;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function activeMission(\PDO $db, int $driverId): ?array
    {
        $missions = \DriverPortalService::missionsForDriver($db, $driverId, 'in_progress');

        return $missions[0] ?? null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function missionsForSchedule(\PDO $db, int $driverId, string $locale = 'fr'): array
    {
        $missions = \DriverPortalService::missionsForDriver($db, $driverId, null);

        return array_map(static function (array $row) use ($locale): array {
            return self::formatMissionRow($row, $locale);
        }, $missions);
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    public static function formatMissionRow(array $row, string $locale): array
    {
        $status = (string) ($row['status'] ?? 'scheduled');
        $departure = $row['departure_time'] ?? null;
        $dateKey = $departure ? date('Y-m-d', strtotime((string) $departure)) : 'pending';

        return [
            'id' => (int) $row['id'],
            'reference' => (string) ($row['reference'] ?? ''),
            'status' => $status,
            'status_label' => \driver_mission_status_label($status, $locale),
            'origin_name' => (string) ($row['origin_name'] ?? ''),
            'destination_name' => (string) ($row['destination_name'] ?? ''),
            'vehicle_reg' => (string) ($row['vehicle_reg'] ?? ''),
            'parcel_count' => (int) ($row['parcel_count'] ?? 0),
            'departure_time' => $departure ? (string) $departure : null,
            'departure_label' => $departure
                ? date($locale === 'en' ? 'M j, H:i' : 'd/m/Y H:i', strtotime((string) $departure))
                : null,
            'date_key' => $dateKey,
            'date_label' => self::dateGroupLabel($dateKey, $locale),
            'can_start' => $status === 'scheduled',
            'is_active' => $status === 'in_progress',
        ];
    }

    private static function dateGroupLabel(string $dateKey, string $locale): string
    {
        if ($dateKey === 'pending') {
            return $locale === 'en' ? 'Date TBD' : 'Date à confirmer';
        }

        $today = date('Y-m-d');
        $tomorrow = date('Y-m-d', strtotime('+1 day'));

        if ($dateKey === $today) {
            return $locale === 'en' ? 'Today' : 'Aujourd\'hui';
        }
        if ($dateKey === $tomorrow) {
            return $locale === 'en' ? 'Tomorrow' : 'Demain';
        }

        return date($locale === 'en' ? 'l, M j' : 'd/m/Y', strtotime($dateKey));
    }
}
