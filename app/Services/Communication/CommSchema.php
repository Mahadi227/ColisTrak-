<?php

declare(strict_types=1);

namespace App\Services\Communication;

require_once __DIR__ . '/../AdminSchema.php';

final class CommSchema
{
    private static bool $ready = false;

    public static function hasTables(\PDO $db): bool
    {
        return admin_schema_has_table($db, 'comm_threads')
            && admin_schema_has_table($db, 'comm_messages');
    }

    public static function ensureTables(\PDO $db): void
    {
        if (self::$ready) {
            return;
        }

        $migration = dirname(__DIR__, 3) . '/database/migrations/016_communication_core.sql';
        if (is_readable($migration)) {
            $sql = file_get_contents($migration);
            if ($sql !== false) {
                foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
                    if ($statement === '' || str_starts_with($statement, '--')) {
                        continue;
                    }
                    try {
                        $db->exec($statement);
                    } catch (\PDOException) {
                        // ignore duplicate
                    }
                }
            }
        }

        self::seedRolePermissions($db);

        foreach (['comm_threads', 'comm_messages', 'comm_thread_participants', 'comm_presence'] as $table) {
            admin_schema_forget_table_cache($table);
        }

        self::$ready = true;
    }

    private static function seedRolePermissions(\PDO $db): void
    {
        if (!admin_schema_has_table($db, 'permissions') || !admin_schema_has_table($db, 'roles')) {
            return;
        }

        $permNames = [
            'comm.access',
            'comm.chat.send',
            'comm.chat.view_all',
            'comm.call.initiate',
            'comm.call.receive',
        'comm.call_center.manage',
        'comm.support.tickets',
        'comm.recordings.view',
        'comm.analytics.view',
    ];

        foreach ($permNames as $name) {
            try {
                $stmt = $db->prepare('
                    INSERT IGNORE INTO permissions (name, slug, module, description)
                    VALUES (?, ?, \'communication\', ?)
                ');
                $stmt->execute([$name, $name, $name]);
            } catch (\Throwable) {
                try {
                    $db->prepare('INSERT IGNORE INTO permissions (name) VALUES (?)')->execute([$name]);
                } catch (\Throwable) {
                }
            }
        }

        $rolePerms = [
            'super_admin' => $permNames,
            'admin' => $permNames,
            'manager' => $permNames,
            'chef_agence' => ['comm.access', 'comm.chat.send', 'comm.chat.view_all', 'comm.call.initiate', 'comm.call.receive', 'comm.support.tickets', 'comm.recordings.view', 'comm.analytics.view'],
            'branch_manager' => ['comm.access', 'comm.chat.send', 'comm.chat.view_all', 'comm.call.initiate', 'comm.call.receive', 'comm.support.tickets', 'comm.recordings.view', 'comm.analytics.view'],
            'agent' => ['comm.access', 'comm.chat.send', 'comm.call.initiate', 'comm.call.receive', 'comm.support.tickets', 'comm.recordings.view'],
            'receptionist' => ['comm.access', 'comm.chat.send', 'comm.call.initiate', 'comm.call.receive', 'comm.support.tickets'],
            'cashier' => ['comm.access', 'comm.chat.send'],
            'caissier' => ['comm.access', 'comm.chat.send'],
            'magasinier' => ['comm.access', 'comm.chat.send', 'comm.call.initiate', 'comm.call.receive'],
            'chauffeur' => ['comm.access', 'comm.chat.send', 'comm.call.initiate', 'comm.call.receive'],
            'driver' => ['comm.access', 'comm.chat.send', 'comm.call.initiate', 'comm.call.receive'],
        ];

        foreach ($rolePerms as $roleName => $perms) {
            $roleStmt = $db->prepare('SELECT id FROM roles WHERE name = ? LIMIT 1');
            $roleStmt->execute([$roleName]);
            $roleId = $roleStmt->fetchColumn();
            if (!$roleId) {
                continue;
            }

            foreach ($perms as $permName) {
                $permStmt = $db->prepare('SELECT id FROM permissions WHERE name = ? LIMIT 1');
                $permStmt->execute([$permName]);
                $permId = $permStmt->fetchColumn();
                if (!$permId) {
                    continue;
                }
                try {
                    $db->prepare('INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES (?, ?)')
                        ->execute([(int) $roleId, (int) $permId]);
                } catch (\Throwable) {
                }
            }
        }
    }
}
