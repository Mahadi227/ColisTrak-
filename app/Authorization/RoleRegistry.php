<?php

declare(strict_types=1);

namespace App\Authorization;

final class RoleRegistry
{
    /** @var list<string> */
    public const ADMIN_PORTAL_ROLES = [
        'super_admin',
        'admin',
        'manager',
        'mini_admin',
        'branch_manager',
        'chef_agence',
    ];

    /** @var list<string> */
    public const GLOBAL_SCOPE_ROLES = [
        'super_admin',
        'admin',
    ];

    /** @return array<string, list<string>> */
    public static function defaultPermissions(): array
    {
        $core = [
            PermissionRegistry::VIEW_DASHBOARD,
            PermissionRegistry::VIEW_REPORTS,
            PermissionRegistry::CREATE_PARCEL,
            PermissionRegistry::UPDATE_PARCEL_STATUS,
            PermissionRegistry::CREATE_MISSION,
            PermissionRegistry::UPDATE_MISSION,
            PermissionRegistry::LOAD_MANIFEST,
        ];

        $branchOps = array_merge($core, [
            PermissionRegistry::COMM_ACCESS,
            PermissionRegistry::COMM_CHAT_SEND,
            PermissionRegistry::COMM_CHAT_VIEW_ALL,
            PermissionRegistry::COMM_CALL_INITIATE,
            PermissionRegistry::COMM_CALL_RECEIVE,
            PermissionRegistry::COMM_SUPPORT_TICKETS,
            PermissionRegistry::COMM_RECORDINGS_VIEW,
            PermissionRegistry::COMM_ANALYTICS_VIEW,
        ]);

        $commStaff = [
            PermissionRegistry::COMM_ACCESS,
            PermissionRegistry::COMM_CHAT_SEND,
            PermissionRegistry::COMM_CALL_INITIATE,
            PermissionRegistry::COMM_CALL_RECEIVE,
        ];

        return [
            'super_admin' => PermissionRegistry::all(),
            'admin' => PermissionRegistry::all(),
            'manager' => PermissionRegistry::all(),
            'mini_admin' => array_merge($core, [
                PermissionRegistry::MANAGE_USERS,
                PermissionRegistry::MANAGE_FLEET,
                PermissionRegistry::MANAGE_WAREHOUSES,
                PermissionRegistry::MANAGE_SETTINGS,
            ], PermissionRegistry::forModule('communication')),
            'chef_agence' => $branchOps,
            'branch_manager' => $branchOps,
            'agent' => array_merge(
                [
                    PermissionRegistry::VIEW_DASHBOARD,
                    PermissionRegistry::CREATE_PARCEL,
                    PermissionRegistry::UPDATE_PARCEL_STATUS,
                ],
                $commStaff,
                [
                    PermissionRegistry::COMM_SUPPORT_TICKETS,
                    PermissionRegistry::COMM_RECORDINGS_VIEW,
                ]
            ),
            'receptionist' => array_merge(
                [
                    PermissionRegistry::VIEW_DASHBOARD,
                    PermissionRegistry::CREATE_PARCEL,
                    PermissionRegistry::UPDATE_PARCEL_STATUS,
                ],
                $commStaff,
                [PermissionRegistry::COMM_SUPPORT_TICKETS]
            ),
            'magasinier' => [
                PermissionRegistry::VIEW_DASHBOARD,
                PermissionRegistry::MANAGE_WAREHOUSES,
                PermissionRegistry::LOAD_MANIFEST,
                PermissionRegistry::COMM_ACCESS,
                PermissionRegistry::COMM_CHAT_SEND,
                PermissionRegistry::COMM_CALL_INITIATE,
                PermissionRegistry::COMM_CALL_RECEIVE,
            ],
            'chauffeur' => [
                PermissionRegistry::UPDATE_MISSION,
                PermissionRegistry::UPDATE_PARCEL_STATUS,
                PermissionRegistry::COMM_ACCESS,
                PermissionRegistry::COMM_CHAT_SEND,
                PermissionRegistry::COMM_CALL_INITIATE,
                PermissionRegistry::COMM_CALL_RECEIVE,
            ],
            'driver' => [
                PermissionRegistry::UPDATE_MISSION,
                PermissionRegistry::UPDATE_PARCEL_STATUS,
                PermissionRegistry::COMM_ACCESS,
                PermissionRegistry::COMM_CHAT_SEND,
                PermissionRegistry::COMM_CALL_INITIATE,
                PermissionRegistry::COMM_CALL_RECEIVE,
            ],
            'cashier' => [
                PermissionRegistry::VIEW_DASHBOARD,
                PermissionRegistry::VIEW_REPORTS,
                PermissionRegistry::RECEIVE_PAYMENT,
                PermissionRegistry::VIEW_PAYMENT_REPORTS,
                PermissionRegistry::COMM_ACCESS,
                PermissionRegistry::COMM_CHAT_SEND,
            ],
            'caissier' => [
                PermissionRegistry::VIEW_DASHBOARD,
                PermissionRegistry::VIEW_REPORTS,
                PermissionRegistry::RECEIVE_PAYMENT,
                PermissionRegistry::VIEW_PAYMENT_REPORTS,
                PermissionRegistry::COMM_ACCESS,
                PermissionRegistry::COMM_CHAT_SEND,
            ],
        ];
    }

    public static function hasGlobalScope(string $roleSlug): bool
    {
        return in_array($roleSlug, self::GLOBAL_SCOPE_ROLES, true);
    }
}
