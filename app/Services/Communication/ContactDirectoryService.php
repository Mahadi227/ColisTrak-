<?php

declare(strict_types=1);

namespace App\Services\Communication;

require_once __DIR__ . '/CommSchema.php';
require_once __DIR__ . '/CommPermission.php';
require_once __DIR__ . '/../AdminSchema.php';

final class ContactDirectoryService
{
    /**
     * @return list<array<string, mixed>>
     */
    public static function search(
        \PDO $db,
        int $userId,
        string $roleSlug,
        ?int $agencyId,
        string $query = '',
        string $type = '',
        int $limit = 40
    ): array {
        CommSchema::ensureTables($db);
        $query = trim($query);
        $results = [];

        if ($type === '' || $type === 'employee') {
            $results = array_merge($results, self::searchEmployees($db, $agencyId, $roleSlug, $query, $limit));
        }
        if ($type === '' || $type === 'driver') {
            $results = array_merge($results, self::searchDrivers($db, $agencyId, $roleSlug, $query, $limit));
        }
        if ($type === '' || $type === 'customer') {
            $results = array_merge($results, self::searchCustomers($db, $query, $limit));
        }

        return array_slice($results, 0, $limit);
    }

    /** @return list<array<string, mixed>> */
    private static function searchEmployees(\PDO $db, ?int $agencyId, string $roleSlug, string $query, int $limit): array
    {
        if (!admin_schema_has_table($db, 'users')) {
            return [];
        }

        $sql = "
            SELECT u.id, u.first_name, u.last_name, u.email, u.phone, r.name AS role_name, u.agency_id
            FROM users u
            JOIN roles r ON r.id = u.role_id
            WHERE u.status = 'active'
              AND r.name NOT IN ('chauffeur', 'driver', 'client')
        ";
        $params = [];

        if ($agencyId && !in_array($roleSlug, ['super_admin', 'admin'], true)) {
            $sql .= ' AND (u.agency_id = ? OR u.agency_id IS NULL)';
            $params[] = $agencyId;
        }

        if ($query !== '') {
            $sql .= ' AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
            $like = '%' . $query . '%';
            array_push($params, $like, $like, $like, $like);
        }

        $sql .= ' ORDER BY u.last_name, u.first_name LIMIT ' . (int) $limit;
        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return array_map(static function (array $row): array {
            return [
                'type' => 'employee',
                'id' => (int) $row['id'],
                'name' => trim($row['first_name'] . ' ' . $row['last_name']),
                'email' => (string) ($row['email'] ?? ''),
                'phone' => (string) ($row['phone'] ?? ''),
                'role' => (string) ($row['role_name'] ?? ''),
                'agency_id' => isset($row['agency_id']) ? (int) $row['agency_id'] : null,
            ];
        }, $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: []);
    }

    /** @return list<array<string, mixed>> */
    private static function searchDrivers(\PDO $db, ?int $agencyId, string $roleSlug, string $query, int $limit): array
    {
        if (!admin_schema_has_table($db, 'users')) {
            return [];
        }

        $sql = "
            SELECT u.id, u.first_name, u.last_name, u.email, u.phone, u.agency_id
            FROM users u
            JOIN roles r ON r.id = u.role_id
            WHERE u.status = 'active' AND r.name IN ('chauffeur', 'driver')
        ";
        $params = [];

        if ($agencyId && !in_array($roleSlug, ['super_admin', 'admin'], true)) {
            $sql .= ' AND u.agency_id = ?';
            $params[] = $agencyId;
        }

        if ($query !== '') {
            $sql .= ' AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.phone LIKE ?)';
            $like = '%' . $query . '%';
            array_push($params, $like, $like, $like);
        }

        $sql .= ' ORDER BY u.last_name LIMIT ' . (int) $limit;
        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return array_map(static function (array $row): array {
            return [
                'type' => 'driver',
                'id' => (int) $row['id'],
                'name' => trim($row['first_name'] . ' ' . $row['last_name']),
                'email' => (string) ($row['email'] ?? ''),
                'phone' => (string) ($row['phone'] ?? ''),
                'agency_id' => isset($row['agency_id']) ? (int) $row['agency_id'] : null,
            ];
        }, $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: []);
    }

    /** @return list<array<string, mixed>> */
    private static function searchCustomers(\PDO $db, string $query, int $limit): array
    {
        if (!admin_schema_has_table($db, 'customers')) {
            return [];
        }

        $sql = 'SELECT id, name, phone, email FROM customers WHERE 1=1';
        $params = [];

        if ($query !== '') {
            $sql .= ' AND (name LIKE ? OR phone LIKE ? OR email LIKE ?)';
            $like = '%' . $query . '%';
            array_push($params, $like, $like, $like);
        }

        $sql .= ' ORDER BY name LIMIT ' . (int) $limit;
        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return array_map(static function (array $row): array {
            return [
                'type' => 'customer',
                'id' => (int) $row['id'],
                'name' => (string) ($row['name'] ?? ''),
                'email' => (string) ($row['email'] ?? ''),
                'phone' => (string) ($row['phone'] ?? ''),
            ];
        }, $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: []);
    }
}
