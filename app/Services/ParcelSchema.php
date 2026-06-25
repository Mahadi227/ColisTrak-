<?php

declare(strict_types=1);

require_once __DIR__ . '/AdminSchema.php';

function parcel_schema_has_column(PDO $db, string $column): bool
{
    return admin_schema_has_column($db, 'parcels', $column);
}

/** SQL expression for receiver_city (column or NULL alias when missing). */
function parcel_schema_receiver_city_sql(PDO $db, string $alias = 'p'): string
{
    $alias = str_replace('`', '', $alias);
    if (parcel_schema_has_column($db, 'receiver_city')) {
        return $alias . '.receiver_city';
    }

    return 'NULL AS receiver_city';
}

/** Common parcel columns for driver mission / route queries. */
function parcel_schema_driver_parcel_select(PDO $db, string $alias = 'p'): string
{
    $alias = str_replace('`', '', $alias);
    $city = parcel_schema_receiver_city_sql($db, $alias);

    return implode(', ', [
        $alias . '.id',
        $alias . '.tracking_number',
        $alias . '.status',
        $alias . '.receiver_name',
        $alias . '.receiver_address',
        $city,
        $alias . '.receiver_phone',
    ]);
}
