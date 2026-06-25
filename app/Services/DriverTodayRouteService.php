<?php

declare(strict_types=1);

namespace App\Services;

require_once __DIR__ . '/DriverPortalService.php';

/**
 * Driver today's route — mission stops and progress.
 */
final class DriverTodayRouteService
{
    /**
     * @return array{
     *   mission: ?array<string, mixed>,
     *   stops: list<array<string, mixed>>,
     *   stats: array{delivered: int, remaining: int, total: int, progress: int}
     * }
     */
    public static function buildBundle(\PDO $db, int $driverId, string $locale = 'fr'): array
    {
        $missions = \DriverPortalService::missionsForDriver($db, $driverId, null);
        $active = null;
        foreach ($missions as $row) {
            if (in_array($row['status'] ?? '', ['in_progress', 'scheduled'], true)) {
                $active = $row;
                break;
            }
        }

        if ($active === null) {
            return [
                'mission' => null,
                'stops' => [],
                'stats' => ['delivered' => 0, 'remaining' => 0, 'total' => 0, 'progress' => 0],
            ];
        }

        $detail = \DriverPortalService::missionDetail($db, $driverId, (int) $active['id']);
        if (!$detail) {
            return [
                'mission' => null,
                'stops' => [],
                'stats' => ['delivered' => 0, 'remaining' => 0, 'total' => 0, 'progress' => 0],
            ];
        }

        $stops = [];
        foreach ($detail['parcels'] ?? [] as $index => $parcel) {
            $stops[] = self::formatStop($parcel, $index + 1, $locale);
        }

        $stats = self::computeStats($stops);

        return [
            'mission' => self::formatMission($detail, $locale),
            'stops' => $stops,
            'stats' => $stats,
        ];
    }

    /**
     * @param array<string, mixed> $mission
     * @return array<string, mixed>
     */
    private static function formatMission(array $mission, string $locale): array
    {
        $status = (string) ($mission['status'] ?? 'scheduled');
        $departure = $mission['departure_time'] ?? null;

        return [
            'id' => (int) $mission['id'],
            'reference' => (string) ($mission['reference'] ?? ''),
            'status' => $status,
            'status_label' => \driver_mission_status_label($status, $locale),
            'origin_name' => (string) ($mission['origin_name'] ?? ''),
            'destination_name' => (string) ($mission['destination_name'] ?? ''),
            'vehicle_reg' => (string) ($mission['vehicle_reg'] ?? ''),
            'departure_label' => $departure
                ? date($locale === 'en' ? 'M j, H:i' : 'd/m/Y H:i', strtotime((string) $departure))
                : null,
            'can_start' => $status === 'scheduled',
        ];
    }

    /**
     * @param array<string, mixed> $parcel
     * @return array<string, mixed>
     */
    private static function formatStop(array $parcel, int $order, string $locale): array
    {
        $status = (string) ($parcel['status'] ?? 'pending');
        $address = trim((string) ($parcel['receiver_address'] ?? ''));
        $city = trim((string) ($parcel['receiver_city'] ?? ''));
        $isDone = in_array($status, ['delivered', 'returned', 'cancelled', 'lost'], true);

        return [
            'parcel_id' => (int) ($parcel['id'] ?? 0),
            'order' => $order,
            'tracking_number' => (string) ($parcel['tracking_number'] ?? ''),
            'receiver_name' => (string) ($parcel['receiver_name'] ?? ''),
            'receiver_phone' => (string) ($parcel['receiver_phone'] ?? ''),
            'address' => $address,
            'city' => $city,
            'full_address' => trim($address . ($city ? ', ' . $city : '')),
            'status' => $status,
            'status_label' => self::parcelStatusLabel($status, $locale),
            'is_done' => $isDone,
            'is_pending' => !$isDone,
            'details_url' => null,
        ];
    }

    /**
     * @param list<array<string, mixed>> $stops
     * @return array{delivered: int, remaining: int, total: int, progress: int}
     */
    private static function computeStats(array $stops): array
    {
        $total = count($stops);
        $delivered = 0;
        foreach ($stops as $stop) {
            if (!empty($stop['is_done'])) {
                $delivered++;
            }
        }
        $remaining = max(0, $total - $delivered);
        $progress = $total > 0 ? (int) round(($delivered / $total) * 100) : 0;

        return [
            'delivered' => $delivered,
            'remaining' => $remaining,
            'total' => $total,
            'progress' => $progress,
        ];
    }

    private static function parcelStatusLabel(string $status, string $locale): string
    {
        $labels = $locale === 'en'
            ? [
                'pending' => 'Pending',
                'assigned' => 'Assigned',
                'in_transit' => 'In transit',
                'out_for_delivery' => 'Out for delivery',
                'delivered' => 'Delivered',
                'returned' => 'Returned',
                'cancelled' => 'Cancelled',
                'lost' => 'Lost',
            ]
            : [
                'pending' => 'En attente',
                'assigned' => 'Assigné',
                'in_transit' => 'En transit',
                'out_for_delivery' => 'En livraison',
                'delivered' => 'Livré',
                'returned' => 'Retourné',
                'cancelled' => 'Annulé',
                'lost' => 'Perdu',
            ];

        return $labels[$status] ?? ucfirst(str_replace('_', ' ', $status));
    }
}
