<?php

declare(strict_types=1);

namespace App\Services;

require_once __DIR__ . '/DriverPortalService.php';
require_once __DIR__ . '/ParcelSchema.php';

/**
 * Driver deliveries lists — assigned, active, completed, failed.
 */
final class DriverDeliveriesService
{
    /** @return list<string> */
    public static function statusesForFilter(string $filter): array
    {
        return match ($filter) {
            'assigned' => ['pending', 'in_transit'],
            'active' => ['out_for_delivery'],
            'completed' => ['delivered'],
            'failed' => ['returned', 'cancelled', 'lost'],
            default => [],
        };
    }

    /**
     * @return array{assigned: int, active: int, completed: int, failed: int}
     */
    public static function tabCounts(\PDO $db, int $driverId): array
    {
        $counts = ['assigned' => 0, 'active' => 0, 'completed' => 0, 'failed' => 0];

        try {
            $stmt = $db->prepare("
                SELECT p.status, COUNT(*) AS cnt
                FROM mission_parcels mp
                JOIN parcels p ON p.id = mp.parcel_id
                JOIN transport_missions tm ON tm.id = mp.mission_id
                WHERE tm.driver_id = ?
                GROUP BY p.status
            ");
            $stmt->execute([$driverId]);
            $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];

            foreach ($rows as $row) {
                $status = (string) ($row['status'] ?? '');
                $cnt = (int) ($row['cnt'] ?? 0);
                foreach (['assigned', 'active', 'completed', 'failed'] as $filter) {
                    if (in_array($status, self::statusesForFilter($filter), true)) {
                        $counts[$filter] += $cnt;
                    }
                }
            }
        } catch (\Throwable) {
            // ignore
        }

        return $counts;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function fetchParcels(\PDO $db, int $driverId, string $filter, int $limit = 80): array
    {
        $statuses = self::statusesForFilter($filter);
        if ($statuses === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($statuses), '?'));
        $params = array_merge([$driverId], $statuses);
        $parcelSelect = parcel_schema_driver_parcel_select($db, 'p');
        $order = $filter === 'active'
            ? 'p.updated_at DESC'
            : 'p.updated_at DESC';

        try {
            $stmt = $db->prepare("
                SELECT {$parcelSelect},
                       tm.id AS mission_id,
                       tm.reference AS mission_ref,
                       tm.status AS mission_status,
                       mp.status AS load_status,
                       mp.loaded_at
                FROM mission_parcels mp
                JOIN parcels p ON p.id = mp.parcel_id
                JOIN transport_missions tm ON tm.id = mp.mission_id
                WHERE tm.driver_id = ?
                  AND p.status IN ({$placeholders})
                ORDER BY {$order}
                LIMIT {$limit}
            ");
            $stmt->execute($params);

            return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return array{
     *   mission: ?array<string, mixed>,
     *   stats: array{active: int, callable: int, with_address: int},
     *   tab_counts: array{assigned: int, active: int, completed: int, failed: int},
     *   parcels: list<array<string, mixed>>,
     *   next: ?array<string, mixed>
     * }
     */
    public static function buildActiveBundle(\PDO $db, int $driverId, string $locale = 'fr'): array
    {
        $raw = self::fetchParcels($db, $driverId, 'active');
        $parcels = [];
        $callable = 0;
        $withAddress = 0;

        foreach ($raw as $i => $row) {
            $formatted = self::formatParcel($row, $locale, $i + 1);
            $parcels[] = $formatted;
            if ($formatted['phone_tel'] !== '') {
                $callable++;
            }
            if ($formatted['full_address'] !== '') {
                $withAddress++;
            }
        }

        $mission = null;
        $missions = \DriverPortalService::missionsForDriver($db, $driverId, 'in_progress');
        if ($missions === []) {
            $missions = \DriverPortalService::missionsForDriver($db, $driverId, 'scheduled');
        }
        if ($missions !== []) {
            $m = $missions[0];
            $mission = [
                'id' => (int) ($m['id'] ?? 0),
                'reference' => (string) ($m['reference'] ?? ''),
                'status' => (string) ($m['status'] ?? ''),
                'status_label' => \driver_mission_status_label((string) ($m['status'] ?? 'scheduled'), $locale),
                'destination_name' => (string) ($m['destination_name'] ?? ''),
            ];
        }

        return [
            'mission' => $mission,
            'stats' => [
                'active' => count($parcels),
                'callable' => $callable,
                'with_address' => $withAddress,
            ],
            'tab_counts' => self::tabCounts($db, $driverId),
            'parcels' => $parcels,
            'next' => $parcels[0] ?? null,
        ];
    }

    /**
     * @return array{
     *   tab_counts: array{assigned: int, active: int, completed: int, failed: int},
     *   stats: array<string, int>,
     *   parcels: list<array<string, mixed>>,
     *   groups: list<array{key: string, label: string, parcels: list<array<string, mixed>>}>
     * }
     */
    public static function buildListBundle(\PDO $db, int $driverId, string $filter, string $locale = 'fr'): array
    {
        $raw = self::fetchParcels($db, $driverId, $filter);
        $parcels = [];

        foreach ($raw as $i => $row) {
            $parcels[] = self::formatParcel($row, $locale, $i + 1);
        }

        return [
            'tab_counts' => self::tabCounts($db, $driverId),
            'stats' => self::computeListStats($parcels, $filter),
            'parcels' => $parcels,
            'groups' => self::groupParcelsByDate($parcels, $locale),
        ];
    }

    /**
     * @param list<array<string, mixed>> $parcels
     * @return array<string, int>
     */
    private static function computeListStats(array $parcels, string $filter): array
    {
        $today = date('Y-m-d');
        $weekStart = date('Y-m-d', strtotime('-6 days'));
        $stats = ['total' => count($parcels), 'today' => 0, 'week' => 0];

        if ($filter === 'failed') {
            $stats['returned'] = 0;
            $stats['cancelled'] = 0;
            $stats['lost'] = 0;
        }

        foreach ($parcels as $parcel) {
            $dateKey = (string) ($parcel['date_key'] ?? '');
            if ($dateKey === $today) {
                $stats['today']++;
            }
            if ($dateKey !== '' && $dateKey >= $weekStart) {
                $stats['week']++;
            }

            if ($filter === 'failed') {
                $status = (string) ($parcel['status'] ?? '');
                if (isset($stats[$status])) {
                    $stats[$status]++;
                }
            }
        }

        return $stats;
    }

    /**
     * @param list<array<string, mixed>> $parcels
     * @return list<array{key: string, label: string, parcels: list<array<string, mixed>>}>
     */
    private static function groupParcelsByDate(array $parcels, string $locale): array
    {
        $buckets = ['today' => [], 'yesterday' => [], 'older' => []];
        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));

        foreach ($parcels as $parcel) {
            $dateKey = (string) ($parcel['date_key'] ?? '');
            if ($dateKey === $today) {
                $buckets['today'][] = $parcel;
            } elseif ($dateKey === $yesterday) {
                $buckets['yesterday'][] = $parcel;
            } else {
                $buckets['older'][] = $parcel;
            }
        }

        $labels = [
            'today' => $locale === 'en' ? 'Today' : 'Aujourd\'hui',
            'yesterday' => $locale === 'en' ? 'Yesterday' : 'Hier',
            'older' => $locale === 'en' ? 'Older' : 'Plus ancien',
        ];

        $groups = [];
        foreach (['today', 'yesterday', 'older'] as $key) {
            if ($buckets[$key] === []) {
                continue;
            }
            $groups[] = [
                'key' => $key,
                'label' => $labels[$key],
                'parcels' => $buckets[$key],
            ];
        }

        return $groups;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    public static function formatParcel(array $row, string $locale, int $order = 0): array
    {
        $status = (string) ($row['status'] ?? 'pending');
        $address = trim((string) ($row['receiver_address'] ?? ''));
        $city = trim((string) ($row['receiver_city'] ?? ''));
        $fullAddress = trim($address . ($city ? ', ' . $city : ''));
        $phone = (string) ($row['receiver_phone'] ?? '');
        $phoneTel = preg_replace('/[^\d+]/', '', $phone) ?: $phone;
        $tracking = (string) ($row['tracking_number'] ?? '');
        $parcelId = (int) ($row['id'] ?? 0);
        $updatedAt = (string) ($row['updated_at'] ?? '');

        return [
            'id' => $parcelId,
            'order' => $order,
            'tracking_number' => $tracking,
            'receiver_name' => (string) ($row['receiver_name'] ?? ''),
            'receiver_phone' => $phone,
            'phone_tel' => $phoneTel,
            'address' => $address,
            'city' => $city,
            'full_address' => $fullAddress,
            'status' => $status,
            'status_label' => self::parcelStatusLabel($status, $locale),
            'mission_id' => (int) ($row['mission_id'] ?? 0),
            'mission_ref' => (string) ($row['mission_ref'] ?? ''),
            'load_status' => (string) ($row['load_status'] ?? ''),
            'updated_label' => $updatedAt !== ''
                ? date($locale === 'en' ? 'M j, H:i' : 'd/m/Y H:i', strtotime($updatedAt))
                : null,
            'updated_at' => $updatedAt,
            'date_key' => $updatedAt !== '' ? date('Y-m-d', strtotime($updatedAt)) : '',
            'details_url' => null,
            'proof_url' => null,
            'maps_url' => $fullAddress !== ''
                ? 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($fullAddress)
                : null,
        ];
    }

    public static function parcelStatusLabel(string $status, string $locale): string
    {
        $labels = $locale === 'en'
            ? [
                'pending' => 'Pending',
                'in_transit' => 'In transit',
                'out_for_delivery' => 'Out for delivery',
                'delivered' => 'Delivered',
                'returned' => 'Returned',
                'cancelled' => 'Cancelled',
                'lost' => 'Lost',
            ]
            : [
                'pending' => 'En attente',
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
