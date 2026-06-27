<?php

declare(strict_types=1);

namespace App\Authorization;

final class PermissionRegistry
{
    public const MANAGE_USERS = 'manage_users';
    public const MANAGE_AGENCIES = 'manage_agencies';
    public const MANAGE_FLEET = 'manage_fleet';
    public const MANAGE_WAREHOUSES = 'manage_warehouses';
    public const CREATE_PARCEL = 'create_parcel';
    public const UPDATE_PARCEL_STATUS = 'update_parcel_status';
    public const DELETE_PARCEL = 'delete_parcel';
    public const CREATE_MISSION = 'create_mission';
    public const LOAD_MANIFEST = 'load_manifest';
    public const UPDATE_MISSION = 'update_mission';
    public const VIEW_DASHBOARD = 'view_dashboard';
    public const VIEW_REPORTS = 'view_reports';
    public const MANAGE_SETTINGS = 'manage_settings';
    public const RECEIVE_PAYMENT = 'receive_payment';
    public const VIEW_PAYMENT_REPORTS = 'view_payment_reports';

    public const COMM_ACCESS = 'comm.access';
    public const COMM_CHAT_SEND = 'comm.chat.send';
    public const COMM_CHAT_VIEW_ALL = 'comm.chat.view_all';
    public const COMM_CALL_INITIATE = 'comm.call.initiate';
    public const COMM_CALL_RECEIVE = 'comm.call.receive';
    public const COMM_CALL_CENTER_MANAGE = 'comm.call_center.manage';
    public const COMM_SUPPORT_TICKETS = 'comm.support.tickets';
    public const COMM_RECORDINGS_VIEW = 'comm.recordings.view';
    public const COMM_ANALYTICS_VIEW = 'comm.analytics.view';

    /** @return array<string, array{slug: string, module: string, description: string}> */
    public static function catalog(): array
    {
        static $catalog = null;

        if ($catalog === null) {
            $path = dirname(__DIR__, 2) . '/config/permissions.php';
            $catalog = is_readable($path) ? require $path : [];
        }

        return $catalog;
    }

    /** @return list<string> */
    public static function all(): array
    {
        return array_keys(self::catalog());
    }

    /** @return list<string> */
    public static function forModule(string $module): array
    {
        $names = [];

        foreach (self::catalog() as $name => $meta) {
            if (($meta['module'] ?? '') === $module) {
                $names[] = $name;
            }
        }

        return $names;
    }
}
