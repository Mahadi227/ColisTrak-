<?php

declare(strict_types=1);

namespace App\Services\Communication;

require_once __DIR__ . '/../../Core/Auth.php';

final class CommPermission
{
    public static function canAccess(\PDO $db, int $userId, string $roleSlug): bool
    {
        if (self::isSuperAdmin($roleSlug)) {
            return true;
        }

        return self::hasNamedPermission($db, $userId, $roleSlug, 'comm.access');
    }

    public static function canSendChat(\PDO $db, int $userId, string $roleSlug): bool
    {
        if (self::isSuperAdmin($roleSlug)) {
            return true;
        }

        return self::hasNamedPermission($db, $userId, $roleSlug, 'comm.chat.send');
    }

    public static function canViewAllThreads(\PDO $db, int $userId, string $roleSlug): bool
    {
        if (self::isSuperAdmin($roleSlug)) {
            return true;
        }

        return self::hasNamedPermission($db, $userId, $roleSlug, 'comm.chat.view_all');
    }

    public static function isDriverRole(string $roleSlug): bool
    {
        return in_array($roleSlug, ['chauffeur', 'driver'], true);
    }

    public static function isStaffRole(string $roleSlug): bool
    {
        return !self::isDriverRole($roleSlug) && $roleSlug !== 'client';
    }

    public static function hasNamed(\PDO $db, int $userId, string $roleSlug, string $permission): bool
    {
        if (in_array($roleSlug, ['super_admin', 'admin'], true)) {
            return true;
        }

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $auth = new \Auth();
        if (isset($_SESSION['user_id']) && (int) $_SESSION['user_id'] === $userId) {
            return $auth->hasPermission($permission);
        }

        $stmt = $db->prepare('
            SELECT 1 FROM users u
            JOIN role_permissions rp ON rp.role_id = u.role_id
            JOIN permissions p ON p.id = rp.permission_id
            WHERE u.id = ? AND p.name = ? LIMIT 1
        ');
        $stmt->execute([$userId, $permission]);

        return (bool) $stmt->fetchColumn();
    }

    private static function isSuperAdmin(string $roleSlug): bool
    {
        return in_array($roleSlug, ['super_admin', 'admin'], true);
    }

    private static function hasNamedPermission(\PDO $db, int $userId, string $roleSlug, string $permission): bool
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $auth = new \Auth();
        if (isset($_SESSION['user_id']) && (int) $_SESSION['user_id'] === $userId) {
            return $auth->hasPermission($permission);
        }

        $stmt = $db->prepare('
            SELECT 1
            FROM users u
            JOIN roles r ON r.id = u.role_id
            JOIN role_permissions rp ON rp.role_id = r.id
            JOIN permissions p ON p.id = rp.permission_id
            WHERE u.id = ? AND p.name = ?
            LIMIT 1
        ');
        $stmt->execute([$userId, $permission]);

        return (bool) $stmt->fetchColumn();
    }
}
