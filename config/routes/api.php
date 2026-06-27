<?php

declare(strict_types=1);

/**
 * API route manifest — security pipeline per endpoint group.
 *
 * @return array<string, array{auth: bool, portal?: string, admin?: bool, rate_limit?: string, csrf?: bool, bootstrap: string}>
 */
return [
    'admin' => [
        'auth'       => true,
        'admin'      => true,
        'rate_limit' => 'api',
        'csrf'       => true,
        'bootstrap'  => 'public/api/_admin_guard.php',
    ],
    'driver' => [
        'auth'       => true,
        'portal'     => 'driver',
        'rate_limit' => 'api',
        'csrf'       => true,
        'bootstrap'  => 'public/api/_api_bootstrap.php',
    ],
    'agent' => [
        'auth'       => true,
        'portal'     => 'agent',
        'rate_limit' => 'api',
        'csrf'       => true,
        'bootstrap'  => 'public/api/_api_bootstrap.php',
    ],
    'branch' => [
        'auth'       => true,
        'portal'     => 'branch',
        'rate_limit' => 'api',
        'csrf'       => true,
        'bootstrap'  => 'public/api/_api_bootstrap.php',
    ],
    'cashier' => [
        'auth'       => true,
        'portal'     => 'cashier',
        'rate_limit' => 'api',
        'csrf'       => true,
        'bootstrap'  => 'public/api/_api_bootstrap.php',
    ],
    'warehouse_portal' => [
        'auth'       => true,
        'portal'     => 'warehouse',
        'rate_limit' => 'api',
        'csrf'       => true,
        'bootstrap'  => 'public/api/_api_bootstrap.php',
    ],
    'communication' => [
        'auth'       => false,
        'rate_limit' => 'api',
        'csrf'       => false,
        'bootstrap'  => 'public/api/v1/_bootstrap.php',
    ],
    'profile' => [
        'auth'       => true,
        'rate_limit' => 'api',
        'csrf'       => true,
        'bootstrap'  => 'public/api/_api_bootstrap.php',
    ],
    'maps' => [
        'auth'       => true,
        'rate_limit' => 'api',
        'csrf'       => true,
        'bootstrap'  => 'public/api/_api_bootstrap.php',
    ],
    'gps_device' => [
        'auth'       => false,
        'rate_limit' => 'api',
        'csrf'       => false,
        'bootstrap'  => 'public/api/gps.php',
    ],
];
