<?php

declare(strict_types=1);

/**
 * Permission catalog — source of truth for seeding and documentation.
 *
 * @return array<string, array{slug: string, module: string, description: string}>
 */
return [
    'manage_users' => [
        'slug' => 'manage_users',
        'module' => 'admin',
        'description' => 'Create and manage staff accounts',
    ],
    'manage_agencies' => [
        'slug' => 'manage_agencies',
        'module' => 'admin',
        'description' => 'Manage agencies and network structure',
    ],
    'manage_fleet' => [
        'slug' => 'manage_fleet',
        'module' => 'fleet',
        'description' => 'Manage vehicles and fleet operations',
    ],
    'manage_warehouses' => [
        'slug' => 'manage_warehouses',
        'module' => 'warehouse',
        'description' => 'Manage warehouse operations',
    ],
    'create_parcel' => [
        'slug' => 'create_parcel',
        'module' => 'parcels',
        'description' => 'Register new parcels',
    ],
    'update_parcel_status' => [
        'slug' => 'update_parcel_status',
        'module' => 'parcels',
        'description' => 'Update parcel lifecycle status',
    ],
    'delete_parcel' => [
        'slug' => 'delete_parcel',
        'module' => 'parcels',
        'description' => 'Delete or cancel parcels',
    ],
    'create_mission' => [
        'slug' => 'create_mission',
        'module' => 'transport',
        'description' => 'Plan transport missions',
    ],
    'load_manifest' => [
        'slug' => 'load_manifest',
        'module' => 'transport',
        'description' => 'Load and manage manifests',
    ],
    'update_mission' => [
        'slug' => 'update_mission',
        'module' => 'transport',
        'description' => 'Update mission status',
    ],
    'view_dashboard' => [
        'slug' => 'view_dashboard',
        'module' => 'core',
        'description' => 'Access operational dashboards',
    ],
    'view_reports' => [
        'slug' => 'view_reports',
        'module' => 'core',
        'description' => 'View operational reports',
    ],
    'manage_settings' => [
        'slug' => 'manage_settings',
        'module' => 'admin',
        'description' => 'Manage system settings',
    ],
    'receive_payment' => [
        'slug' => 'receive_payment',
        'module' => 'cashier',
        'description' => 'Receive customer payments',
    ],
    'view_payment_reports' => [
        'slug' => 'view_payment_reports',
        'module' => 'cashier',
        'description' => 'View payment reports',
    ],
    'comm.access' => [
        'slug' => 'comm.access',
        'module' => 'communication',
        'description' => 'Access communication hub',
    ],
    'comm.chat.send' => [
        'slug' => 'comm.chat.send',
        'module' => 'communication',
        'description' => 'Send chat messages',
    ],
    'comm.chat.view_all' => [
        'slug' => 'comm.chat.view_all',
        'module' => 'communication',
        'description' => 'View all dispatch threads',
    ],
    'comm.call.initiate' => [
        'slug' => 'comm.call.initiate',
        'module' => 'communication',
        'description' => 'Initiate voice/video calls',
    ],
    'comm.call.receive' => [
        'slug' => 'comm.call.receive',
        'module' => 'communication',
        'description' => 'Receive incoming calls',
    ],
    'comm.call_center.manage' => [
        'slug' => 'comm.call_center.manage',
        'module' => 'communication',
        'description' => 'Manage call center operations',
    ],
    'comm.support.tickets' => [
        'slug' => 'comm.support.tickets',
        'module' => 'communication',
        'description' => 'Handle support tickets',
    ],
    'comm.recordings.view' => [
        'slug' => 'comm.recordings.view',
        'module' => 'communication',
        'description' => 'View call recordings',
    ],
    'comm.analytics.view' => [
        'slug' => 'comm.analytics.view',
        'module' => 'communication',
        'description' => 'View communication analytics',
    ],
];
