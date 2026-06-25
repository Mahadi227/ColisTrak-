<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';

/**
 * Customer (expéditeur) — search, quick-create, legacy compatibility.
 */
class CustomerService
{
    private PDO $db;
    private ?bool $hasCustomersTable = null;
    private ?bool $hasSenderCustomerId = null;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    public function isEnabled(): bool
    {
        return $this->hasCustomersTable() && $this->hasSenderCustomerId();
    }

    public function hasCustomersTable(): bool
    {
        if ($this->hasCustomersTable !== null) {
            return $this->hasCustomersTable;
        }
        try {
            $this->hasCustomersTable = (bool) $this->db->query("SHOW TABLES LIKE 'customers'")->fetch();
        } catch (PDOException $e) {
            $this->hasCustomersTable = false;
        }
        return $this->hasCustomersTable;
    }

    public function hasSenderCustomerId(): bool
    {
        if ($this->hasSenderCustomerId !== null) {
            return $this->hasSenderCustomerId;
        }
        try {
            $this->hasSenderCustomerId = (bool) $this->db->query("SHOW COLUMNS FROM parcels LIKE 'sender_customer_id'")->fetch();
        } catch (PDOException $e) {
            $this->hasSenderCustomerId = false;
        }
        return $this->hasSenderCustomerId;
    }

