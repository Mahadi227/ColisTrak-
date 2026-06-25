<?php

declare(strict_types=1);

require_once __DIR__ . '/AdminSchema.php';

function route_schema_ensure_tables(PDO $db): void
{
    static $done = false;
    if ($done) {
        return;
    }

    $migration = dirname(__DIR__, 2) . '/database/migrations/010_network_routes.sql';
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

function route_schema_can_manage(): bool
{
    $role = $_SESSION['role'] ?? '';
    if (in_array($role, ['super_admin', 'admin'], true)) {
        return true;
    }

    if (!class_exists('Auth', false)) {
        require_once __DIR__ . '/../Core/Auth.php';
    }

    return (new Auth())->hasPermission('manage_settings');
}

/** @return list<string> */
function route_schema_statuses(): array
{
    return ['active', 'inactive', 'planned'];
}

/** @return list<string> */
function route_schema_road_types(): array
{
    return ['highway', 'national', 'urban', 'mixed'];
}

/** @return list<string> */
function route_schema_cost_types(): array
{
    return ['operating', 'fuel', 'toll', 'labor', 'other'];
}
