<?php

declare(strict_types=1);

namespace App\Services;

require_once __DIR__ . '/AdminSchema.php';
require_once __DIR__ . '/ParcelSchema.php';

/**
 * Driver earnings — commissions from deliveries and completed missions.
 */
final class DriverEarningsService
{
    /**
     * @return array{
     *   rates: array{per_delivery: float, per_mission: float, currency: string},
     *   stats: array<string, array{amount: float, deliveries: int, missions: int}>,
     *   chart: list<array{date: string, label: string, amount: float, deliveries: int}>,
     *   entries: list<array<string, mixed>>
     * }
     */
    public static function buildBundle(\PDO $db, int $driverId, string $locale = 'fr'): array
    {
        $rates = self::rates($db);
        $deliveries = self::fetchDeliveries($db, $driverId, $locale);
        $missions = self::fetchMissionBonuses($db, $driverId, $locale);

        $entries = array_merge($deliveries, $missions);
        usort($entries, static function (array $a, array $b): int {
            return strcmp((string) ($b['occurred_at'] ?? ''), (string) ($a['occurred_at'] ?? ''));
        });

        foreach ($entries as $i => $entry) {
            $entries[$i]['amount'] = self::entryAmount($entry, $rates);
        }

        return [
            'rates' => $rates,
            'stats' => self::computeStats($entries),
            'chart' => self::buildChart($entries, $locale),
            'entries' => $entries,
        ];
    }

    /**
     * @return array{per_delivery: float, per_mission: float, currency: string}
     */
    public static function rates(\PDO $db): array
    {
        $defaults = [
            'per_delivery' => 500.0,
            'per_mission' => 1500.0,
            'currency' => 'FCFA',
        ];

        if (!admin_schema_has_table($db, 'system_settings')) {
            return $defaults;
        }

        try {
            $stmt = $db->query("
                SELECT setting_key, setting_value
                FROM system_settings
                WHERE setting_key IN (
                    'driver.commission_per_delivery',
                    'driver.commission_per_mission',
                    'currency.default'
                )
            ");
            $rows = $stmt->fetchAll(\PDO::FETCH_KEY_PAIR) ?: [];

            return [
                'per_delivery' => self::toFloat($rows['driver.commission_per_delivery'] ?? null, $defaults['per_delivery']),
                'per_mission' => self::toFloat($rows['driver.commission_per_mission'] ?? null, $defaults['per_mission']),
                'currency' => self::currencyLabel((string) ($rows['currency.default'] ?? $defaults['currency'])),
            ];
        } catch (\Throwable) {
            return $defaults;
        }
    }

    /**
     * @param array<string, mixed> $entry
     * @param array{per_delivery: float, per_mission: float, currency: string} $rates
     */
    public static function entryAmount(array $entry, array $rates): float
    {
        return ($entry['type'] ?? '') === 'mission'
            ? (float) $rates['per_mission']
            : (float) $rates['per_delivery'];
    }

    /**
     * @param list<array<string, mixed>> $entries
     * @return array<string, array{amount: float, deliveries: int, missions: int}>
     */
    private static function computeStats(array $entries): array
    {
        $stats = [
            'today' => ['amount' => 0.0, 'deliveries' => 0, 'missions' => 0],
            'week' => ['amount' => 0.0, 'deliveries' => 0, 'missions' => 0],
            'month' => ['amount' => 0.0, 'deliveries' => 0, 'missions' => 0],
            'total' => ['amount' => 0.0, 'deliveries' => 0, 'missions' => 0],
        ];

        $today = date('Y-m-d');
        $weekStart = date('Y-m-d', strtotime('-6 days'));
        $monthStart = date('Y-m-01');

        foreach ($entries as $entry) {
            $amount = (float) ($entry['amount'] ?? 0);
            $date = substr((string) ($entry['occurred_at'] ?? ''), 0, 10);
            $type = (string) ($entry['type'] ?? 'delivery');

            $stats['total']['amount'] += $amount;
            if ($type === 'mission') {
                $stats['total']['missions']++;
            } else {
                $stats['total']['deliveries']++;
            }

            if ($date >= $monthStart) {
                $stats['month']['amount'] += $amount;
                if ($type === 'mission') {
                    $stats['month']['missions']++;
                } else {
                    $stats['month']['deliveries']++;
                }
            }

            if ($date >= $weekStart) {
                $stats['week']['amount'] += $amount;
                if ($type === 'mission') {
                    $stats['week']['missions']++;
                } else {
                    $stats['week']['deliveries']++;
                }
            }

            if ($date === $today) {
                $stats['today']['amount'] += $amount;
                if ($type === 'mission') {
                    $stats['today']['missions']++;
                } else {
                    $stats['today']['deliveries']++;
                }
            }
        }

        return $stats;
    }

    /**
     * @param list<array<string, mixed>> $entries
     * @return list<array{date: string, label: string, amount: float, deliveries: int}>
     */
    private static function buildChart(array $entries, string $locale): array
    {
        $days = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime('-' . $i . ' days'));
            $days[$date] = [
                'date' => $date,
                'label' => date($locale === 'en' ? 'D' : 'd/m', strtotime($date)),
                'amount' => 0.0,
                'deliveries' => 0,
            ];
        }

