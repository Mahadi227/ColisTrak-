<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Cashier portal — payments only; never modifies parcel delivery status.
 */
final class CashierPortalService
{
    /** @var list<string> */
    public const ACCESS_ROLES = ['cashier', 'caissier'];

    public static function canAccessPortal(string $roleSlug): bool
    {
        return in_array($roleSlug, self::ACCESS_ROLES, true);
    }

    /**
     * @return array{agency_id: int, agency: array<string, mixed>}|null
     */
    public static function resolveAgencyContext(\PDO $db, int $agencyId): ?array
    {
        if ($agencyId <= 0) {
            return null;
        }

        $stmt = $db->prepare('SELECT * FROM agencies WHERE id = ? AND is_active = 1 LIMIT 1');
        $stmt->execute([$agencyId]);
        $agency = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $agency ? ['agency_id' => $agencyId, 'agency' => $agency] : null;
    }

    public static function ensureTables(\PDO $db): void
    {
        $migration = dirname(__DIR__, 2) . '/database/migrations/024_cashier_portal.sql';
        if (!is_readable($migration)) {
            return;
        }

        $sql = file_get_contents($migration);
        if ($sql === false) {
            return;
        }

        foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
            if ($statement === '' || str_starts_with($statement, '--')) {
                continue;
            }
            if (!preg_match('/CREATE TABLE/i', $statement)) {
                continue;
            }
            try {
                $db->exec($statement);
            } catch (\Throwable) {
            }
        }
    }

    /** @return array{clause: string, params: array<int, mixed>} */
    public static function parcelScope(int $agencyId): array
    {
        return [
            'clause' => ' AND (p.origin_agency_id = ? OR p.destination_agency_id = ? OR p.current_agency_id = ?)',
            'params' => [$agencyId, $agencyId, $agencyId],
        ];
    }

    private static function scalar(\PDO $db, string $sql, array $params = []): float
    {
        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return (float) $stmt->fetchColumn();
    }

    private static function scalarInt(\PDO $db, string $sql, array $params = []): int
    {
        return (int) self::scalar($db, $sql, $params);
    }

    /** @return array<string, int|float> */
    public static function dashboardKpis(\PDO $db, int $agencyId): array
    {
        self::ensureTables($db);

        $today = self::scalar($db, "
            SELECT COALESCE(SUM(amount), 0) FROM payments
            WHERE agency_id = ? AND status = 'completed' AND DATE(COALESCE(paid_at, created_at)) = CURDATE()
        ", [$agencyId]);

        $countToday = self::scalarInt($db, "
            SELECT COUNT(*) FROM payments
            WHERE agency_id = ? AND status = 'completed' AND DATE(COALESCE(paid_at, created_at)) = CURDATE()
        ", [$agencyId]);

        $cashToday = self::scalar($db, "
            SELECT COALESCE(SUM(amount), 0) FROM payments
            WHERE agency_id = ? AND status = 'completed' AND method = 'cash'
              AND DATE(COALESCE(paid_at, created_at)) = CURDATE()
        ", [$agencyId]);

        $pendingRefunds = 0;
        if (self::hasTable($db, 'refund_requests')) {
            $pendingRefunds = self::scalarInt($db, "
                SELECT COUNT(*) FROM refund_requests WHERE agency_id = ? AND status = 'pending'
            ", [$agencyId]);
        }

        $unpaidParcels = 0;
        if (self::hasColumn($db, 'parcels', 'payment_status')) {
            $ps = self::parcelScope($agencyId);
            $unpaidParcels = self::scalarInt($db, "
                SELECT COUNT(*) FROM parcels p
                WHERE p.payment_status IN ('unpaid', 'partial'){$ps['clause']}
            ", $ps['params']);
        }

        return [
            'collected_today' => $today,
            'payments_today' => $countToday,
            'cash_today' => $cashToday,
            'pending_refunds' => $pendingRefunds,
            'unpaid_parcels' => $unpaidParcels,
        ];
    }

    /** @return array<string, mixed>|null */
    public static function lookupParcelForPayment(\PDO $db, int $agencyId, string $code): ?array
    {
        $code = trim($code);
        if ($code === '') {
            return null;
        }

        $ps = self::parcelScope($agencyId);
        $hasBarcode = self::hasColumn($db, 'parcels', 'barcode_value');
        $priceCol = self::hasColumn($db, 'parcels', 'quoted_price') ? 'p.quoted_price' : '0';
        $payCol = self::hasColumn($db, 'parcels', 'payment_status') ? 'p.payment_status' : "'unpaid'";

        $sql = "
            SELECT p.id, p.tracking_number, p.receiver_name, p.receiver_phone,
                   {$priceCol} AS amount_due, {$payCol} AS payment_status, p.status AS delivery_status
            FROM parcels p
            WHERE (p.tracking_number = ?" . ($hasBarcode ? ' OR p.barcode_value = ?' : '') . "){$ps['clause']}
            LIMIT 1
        ";
        $params = $hasBarcode ? [$code, $code] : [$code];
        $params = array_merge($params, $ps['params']);

        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * @param list<int> $parcelIds
     * @return array{success: bool, payment_id?: int, reference?: string, error?: string}
     */
    public static function receivePayment(
        \PDO $db,
        int $agencyId,
        int $cashierId,
        float $amount,
        string $method,
        array $parcelIds,
        ?string $transactionRef = null,
        ?string $notes = null
    ): array {
        if (!self::hasTable($db, 'payments')) {
            return ['success' => false, 'error' => 'Payments module not installed'];
        }

        $allowed = ['cash', 'mobile_money', 'card', 'bank_transfer'];
        if (!in_array($method, $allowed, true)) {
            return ['success' => false, 'error' => 'Invalid payment method'];
        }

        if ($amount <= 0) {
            return ['success' => false, 'error' => 'Invalid amount'];
        }

        $parcelIds = array_values(array_filter(array_map('intval', $parcelIds)));
        if ($parcelIds === []) {
            return ['success' => false, 'error' => 'At least one parcel required'];
        }

        $ps = self::parcelScope($agencyId);
        $placeholders = implode(',', array_fill(0, count($parcelIds), '?'));
        $stmt = $db->prepare("
            SELECT p.id FROM parcels p
            WHERE p.id IN ({$placeholders}){$ps['clause']}
        ");
        $stmt->execute(array_merge($parcelIds, $ps['params']));
        $validIds = array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN) ?: []);

        if (count($validIds) !== count($parcelIds)) {
            return ['success' => false, 'error' => 'One or more parcels are not in your agency scope'];
        }

        $currencyId = self::defaultCurrencyId($db);
        $reference = 'PAY-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));

        $db->beginTransaction();
        try {
            $stmt = $db->prepare('
                INSERT INTO payments (reference, agency_id, currency_id, amount, method, status, transaction_ref, received_by, paid_at, notes)
                VALUES (?, ?, ?, ?, ?, \'completed\', ?, ?, NOW(), ?)
            ');
            $stmt->execute([$reference, $agencyId, $currencyId, $amount, $method, $transactionRef, $cashierId, $notes]);
            $paymentId = (int) $db->lastInsertId();

            if (self::hasTable($db, 'payment_items')) {
                $itemAmt = round($amount / count($validIds), 2);
                $itemStmt = $db->prepare('INSERT INTO payment_items (payment_id, parcel_id, amount) VALUES (?, ?, ?)');
                foreach ($validIds as $pid) {
                    $itemStmt->execute([$paymentId, $pid, $itemAmt]);
                }
            }

            if (self::hasColumn($db, 'parcels', 'payment_status')) {
                $upd = $db->prepare('UPDATE parcels SET payment_status = \'paid\' WHERE id = ?');
                foreach ($validIds as $pid) {
                    $upd->execute([$pid]);
                }
            }

            if (self::hasTable($db, 'cashier_receipts')) {
                $rcp = 'RCP-' . $reference;
                $db->prepare('INSERT INTO cashier_receipts (payment_id, receipt_number, agency_id, issued_by) VALUES (?, ?, ?, ?)')
                    ->execute([$paymentId, $rcp, $agencyId, $cashierId]);
            }

            $db->commit();

            return ['success' => true, 'payment_id' => $paymentId, 'reference' => $reference];
        } catch (\Throwable $e) {
            $db->rollBack();

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /** @return array{success: bool, invoice_id?: int, invoice_number?: string, error?: string} */
    public static function generateInvoice(\PDO $db, int $agencyId, int $paymentId, int $cashierId): array
    {
        if (!self::hasTable($db, 'invoices')) {
            return ['success' => false, 'error' => 'Invoices module not installed'];
        }

        $stmt = $db->prepare('SELECT * FROM payments WHERE id = ? AND agency_id = ? AND status = \'completed\' LIMIT 1');
        $stmt->execute([$paymentId, $agencyId]);
        $payment = $stmt->fetch(\PDO::FETCH_ASSOC);
        if (!$payment) {
            return ['success' => false, 'error' => 'Payment not found'];
        }

        $existing = $db->prepare('SELECT id, invoice_number FROM invoices WHERE payment_id = ? LIMIT 1');
        $existing->execute([$paymentId]);
        $row = $existing->fetch(\PDO::FETCH_ASSOC);
        if ($row) {
            return ['success' => true, 'invoice_id' => (int) $row['id'], 'invoice_number' => $row['invoice_number']];
        }

        $invoiceNumber = 'INV-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));
        $amount = (float) $payment['amount'];
        $currencyId = (int) $payment['currency_id'];

        $db->prepare('
            INSERT INTO invoices (invoice_number, payment_id, agency_id, currency_id, subtotal, tax_amount, total_amount)
            VALUES (?, ?, ?, ?, ?, 0, ?)
        ')->execute([$invoiceNumber, $paymentId, $agencyId, $currencyId, $amount, $amount]);

        return ['success' => true, 'invoice_id' => (int) $db->lastInsertId(), 'invoice_number' => $invoiceNumber];
    }

    /** @return list<array<string, mixed>> */
    public static function paymentHistory(\PDO $db, int $agencyId, ?string $q = null, int $limit = 100): array
    {
        if (!self::hasTable($db, 'payments')) {
            return [];
        }

        $sql = "
            SELECT pay.*, CONCAT(u.first_name, ' ', u.last_name) AS cashier_name
            FROM payments pay
            LEFT JOIN users u ON u.id = pay.received_by
            WHERE pay.agency_id = ?
        ";
        $params = [$agencyId];

        if ($q !== null && $q !== '') {
            $sql .= ' AND (pay.reference LIKE ? OR pay.transaction_ref LIKE ?)';
            $like = '%' . $q . '%';
            $params[] = $like;
            $params[] = $like;
        }

        $sql .= ' ORDER BY pay.created_at DESC LIMIT ' . max(1, min($limit, 200));

        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    }

    /** @return array<string, mixed>|null */
    public static function getPaymentDetail(\PDO $db, int $agencyId, int $paymentId): ?array
    {
        $stmt = $db->prepare('
            SELECT pay.*, CONCAT(u.first_name, \' \', u.last_name) AS cashier_name
            FROM payments pay
            LEFT JOIN users u ON u.id = pay.received_by
            WHERE pay.id = ? AND pay.agency_id = ?
            LIMIT 1
        ');
        $stmt->execute([$paymentId, $agencyId]);
        $payment = $stmt->fetch(\PDO::FETCH_ASSOC);
        if (!$payment) {
            return null;
        }

        $items = [];
        if (self::hasTable($db, 'payment_items')) {
            $istmt = $db->prepare('
                SELECT pi.*, p.tracking_number, p.receiver_name
                FROM payment_items pi
                JOIN parcels p ON p.id = pi.parcel_id
                WHERE pi.payment_id = ?
            ');
            $istmt->execute([$paymentId]);
            $items = $istmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        }

        $payment['items'] = $items;

        if (self::hasTable($db, 'cashier_receipts')) {
            $rstmt = $db->prepare('SELECT receipt_number, issued_at FROM cashier_receipts WHERE payment_id = ? LIMIT 1');
            $rstmt->execute([$paymentId]);
            $payment['receipt'] = $rstmt->fetch(\PDO::FETCH_ASSOC) ?: null;
        }

        if (self::hasTable($db, 'invoices')) {
            $inv = $db->prepare('SELECT invoice_number, issued_at, total_amount FROM invoices WHERE payment_id = ? LIMIT 1');
            $inv->execute([$paymentId]);
            $payment['invoice'] = $inv->fetch(\PDO::FETCH_ASSOC) ?: null;
        }

        return $payment;
    }

    /**
     * @param array<string, mixed> $data
     * @return array{success: bool, id?: int, error?: string}
     */
    public static function createRefundRequest(\PDO $db, int $agencyId, int $userId, array $data): array
    {
        self::ensureTables($db);
        if (!self::hasTable($db, 'refund_requests')) {
            return ['success' => false, 'error' => 'Refund module not installed'];
        }

        $paymentId = (int) ($data['payment_id'] ?? 0);
        $amount = (float) ($data['amount'] ?? 0);
        $reason = trim((string) ($data['reason'] ?? ''));

        if ($paymentId <= 0 || $amount <= 0 || $reason === '') {
            return ['success' => false, 'error' => 'Invalid refund request'];
        }

        $chk = $db->prepare('SELECT id FROM payments WHERE id = ? AND agency_id = ? AND status = \'completed\' LIMIT 1');
        $chk->execute([$paymentId, $agencyId]);
        if (!$chk->fetch()) {
            return ['success' => false, 'error' => 'Payment not found'];
        }

        $stmt = $db->prepare('
            INSERT INTO refund_requests (agency_id, payment_id, amount, reason, status, requested_by)
            VALUES (?, ?, ?, ?, \'pending\', ?)
        ');
        $stmt->execute([$agencyId, $paymentId, $amount, $reason, $userId]);

        return ['success' => true, 'id' => (int) $db->lastInsertId()];
    }

    /** @return list<array<string, mixed>> */
    public static function listRefundRequests(\PDO $db, int $agencyId, ?string $status = null): array
    {
        self::ensureTables($db);
        if (!self::hasTable($db, 'refund_requests')) {
            return [];
        }

        $sql = '
            SELECT rr.*, pay.reference AS payment_reference
            FROM refund_requests rr
            JOIN payments pay ON pay.id = rr.payment_id
            WHERE rr.agency_id = ?
        ';
        $params = [$agencyId];

        if ($status !== null && $status !== '' && $status !== 'all') {
            $sql .= ' AND rr.status = ?';
            $params[] = $status;
        }

        $sql .= ' ORDER BY rr.created_at DESC LIMIT 100';

        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    }

    /** @return array<string, mixed>|null */
    public static function openRegisterSession(\PDO $db, int $agencyId, int $cashierId, float $openingFloat): ?array
    {
        self::ensureTables($db);
        if (!self::hasTable($db, 'cash_register_sessions')) {
            return null;
        }

        $existing = $db->prepare('
            SELECT * FROM cash_register_sessions
            WHERE agency_id = ? AND cashier_id = ? AND status = \'open\'
            LIMIT 1
        ');
        $existing->execute([$agencyId, $cashierId]);
        if ($row = $existing->fetch(\PDO::FETCH_ASSOC)) {
            return $row;
        }

        $db->prepare('
            INSERT INTO cash_register_sessions (agency_id, cashier_id, opening_float, status)
            VALUES (?, ?, ?, \'open\')
        ')->execute([$agencyId, $cashierId, $openingFloat]);

        $id = (int) $db->lastInsertId();
        $stmt = $db->prepare('SELECT * FROM cash_register_sessions WHERE id = ?');
        $stmt->execute([$id]);

        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }

    /** @return array<string, mixed>|null */
    public static function currentRegisterSession(\PDO $db, int $agencyId, int $cashierId): ?array
    {
        self::ensureTables($db);
        if (!self::hasTable($db, 'cash_register_sessions')) {
            return null;
        }

        $stmt = $db->prepare('
            SELECT * FROM cash_register_sessions
            WHERE agency_id = ? AND cashier_id = ? AND status = \'open\'
            ORDER BY opened_at DESC LIMIT 1
        ');
        $stmt->execute([$agencyId, $cashierId]);

        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * @return array{success: bool, session?: array<string, mixed>, error?: string}
     */
    public static function closeRegisterSession(
        \PDO $db,
        int $agencyId,
        int $cashierId,
        float $closingCash,
        ?string $notes = null
    ): array {
        $session = self::currentRegisterSession($db, $agencyId, $cashierId);
        if (!$session) {
            return ['success' => false, 'error' => 'No open register session'];
        }

        $sessionId = (int) $session['id'];
        $openedAt = (string) $session['opened_at'];

        $expected = (float) ($session['opening_float'] ?? 0) + self::scalar($db, "
            SELECT COALESCE(SUM(amount), 0) FROM payments
            WHERE agency_id = ? AND received_by = ? AND method = 'cash' AND status = 'completed'
              AND paid_at >= ? AND paid_at <= NOW()
        ", [$agencyId, $cashierId, $openedAt]);

        $variance = round($closingCash - $expected, 2);

        $db->prepare('
            UPDATE cash_register_sessions
            SET status = \'closed\', closed_at = NOW(), closing_cash = ?, expected_cash = ?, variance = ?, notes = ?
            WHERE id = ? AND agency_id = ?
        ')->execute([$closingCash, $expected, $variance, $notes, $sessionId, $agencyId]);

        $stmt = $db->prepare('SELECT * FROM cash_register_sessions WHERE id = ?');
        $stmt->execute([$sessionId]);

        return ['success' => true, 'session' => $stmt->fetch(\PDO::FETCH_ASSOC) ?: []];
    }

    /** @return array<string, mixed> */
    public static function dailyClosingReport(\PDO $db, int $agencyId, ?string $date = null): array
    {
        $date = $date ?? date('Y-m-d');

        $total = self::scalar($db, "
            SELECT COALESCE(SUM(amount), 0) FROM payments
            WHERE agency_id = ? AND status = 'completed' AND DATE(COALESCE(paid_at, created_at)) = ?
        ", [$agencyId, $date]);

        $byMethod = [];
        if (self::hasTable($db, 'payments')) {
            $stmt = $db->prepare("
                SELECT method, COUNT(*) AS cnt, SUM(amount) AS total
                FROM payments
                WHERE agency_id = ? AND status = 'completed' AND DATE(COALESCE(paid_at, created_at)) = ?
                GROUP BY method
            ");
            $stmt->execute([$agencyId, $date]);
            $byMethod = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        }

        $count = self::scalarInt($db, "
            SELECT COUNT(*) FROM payments
            WHERE agency_id = ? AND status = 'completed' AND DATE(COALESCE(paid_at, created_at)) = ?
        ", [$agencyId, $date]);

        return [
            'date' => $date,
            'total_collected' => $total,
            'payment_count' => $count,
            'by_method' => $byMethod,
        ];
    }

    /** @return array<string, mixed> */
    public static function reportsSummary(\PDO $db, int $agencyId, int $days = 7): array
    {
        $days = max(1, min($days, 90));

        return [
            'days' => $days,
            'total' => self::scalar($db, "
                SELECT COALESCE(SUM(amount), 0) FROM payments
                WHERE agency_id = ? AND status = 'completed'
                  AND COALESCE(paid_at, created_at) >= DATE_SUB(NOW(), INTERVAL {$days} DAY)
            ", [$agencyId]),
            'count' => self::scalarInt($db, "
                SELECT COUNT(*) FROM payments
                WHERE agency_id = ? AND status = 'completed'
                  AND COALESCE(paid_at, created_at) >= DATE_SUB(NOW(), INTERVAL {$days} DAY)
            ", [$agencyId]),
            'refunds_pending' => self::hasTable($db, 'refund_requests')
                ? self::scalarInt($db, 'SELECT COUNT(*) FROM refund_requests WHERE agency_id = ? AND status = \'pending\'', [$agencyId])
                : 0,
        ];
    }

    private static function defaultCurrencyId(\PDO $db): int
    {
        try {
            $id = $db->query('SELECT id FROM currencies ORDER BY id LIMIT 1')->fetchColumn();

            return $id ? (int) $id : 1;
        } catch (\Throwable) {
            return 1;
        }
    }

    private static function hasTable(\PDO $db, string $table): bool
    {
        try {
            return (bool) $db->query('SHOW TABLES LIKE ' . $db->quote($table))->fetch();
        } catch (\Throwable) {
            return false;
        }
    }

    private static function hasColumn(\PDO $db, string $table, string $column): bool
    {
        try {
            return (bool) $db->query("SHOW COLUMNS FROM {$table} LIKE " . $db->quote($column))->fetch();
        } catch (\Throwable) {
            return false;
        }
    }
}
