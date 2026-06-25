<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';

/**
 * Public parcel tracking — legacy + v2 schema compatible.
 */
class PublicTrackingService
{
    private PDO $db;
    private ?bool $hasSenderPhoneColumn = null;
    private ?string $historyTable = null;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    public function isRateLimited(): bool
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $key = 'public_track_rate_' . md5($_SERVER['REMOTE_ADDR'] ?? 'cli');
        $bucket = $_SESSION[$key] ?? ['count' => 0, 'window_start' => time()];

        if (time() - (int) $bucket['window_start'] > 60) {
            $bucket = ['count' => 0, 'window_start' => time()];
        }

        return (int) $bucket['count'] >= 10;
    }

    public function recordRequest(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $key = 'public_track_rate_' . md5($_SERVER['REMOTE_ADDR'] ?? 'cli');
        $bucket = $_SESSION[$key] ?? ['count' => 0, 'window_start' => time()];

        if (time() - (int) $bucket['window_start'] > 60) {
            $bucket = ['count' => 0, 'window_start' => time()];
        }

        $bucket['count'] = (int) $bucket['count'] + 1;
        $_SESSION[$key] = $bucket;
    }

    /**
     * @return array{success:bool,error_key?:string,parcel?:array,timeline?:array}
     */
    public function lookup(string $trackingNumber, string $phone): array
    {
        $trackingNumber = trim($trackingNumber);
        $phone = trim($phone);

        if ($trackingNumber === '' || $phone === '') {
            return ['success' => false, 'error_key' => 'missing_fields'];
        }

        $parcel = $this->findParcel($trackingNumber);
        if (!$parcel) {
            return ['success' => false, 'error_key' => 'not_found'];
        }

        if (!$this->phoneMatchesParcel($phone, $parcel)) {
            return ['success' => false, 'error_key' => 'not_found'];
        }

        $timeline = $this->fetchTimeline((int) $parcel['id']);

        return [
            'success'  => true,
            'parcel'   => $this->sanitizeParcelForPublic($parcel),
            'timeline' => $timeline,
        ];
    }

    public static function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        return ltrim($digits, '0');
    }

    public static function phonesMatch(string $inputPhone, string $storedPhone): bool
    {
        $a = self::normalizePhone($inputPhone);
        $b = self::normalizePhone($storedPhone);

        if ($a === '' || $b === '') {
            return false;
        }

        if ($a === $b) {
            return true;
        }

        return strlen($a) >= 8
            && strlen($b) >= 8
            && (substr($a, -8) === substr($b, -8) || substr($a, -9) === substr($b, -9));
    }

    public static function statusLabel(string $status, string $locale = 'fr'): string
    {
        $labels = [
            'fr' => [
                'pending'                 => 'En attente',
                'received'                => 'Reçu à l\'agence',
                'received_at_agency'      => 'Reçu à l\'agence',
                'processing'              => 'En traitement',
                'in_warehouse'            => 'En entrepôt',
                'assigned'                => 'Assigné au transport',
                'in_transit'              => 'En transit',
                'arrived_at_destination'  => 'Arrivé à destination',
                'out_for_delivery'        => 'En cours de livraison',
                'delivered'               => 'Livré',
                'returned'                => 'Retourné',
                'cancelled'               => 'Annulé',
                'lost'                    => 'Perdu',
                'damaged'                 => 'Endommagé',
            ],
            'en' => [
                'pending'                 => 'Pending',
                'received'                => 'Received at agency',
                'received_at_agency'      => 'Received at agency',
                'processing'              => 'Processing',
                'in_warehouse'            => 'In warehouse',
                'assigned'                => 'Assigned for transport',
                'in_transit'              => 'In transit',
                'arrived_at_destination'  => 'Arrived at destination',
                'out_for_delivery'        => 'Out for delivery',
                'delivered'               => 'Delivered',
                'returned'                => 'Returned',
                'cancelled'               => 'Cancelled',
                'lost'                    => 'Lost',
                'damaged'                 => 'Damaged',
            ],
        ];

        return $labels[$locale][$status] ?? ucfirst(str_replace('_', ' ', $status));
    }

    public static function statusTone(string $status): string
    {
        return match ($status) {
            'delivered' => 'success',
            'lost', 'damaged', 'cancelled' => 'danger',
            'returned' => 'warning',
            'in_transit', 'out_for_delivery', 'assigned' => 'active',
            default => 'neutral',
        };
    }

    /** @return list<string> */
    public static function progressSteps(): array
    {
        return [
            'pending',
            'received',
            'processing',
            'in_transit',
            'out_for_delivery',
            'delivered',
        ];
    }

    public static function mapStatusToProgress(string $status): string
    {
        $map = [
            'received_at_agency'     => 'received',
            'in_warehouse'           => 'processing',
            'assigned'               => 'processing',
            'arrived_at_destination' => 'processing',
            'returned'               => 'returned',
            'lost'                   => 'lost',
            'damaged'                => 'damaged',
            'cancelled'              => 'cancelled',
        ];

        return $map[$status] ?? $status;
    }

    private function findParcel(string $trackingNumber): ?array
    {
        $senderPhoneSelect = $this->hasSenderPhoneColumn()
            ? 'COALESCE(p.sender_phone, u.phone) AS sender_phone'
            : 'u.phone AS sender_phone';

        $sql = "
            SELECT
                p.id,
                p.tracking_number,
                p.receiver_name,
                p.receiver_phone,
                p.receiver_address,
                p.status,
                p.weight_kg,
                p.created_at,
                p.updated_at,
                {$senderPhoneSelect},
                o.name AS origin_agency,
                o.city AS origin_city,
                o.country AS origin_country,
                d.name AS destination_agency,
                d.city AS destination_city,
                d.country AS destination_country
            FROM parcels p
            JOIN agencies o ON p.origin_agency_id = o.id
            JOIN agencies d ON p.destination_agency_id = d.id
            LEFT JOIN users u ON p.sender_id = u.id
            WHERE p.tracking_number = :tracking
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['tracking' => $trackingNumber]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    private function phoneMatchesParcel(string $inputPhone, array $parcel): bool
    {
        if (self::phonesMatch($inputPhone, (string) ($parcel['receiver_phone'] ?? ''))) {
            return true;
        }

        $senderPhone = (string) ($parcel['sender_phone'] ?? '');
        return $senderPhone !== '' && self::phonesMatch($inputPhone, $senderPhone);
    }

    private function fetchTimeline(int $parcelId): array
    {
        $table = $this->historyTableName();

        if ($table === 'parcel_status_history') {
            $sql = "
                SELECT
                    to_status AS status,
                    location_desc,
                    created_at,
                    a.name AS agency_name,
                    a.city AS agency_city
                FROM parcel_status_history h
                LEFT JOIN agencies a ON h.agency_id = a.id
                WHERE h.parcel_id = :parcel_id
                ORDER BY h.created_at ASC
            ";
        } else {
            $sql = "
                SELECT
                    h.status,
                    h.location_desc,
                    h.created_at,
                    a.name AS agency_name,
                    a.city AS agency_city
                FROM parcel_tracking_history h
                LEFT JOIN agencies a ON h.agency_id = a.id
                WHERE h.parcel_id = :parcel_id
                ORDER BY h.created_at ASC
            ";
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['parcel_id' => $parcelId]);
        $rows = $stmt->fetchAll() ?: [];

        $timeline = [];
        foreach ($rows as $row) {
            $location = trim((string) ($row['location_desc'] ?? ''));
            if ($location === '' && !empty($row['agency_city'])) {
                $location = (string) $row['agency_city'];
            } elseif ($location === '' && !empty($row['agency_name'])) {
                $location = (string) $row['agency_name'];
            }

            $timeline[] = [
                'status'     => (string) $row['status'],
                'location'   => $location,
                'occurred_at'=> (string) $row['created_at'],
            ];
        }

        return $timeline;
    }

    private function sanitizeParcelForPublic(array $parcel): array
    {
        unset($parcel['sender_phone'], $parcel['receiver_phone'], $parcel['receiver_address']);

        return $parcel;
    }

    private function hasSenderPhoneColumn(): bool
    {
        if ($this->hasSenderPhoneColumn !== null) {
            return $this->hasSenderPhoneColumn;
        }

        $stmt = $this->db->query("SHOW COLUMNS FROM parcels LIKE 'sender_phone'");
        $this->hasSenderPhoneColumn = (bool) $stmt->fetch();

        return $this->hasSenderPhoneColumn;
    }

    private function historyTableName(): string
    {
        if ($this->historyTable !== null) {
            return $this->historyTable;
        }

        $check = $this->db->query("SHOW TABLES LIKE 'parcel_status_history'");
        $this->historyTable = $check->fetch() ? 'parcel_status_history' : 'parcel_tracking_history';

        return $this->historyTable;
    }
}
