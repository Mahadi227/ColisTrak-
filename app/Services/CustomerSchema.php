<?php

declare(strict_types=1);

require_once __DIR__ . '/AdminSchema.php';

function customer_schema_can_manage(): bool
{
    $role = $_SESSION['role'] ?? '';
    if (in_array($role, ['super_admin', 'admin'], true)) {
        return true;
    }

    if (!class_exists('Auth', false)) {
        require_once __DIR__ . '/../Core/Auth.php';
    }

    $auth = new Auth();

    return $auth->hasPermission('manage_users')
        || $auth->hasPermission('manage_settings')
        || $auth->hasPermission('create_parcel');
}

/** @return list<string> */
function customer_schema_statuses(): array
{
    return ['active', 'blocked', 'archived'];
}

/** @return list<string> */
function customer_schema_types(): array
{
    return ['individual', 'company'];
}

/** @return list<string> */
function customer_schema_loyalty_tiers(): array
{
    return ['bronze', 'silver', 'gold', 'platinum'];
}

function customer_schema_loyalty_tier(int $shipments, float $totalSpent): string
{
    if ($shipments >= 50 || $totalSpent >= 5000000) {
        return 'platinum';
    }
    if ($shipments >= 15 || $totalSpent >= 1500000) {
        return 'gold';
    }
    if ($shipments >= 5 || $totalSpent >= 500000) {
        return 'silver';
    }

    return 'bronze';
}

function customer_schema_loyalty_points(int $delivered, float $totalSpent): int
{
    return ($delivered * 10) + (int) floor($totalSpent / 1000);
}