        foreach ($entries as $entry) {
            if (($entry['type'] ?? '') !== 'delivery') {
                continue;
            }
            $date = substr((string) ($entry['occurred_at'] ?? ''), 0, 10);
            if (!isset($days[$date])) {
                continue;
            }
            $days[$date]['amount'] += (float) ($entry['amount'] ?? 0);
            $days[$date]['deliveries']++;
        }

        return array_values($days);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function fetchDeliveries(\PDO $db, int $driverId, string $locale): array
    {
        if (admin_schema_has_table($db, 'delivery_proofs')) {
            return self::fetchDeliveriesFromProofs($db, $driverId, $locale);
        }

        return self::fetchDeliveriesFromParcels($db, $driverId, $locale);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function fetchDeliveriesFromProofs(\PDO $db, int $driverId, string $locale): array
    {
        try {
            $stmt = $db->prepare("
                SELECT dp.id, dp.parcel_id, dp.delivered_at,
                       p.tracking_number, p.receiver_name,
                       tm.reference AS mission_ref
                FROM delivery_proofs dp
                JOIN parcels p ON p.id = dp.parcel_id
                LEFT JOIN mission_parcels mp ON mp.parcel_id = p.id
                LEFT JOIN transport_missions tm ON tm.id = mp.mission_id AND tm.driver_id = ?
                WHERE dp.delivered_by = ?
                ORDER BY dp.delivered_at DESC
                LIMIT 200
            ");
            $stmt->execute([$driverId, $driverId]);
            $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable) {
            return self::fetchDeliveriesFromParcels($db, $driverId, $locale);
        }

        $entries = [];
        foreach ($rows as $row) {
            $occurredAt = (string) ($row['delivered_at'] ?? '');
            $entries[] = self::formatDeliveryEntry($row, $occurredAt, $locale);
        }

        return $entries;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function fetchDeliveriesFromParcels(\PDO $db, int $driverId, string $locale): array
    {
        $deliveredAtCol = parcel_schema_has_column($db, 'delivered_at')
            ? 'COALESCE(p.delivered_at, p.updated_at)'
            : 'p.updated_at';

        try {
            $stmt = $db->prepare("
                SELECT p.id AS parcel_id, {$deliveredAtCol} AS delivered_at,
                       p.tracking_number, p.receiver_name,
                       tm.reference AS mission_ref
                FROM parcels p
                JOIN mission_parcels mp ON mp.parcel_id = p.id
                JOIN transport_missions tm ON tm.id = mp.mission_id
                WHERE tm.driver_id = ?
                  AND p.status = 'delivered'
                ORDER BY {$deliveredAtCol} DESC
                LIMIT 200
            ");
            $stmt->execute([$driverId]);
            $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable) {
            return [];
        }

        $entries = [];
        foreach ($rows as $row) {
            $occurredAt = (string) ($row['delivered_at'] ?? '');
            $row['id'] = $row['parcel_id'] ?? 0;
            $entries[] = self::formatDeliveryEntry($row, $occurredAt, $locale);
        }

        return $entries;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private static function formatDeliveryEntry(array $row, string $occurredAt, string $locale): array
    {
        $ts = $occurredAt !== '' ? strtotime($occurredAt) : false;

        return [
            'id' => 'delivery-' . (int) ($row['id'] ?? $row['parcel_id'] ?? 0),
            'type' => 'delivery',
            'parcel_id' => (int) ($row['parcel_id'] ?? $row['id'] ?? 0),
            'tracking_number' => (string) ($row['tracking_number'] ?? ''),
            'receiver_name' => (string) ($row['receiver_name'] ?? ''),
            'mission_ref' => (string) ($row['mission_ref'] ?? ''),
            'occurred_at' => $occurredAt,
            'date_label' => $ts
                ? date($locale === 'en' ? 'M j, Y' : 'd/m/Y', $ts)
                : '—',
            'time_label' => $ts
                ? date('H:i', $ts)
                : '',
            'details_url' => null,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function fetchMissionBonuses(\PDO $db, int $driverId, string $locale): array
    {
        $completedAt = admin_schema_has_column($db, 'transport_missions', 'actual_arrival')
            ? 'COALESCE(tm.actual_arrival, tm.departure_time, tm.updated_at)'
            : 'COALESCE(tm.departure_time, tm.updated_at)';

        try {
            $stmt = $db->prepare("
                SELECT tm.id, tm.reference, {$completedAt} AS completed_at,
                       oa.name AS origin_name, da.name AS destination_name
                FROM transport_missions tm
                JOIN agencies oa ON tm.origin_agency_id = oa.id
                JOIN agencies da ON tm.destination_agency_id = da.id
                WHERE tm.driver_id = ?
                  AND tm.status = 'completed'
                ORDER BY {$completedAt} DESC
                LIMIT 80
            ");
            $stmt->execute([$driverId]);
            $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable) {
            return [];
        }

        $entries = [];
        foreach ($rows as $row) {
            $occurredAt = (string) ($row['completed_at'] ?? '');
            $ts = $occurredAt !== '' ? strtotime($occurredAt) : false;
            $ref = (string) ($row['reference'] ?? '');

            $entries[] = [
                'id' => 'mission-' . (int) ($row['id'] ?? 0),
                'type' => 'mission',
                'mission_id' => (int) ($row['id'] ?? 0),
                'tracking_number' => $ref,
                'receiver_name' => trim((string) ($row['origin_name'] ?? '') . ' → ' . (string) ($row['destination_name'] ?? '')),
                'mission_ref' => $ref,
                'occurred_at' => $occurredAt,
                'date_label' => $ts
                    ? date($locale === 'en' ? 'M j, Y' : 'd/m/Y', $ts)
                    : '—',
                'time_label' => $ts ? date('H:i', $ts) : '',
                'details_url' => null,
            ];
        }

        return $entries;
    }

    private static function toFloat(mixed $value, float $default): float
    {
        if ($value === null || $value === '') {
            return $default;
        }

        return is_numeric($value) ? (float) $value : $default;
    }

    private static function currencyLabel(string $code): string
    {
        $map = [
            'XOF' => 'FCFA',
            'XAF' => 'FCFA',
            'EUR' => '€',
            'USD' => '$',
        ];

        $code = strtoupper(trim($code));

        return $map[$code] ?? ($code !== '' ? $code : 'FCFA');
    }

    public static function formatMoney(float $amount, string $currency, string $locale = 'fr'): string
    {
        $formatted = number_format($amount, 0, $locale === 'en' ? '.' : ',', $locale === 'en' ? ',' : ' ');

        if (in_array($currency, ['€', '$'], true)) {
            return $currency . $formatted;
        }

        return $formatted . ' ' . $currency;
    }
}
