<?php

declare(strict_types=1);

require_once __DIR__ . '/AdminSchema.php';

function vehicle_schema_has_column(PDO $db, string $column): bool
{
    return admin_schema_has_column($db, 'vehicles', $column);
}

function vehicle_schema_type_column(PDO $db): string
{
    if (vehicle_schema_has_column($db, 'vehicle_type')) {
        return 'vehicle_type';
    }
    return 'type';
}

function vehicle_schema_ensure_tables(PDO $db): void
{
    static $done = false;
    if ($done) {
        return;
    }

    $migration = dirname(__DIR__, 2) . '/database/migrations/009_vehicle_operations.sql';
    if (is_readable($migration)) {
        $sql = file_get_contents($migration);
        if ($sql !== false) {
            foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
                if ($statement === '' || str_starts_with($statement, '--')) {
                    continue;
                }
                try {
                    $db->exec($statement);
                } catch (PDOException $e) {
                    // ignore
                }
            }
        }
    }

    if (!vehicle_schema_has_column($db, 'odometer_km')) {
        try {
            $db->exec('ALTER TABLE vehicles ADD COLUMN odometer_km INT UNSIGNED NULL AFTER capacity_m3');
        } catch (PDOException $e) {
            // ignore
        }
    }

    if (!vehicle_schema_has_column($db, 'brand')) {
        try {
            $db->exec('ALTER TABLE vehicles ADD COLUMN brand VARCHAR(50) NULL AFTER ' . vehicle_schema_type_column($db));
        } catch (PDOException $e) {
            // ignore
        }
    }

    $done = true;
}

/** @return array{clause: string, params: array<int, mixed>} */
function vehicle_schema_scope(): array
{
    $role = $_SESSION['role'] ?? '';
    $agencyId = isset($_SESSION['agency_id']) ? (int) $_SESSION['agency_id'] : null;

    if (in_array($role, ['super_admin', 'admin'], true) || !$agencyId) {
        return ['clause' => '', 'params' => []];
    }

    return ['clause' => ' AND v.agency_id = ?', 'params' => [$agencyId]];
}

function vehicle_schema_can_manage(): bool
{
    $role = $_SESSION['role'] ?? '';
    if (in_array($role, ['super_admin', 'admin'], true)) {
        return true;
    }

    if (!class_exists('Auth', false)) {
        require_once __DIR__ . '/../Core/Auth.php';
    }

    return (new Auth())->hasPermission('manage_fleet');
}
