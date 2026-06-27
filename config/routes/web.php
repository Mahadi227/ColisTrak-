<?php

declare(strict_types=1);

/**
 * Web route manifest — security requirements per portal module.
 *
 * @return array<string, array{portal: string, auth: bool, no_cache?: bool, permission?: string}>
 */
return [
    'admin' => [
        'portal'    => 'admin',
        'auth'      => true,
        'no_cache'  => true,
        'bootstrap' => 'public/includes/admin_layout.php',
        'init'      => 'admin_page_init',
    ],
    'driver' => [
        'portal'    => 'driver',
        'auth'      => true,
        'no_cache'  => true,
        'bootstrap' => 'public/driver/_bootstrap.php',
        'init'      => 'driver_page_init',
    ],
    'agent' => [
        'portal'    => 'agent',
        'auth'      => true,
        'no_cache'  => true,
        'bootstrap' => 'public/includes/agent_layout.php',
        'init'      => 'agent_page_init',
    ],
    'branch' => [
        'portal'    => 'branch',
        'auth'      => true,
        'no_cache'  => true,
        'bootstrap' => 'public/includes/branch_layout.php',
        'init'      => 'branch_page_init',
    ],
    'cashier' => [
        'portal'    => 'cashier',
        'auth'      => true,
        'no_cache'  => true,
        'bootstrap' => 'public/includes/cashier_layout.php',
        'init'      => 'cashier_page_init',
    ],
    'warehouse' => [
        'portal'    => 'warehouse',
        'auth'      => true,
        'no_cache'  => true,
        'bootstrap' => 'public/includes/warehouse_layout.php',
        'init'      => 'warehouse_page_init',
    ],
    'communication' => [
        'portal'    => 'communication',
        'auth'      => true,
        'no_cache'  => true,
        'bootstrap' => 'public/communication/_bootstrap.php',
        'init'      => 'comm_page_init',
    ],
    'guest' => [
        'portal'    => 'guest',
        'auth'      => false,
        'bootstrap' => 'public/_security_bootstrap.php',
    ],
];