    public static function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        return ltrim($digits, '0');
    }

    /** @return list<array<string, mixed>> */
    public function search(string $query, int $limit = 20): array
    {
        if (!$this->isEnabled()) {
            return [];
        }

        $query = trim($query);
        if ($query === '') {
            return [];
        }

        $limit = max(1, min($limit, 50));
        $like = '%' . $query . '%';
        $phoneNorm = self::normalizePhone($query);

        $sql = "
            SELECT c.id, c.customer_code, c.type, c.full_name, c.phone, c.email, c.status,
                   ca.city, ca.country_code
            FROM customers c
            LEFT JOIN customer_addresses ca ON ca.customer_id = c.id AND ca.is_primary = 1
            WHERE c.status = 'active'
              AND (
                c.full_name LIKE :like
                OR c.phone LIKE :like
                OR c.email LIKE :like
                OR c.customer_code LIKE :like
        ";
        $params = ['like' => $like];

        if ($phoneNorm !== '') {
            $sql .= ' OR c.phone_normalized LIKE :phone';
            $params['phone'] = '%' . $phoneNorm . '%';
        }

        $sql .= ") ORDER BY c.full_name ASC LIMIT {$limit}";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll() ?: [];
    }

    /** @return array<string, mixed>|null */
    public function findById(int $id): ?array
    {
        if (!$this->isEnabled()) {
            return null;
        }

        $stmt = $this->db->prepare("
            SELECT c.*, ca.address_line1, ca.city, ca.country_code
            FROM customers c
            LEFT JOIN customer_addresses ca ON ca.customer_id = c.id AND ca.is_primary = 1
            WHERE c.id = ? AND c.status = 'active'
            LIMIT 1
        ");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** @return array<string, mixed>|null */
    public function findByPhone(string $phone): ?array
    {
        if (!$this->isEnabled()) {
            return null;
        }

        $normalized = self::normalizePhone($phone);
        if ($normalized === '') {
            return null;
        }

        $stmt = $this->db->prepare("
            SELECT c.*, ca.address_line1, ca.city, ca.country_code
            FROM customers c
            LEFT JOIN customer_addresses ca ON ca.customer_id = c.id AND ca.is_primary = 1
            WHERE c.phone_normalized = ? AND c.status = 'active'
            ORDER BY c.id DESC
            LIMIT 1
        ");
        $stmt->execute([$normalized]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Find existing customer by phone or create a new one.
     *
     * @param array<string, mixed> $data
     * @return array{success:bool, customer_id?:int, customer?:array, error?:string, created?:bool}
     */
    public function findOrCreate(array $data, ?int $createdBy = null): array
    {
        if (!$this->isEnabled()) {
            return ['success' => false, 'error' => 'Customer module not available'];
        }

        $fullName = trim((string) ($data['full_name'] ?? ''));
        $phone = trim((string) ($data['phone'] ?? ''));
        $type = ($data['type'] ?? 'individual') === 'company' ? 'company' : 'individual';

        if ($fullName === '' || $phone === '') {
            return ['success' => false, 'error' => 'full_name and phone are required'];
        }

        $existing = $this->findByPhone($phone);
        if ($existing) {
            return [
                'success'     => true,
                'customer_id' => (int) $existing['id'],
                'customer'    => $existing,
                'created'     => false,
            ];
        }

        try {
            $this->db->beginTransaction();

            $code = $this->generateCustomerCode();
            $stmt = $this->db->prepare("
                INSERT INTO customers (
                    customer_code, type, full_name, phone, phone_normalized,
                    email, id_document_type, id_document_number,
                    preferred_agency_id, notes, created_by, status
                ) VALUES (
                    :customer_code, :type, :full_name, :phone, :phone_normalized,
                    :email, :id_document_type, :id_document_number,
                    :preferred_agency_id, :notes, :created_by, 'active'
                )
            ");
            $stmt->execute([
                'customer_code'       => $code,
                'type'                => $type,
                'full_name'           => $fullName,
                'phone'               => $phone,
                'phone_normalized'    => self::normalizePhone($phone),
                'email'               => ($data['email'] ?? '') !== '' ? trim((string) $data['email']) : null,
                'id_document_type'    => ($data['id_document_type'] ?? '') !== '' ? trim((string) $data['id_document_type']) : null,
                'id_document_number'  => ($data['id_document_number'] ?? '') !== '' ? trim((string) $data['id_document_number']) : null,
                'preferred_agency_id' => !empty($data['preferred_agency_id']) ? (int) $data['preferred_agency_id'] : null,
                'notes'               => ($data['notes'] ?? '') !== '' ? trim((string) $data['notes']) : null,
                'created_by'          => $createdBy,
            ]);

            $customerId = (int) $this->db->lastInsertId();

            $addressLine = trim((string) ($data['address_line1'] ?? ''));
            $city = trim((string) ($data['city'] ?? ''));
            $countryCode = strtoupper(substr(trim((string) ($data['country_code'] ?? 'CI')), 0, 2)) ?: 'CI';

            if ($addressLine !== '' && $city !== '') {
                $addr = $this->db->prepare("
                    INSERT INTO customer_addresses (
                        customer_id, label, address_line1, address_line2, city, country_code, is_primary
                    ) VALUES (
                        :customer_id, 'primary', :address_line1, :address_line2, :city, :country_code, 1
                    )
                ");
                $addr->execute([
                    'customer_id'    => $customerId,
                    'address_line1'  => $addressLine,
                    'address_line2'  => ($data['address_line2'] ?? '') !== '' ? trim((string) $data['address_line2']) : null,
                    'city'           => $city,
                    'country_code'   => $countryCode,
                ]);
            }

            $this->db->commit();

            $customer = $this->findById($customerId);

            return [
                'success'     => true,
                'customer_id' => $customerId,
                'customer'    => $customer,
                'created'     => true,
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Resolve sender customer id from parcel create payload.
     *
     * @param array<string, mixed> $post
     * @return array{success:bool, customer_id?:int, error?:string}
     */
    public function resolveSenderFromPayload(array $post, ?int $createdBy = null): array
    {
        if (!$this->isEnabled()) {
            return ['success' => false, 'error' => 'Customer module not enabled'];
        }

        if (!empty($post['sender_customer_id'])) {
            $id = (int) $post['sender_customer_id'];
            if ($this->findById($id)) {
                return ['success' => true, 'customer_id' => $id];
            }
            return ['success' => false, 'error' => 'Invalid sender_customer_id'];
        }

        return $this->findOrCreate([
            'type'                => $post['customer_type'] ?? 'individual',
            'full_name'           => $post['customer_full_name'] ?? '',
            'phone'               => $post['customer_phone'] ?? '',
            'email'               => $post['customer_email'] ?? '',
            'id_document_type'    => $post['customer_id_type'] ?? '',
            'id_document_number'  => $post['customer_id_number'] ?? '',
            'address_line1'       => $post['customer_address'] ?? '',
            'city'                => $post['customer_city'] ?? '',
            'country_code'        => $post['customer_country'] ?? 'CI',
            'preferred_agency_id' => $post['origin_agency_id'] ?? null,
        ], $createdBy);
    }

    /** @return array<string, mixed>|null */
    public function findByIdAdmin(int $id): ?array
    {
        if (!$this->hasCustomersTable()) {
            return null;
        }

        $stmt = $this->db->prepare("
            SELECT c.*, ca.address_line1, ca.address_line2, ca.city, ca.country_code, ca.state_region, ca.postal_code
            FROM customers c
            LEFT JOIN customer_addresses ca ON ca.customer_id = c.id AND ca.is_primary = 1
            WHERE c.id = ?
            LIMIT 1
        ");
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /**
     * @return array{rows: list<array<string, mixed>>, stats: array<string, int>}
     */
    public function listCustomers(string $query = '', int $limit = 100): array
    {
        if (!$this->hasCustomersTable()) {
            return ['rows' => [], 'stats' => ['total' => 0, 'active' => 0, 'blocked' => 0, 'company' => 0]];
        }

        $limit = max(1, min($limit, 500));
        $params = [];
        $where = '1=1';

        $query = trim($query);
        if ($query !== '') {
            $where .= ' AND (c.full_name LIKE :like OR c.phone LIKE :like OR c.email LIKE :like OR c.customer_code LIKE :like';
            $params['like'] = '%' . $query . '%';
            $phoneNorm = self::normalizePhone($query);
            if ($phoneNorm !== '') {
                $where .= ' OR c.phone_normalized LIKE :phone';
                $params['phone'] = '%' . $phoneNorm . '%';
            }
            $where .= ')';
        }

        $sql = "
            SELECT c.id, c.customer_code, c.type, c.full_name, c.phone, c.email, c.status, c.created_at,
                   ca.city, ca.country_code,
                   (SELECT COUNT(*) FROM parcels p WHERE p.sender_customer_id = c.id) AS shipment_count
            FROM customers c
            LEFT JOIN customer_addresses ca ON ca.customer_id = c.id AND ca.is_primary = 1
            WHERE {$where}
            ORDER BY c.created_at DESC
            LIMIT {$limit}
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll() ?: [];

        $stats = ['total' => count($rows), 'active' => 0, 'blocked' => 0, 'company' => 0];
        foreach ($rows as $row) {
            if (($row['status'] ?? '') === 'active') {
                $stats['active']++;
            }
            if (($row['status'] ?? '') === 'blocked') {
                $stats['blocked']++;
            }
            if (($row['type'] ?? '') === 'company') {
                $stats['company']++;
            }
        }

        return ['rows' => $rows, 'stats' => $stats];
    }

    /**
     * @param array<string, mixed> $data
     * @return array{success: bool, error?: string}
     */
    public function updateCustomer(int $id, array $data): array
    {
        if (!$this->isEnabled()) {
            return ['success' => false, 'error' => 'Customer module not available'];
        }

        $existing = $this->findByIdAdmin($id);
        if (!$existing) {
            return ['success' => false, 'error' => 'Customer not found'];
        }

        $fullName = trim((string) ($data['full_name'] ?? $existing['full_name']));
        $phone = trim((string) ($data['phone'] ?? $existing['phone']));
        $type = ($data['type'] ?? $existing['type']) === 'company' ? 'company' : 'individual';
        $status = in_array($data['status'] ?? $existing['status'], ['active', 'blocked', 'archived'], true)
            ? $data['status']
            : $existing['status'];

        if ($fullName === '' || $phone === '') {
            return ['success' => false, 'error' => 'full_name and phone are required'];
        }

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("
                UPDATE customers SET
                    type = ?, full_name = ?, phone = ?, phone_normalized = ?,
                    email = ?, id_document_type = ?, id_document_number = ?,
                    status = ?, notes = ?, preferred_agency_id = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $type,
                $fullName,
                $phone,
                self::normalizePhone($phone),
                ($data['email'] ?? '') !== '' ? trim((string) $data['email']) : null,
                ($data['id_document_type'] ?? '') !== '' ? trim((string) $data['id_document_type']) : null,
                ($data['id_document_number'] ?? '') !== '' ? trim((string) $data['id_document_number']) : null,
                $status,
                ($data['notes'] ?? '') !== '' ? trim((string) $data['notes']) : null,
                !empty($data['preferred_agency_id']) ? (int) $data['preferred_agency_id'] : null,
                $id,
            ]);

            $addressLine = trim((string) ($data['address_line1'] ?? $existing['address_line1'] ?? ''));
            $city = trim((string) ($data['city'] ?? $existing['city'] ?? ''));
            $countryCode = strtoupper(substr(trim((string) ($data['country_code'] ?? $existing['country_code'] ?? 'CI')), 0, 2)) ?: 'CI';

            if ($addressLine !== '' && $city !== '') {
                $check = $this->db->prepare('SELECT id FROM customer_addresses WHERE customer_id = ? AND is_primary = 1 LIMIT 1');
                $check->execute([$id]);
                $addrId = $check->fetchColumn();
                if ($addrId) {
                    $this->db->prepare("
                        UPDATE customer_addresses SET address_line1 = ?, address_line2 = ?, city = ?, country_code = ?
                        WHERE id = ?
                    ")->execute([
                        $addressLine,
                        ($data['address_line2'] ?? '') !== '' ? trim((string) $data['address_line2']) : null,
                        $city,
                        $countryCode,
                        $addrId,
                    ]);
                } else {
                    $this->db->prepare("
                        INSERT INTO customer_addresses (customer_id, label, address_line1, address_line2, city, country_code, is_primary)
                        VALUES (?, 'primary', ?, ?, ?, ?, 1)
                    ")->execute([
                        $id,
                        $addressLine,
                        ($data['address_line2'] ?? '') !== '' ? trim((string) $data['address_line2']) : null,
                        $city,
                        $countryCode,
                    ]);
                }
            }

            $this->db->commit();

            return ['success' => true];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /** @return array<string, mixed> */
    public function getCustomerStatistics(int $customerId): array
    {
        $stats = [
            'shipments_total'    => 0,
            'shipments_delivered'=> 0,
            'shipments_active'   => 0,
            'total_spent'        => 0.0,
            'payments_count'     => 0,
            'avg_parcel_value'   => 0.0,
        ];

        if (!$this->isEnabled()) {
            return $stats;
        }

        $customer = $this->findByIdAdmin($customerId);
        if (!$customer) {
            return $stats;
        }

        $stmt = $this->db->prepare("
            SELECT status, COUNT(*) AS cnt, COALESCE(SUM(quoted_price), 0) AS spent
            FROM parcels
            WHERE sender_customer_id = ?
            GROUP BY status
        ");
        $stmt->execute([$customerId]);
        $totalSpent = 0.0;
        foreach ($stmt->fetchAll() ?: [] as $row) {
            $cnt = (int) $row['cnt'];
            $stats['shipments_total'] += $cnt;
            $totalSpent += (float) $row['spent'];
            if ($row['status'] === 'delivered') {
                $stats['shipments_delivered'] = $cnt;
            }
            if (in_array($row['status'], ['in_transit', 'out_for_delivery', 'assigned', 'processing'], true)) {
                $stats['shipments_active'] += $cnt;
            }
        }
        $stats['total_spent'] = round($totalSpent, 2);
        $stats['avg_parcel_value'] = $stats['shipments_total'] > 0
            ? round($totalSpent / $stats['shipments_total'], 2)
            : 0.0;

        if ((bool) $this->db->query("SHOW TABLES LIKE 'payment_items'")->fetch()) {
            $stmtP = $this->db->prepare("
                SELECT COUNT(DISTINCT pay.id) FROM payments pay
                JOIN payment_items pi ON pi.payment_id = pay.id
                JOIN parcels par ON par.id = pi.parcel_id
                WHERE par.sender_customer_id = ?
            ");
            $stmtP->execute([$customerId]);
            $stats['payments_count'] = (int) $stmtP->fetchColumn();
        }

        return $stats;
    }

    /** @return list<array<string, mixed>> */
    public function getCustomerShipments(int $customerId, int $limit = 100): array
    {
        if (!$this->isEnabled()) {
            return [];
        }

        $limit = max(1, min($limit, 200));
        $stmt = $this->db->prepare("
            SELECT p.id, p.tracking_number, p.receiver_name, p.receiver_city, p.status,
                   p.payment_status, p.quoted_price, p.created_at, p.delivered_at,
                   oa.name AS origin_name, da.name AS destination_name
            FROM parcels p
            JOIN agencies oa ON p.origin_agency_id = oa.id
            JOIN agencies da ON p.destination_agency_id = da.id
            WHERE p.sender_customer_id = ?
            ORDER BY p.created_at DESC
            LIMIT {$limit}
        ");
        $stmt->execute([$customerId]);

        return $stmt->fetchAll() ?: [];
    }

    /** @return list<array<string, mixed>> */
    public function getCustomerHistory(int $customerId, int $limit = 100): array
    {
        if (!$this->isEnabled() || !(bool) $this->db->query("SHOW TABLES LIKE 'parcel_status_history'")->fetch()) {
            return [];
        }

        $limit = max(1, min($limit, 200));
        $stmt = $this->db->prepare("
            SELECT h.id, h.from_status, h.to_status, h.location_desc, h.notes, h.created_at,
                   p.tracking_number, p.receiver_name
            FROM parcel_status_history h
            JOIN parcels p ON p.id = h.parcel_id
            WHERE p.sender_customer_id = ?
            ORDER BY h.created_at DESC
            LIMIT {$limit}
        ");
        $stmt->execute([$customerId]);

        return $stmt->fetchAll() ?: [];
    }

    /** @return list<array<string, mixed>> */
    public function getCustomerPayments(int $customerId, int $limit = 100): array
    {
        if (!$this->isEnabled() || !(bool) $this->db->query("SHOW TABLES LIKE 'payments'")->fetch()) {
            return [];
        }

        $limit = max(1, min($limit, 200));
        $stmt = $this->db->prepare("
            SELECT DISTINCT pay.id, pay.reference, pay.amount, pay.method, pay.status, pay.paid_at, pay.created_at,
                   COUNT(pi.id) AS parcel_count
            FROM payments pay
            JOIN payment_items pi ON pi.payment_id = pay.id
            JOIN parcels par ON par.id = pi.parcel_id
            WHERE par.sender_customer_id = ?
            GROUP BY pay.id, pay.reference, pay.amount, pay.method, pay.status, pay.paid_at, pay.created_at
            ORDER BY pay.created_at DESC
            LIMIT {$limit}
        ");
        $stmt->execute([$customerId]);

        return $stmt->fetchAll() ?: [];
    }

    /** @return array<string, mixed> */
    public function getCustomerLoyalty(int $customerId): array
    {
        require_once __DIR__ . '/CustomerSchema.php';

        $stats = $this->getCustomerStatistics($customerId);
        $tier = customer_schema_loyalty_tier(
            (int) $stats['shipments_total'],
            (float) $stats['total_spent']
        );
        $points = customer_schema_loyalty_points(
            (int) $stats['shipments_delivered'],
            (float) $stats['total_spent']
        );
        $nextTier = match ($tier) {
            'bronze' => 'silver',
            'silver' => 'gold',
            'gold' => 'platinum',
            default => null,
        };
        $nextThreshold = match ($tier) {
            'bronze' => 5,
            'silver' => 15,
            'gold' => 50,
            default => null,
        };

        return [
            'tier' => $tier,
            'points' => $points,
            'next_tier' => $nextTier,
            'shipments_to_next' => $nextThreshold !== null
                ? max(0, $nextThreshold - (int) $stats['shipments_total'])
                : 0,
            'stats' => $stats,
        ];
    }

    private function generateCustomerCode(): string
    {
        return 'CUS-' . date('ym') . '-' . strtoupper(substr(uniqid(), -5));
    }
}
