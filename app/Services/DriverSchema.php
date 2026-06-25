<?php

declare(strict_types=1);

require_once __DIR__ . '/AdminSchema.php';

function driver_schema_ensure_tables(PDO $db): void
{
    static $done = false;
    if ($done) {
        return;
    }

    $migration = dirname(__DIR__, 2) . '/database/migrations/010_driver_management.sql';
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

    $done = true;
}

/** @return array{clause: string, params: array<int, mixed>} */
function driver_schema_scope(): array
{
    $role = $_SESSION['role'] ?? '';
    $agencyId = isset($_SESSION['agency_id']) ? (int) $_SESSION['agency_id'] : null;

    if (in_array($role, ['super_admin', 'admin'], true) || !$agencyId) {
        return ['clause' => '', 'params' => []];
    }

    return ['clause' => ' AND u.agency_id = ?', 'params' => [$agencyId]];
}

function driver_schema_can_manage(): bool
{
    $role = $_SESSION['role'] ?? '';
    if (in_array($role, ['super_admin', 'admin'], true)) {
        return true;
    }

    if (!class_exists('Auth', false)) {
        require_once __DIR__ . '/../Core/Auth.php';
    }

    return (new Auth())->hasPermission('manage_fleet')
        || (new Auth())->hasPermission('manage_users');
}

/** @return list<string> */
function driver_schema_role_names(): array
{
    return ['chauffeur', 'driver'];
}

function driver_schema_role_clause(PDO $db): string
{
    static $clause = null;
    if ($clause !== null) {
        return $clause;
    }

    $roles = driver_schema_role_names();
    $hasSlug = admin_schema_has_column($db, 'roles', 'slug');
    if ($hasSlug) {
        $placeholders = implode(',', array_fill(0, count($roles), '?'));
        $clause = "(r.name IN ({$placeholders}) OR r.slug IN ({$placeholders}))";
    } else {
        $placeholders = implode(',', array_fill(0, count($roles), '?'));
        $clause = "r.name IN ({$placeholders})";
    }

    return $clause;
}

/** @return array<int, mixed> */
function driver_schema_role_params(): array
{
    $roles = driver_schema_role_names();
    return array_merge($roles, $roles);
}
