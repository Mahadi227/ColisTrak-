<?php

declare(strict_types=1);

namespace App\Security;

use App\Http\ErrorRenderer;
use App\Session\SessionManager;

/**
 * Centralized portal access control.
 */
final class SecurityGate
{
    /** @var list<string> Roles allowed to access /admin/* */
    public const ADMIN_PORTAL_ROLES = [
        'super_admin',
        'admin',
        'manager',
        'mini_admin',
        'branch_manager',
        'chef_agence',
    ];

    /** @var list<string> Roles blocked from /admin/* (portal-specific) */
    public const ADMIN_BLOCKED_ROLES = [
        'chauffeur',
        'driver',
        'agent',
        'receptionist',
        'cashier',
        'caissier',
        'magasinier',
        'client',
    ];

    public static function currentRoleSlug(): string
    {
        SessionManager::start();

        return (string) ($_SESSION['role_slug'] ?? $_SESSION['role'] ?? '');
    }

    public static function isAdminPortalRole(string $roleSlug): bool
    {
        if ($roleSlug === '') {
            return false;
        }

        if (in_array($roleSlug, self::ADMIN_BLOCKED_ROLES, true)) {
            return false;
        }

        return in_array($roleSlug, self::ADMIN_PORTAL_ROLES, true);
    }

    public static function wantsJsonResponse(): bool
    {
        $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
        $xhr = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
        $script = (string) ($_SERVER['SCRIPT_NAME'] ?? '');

        return str_contains($accept, 'application/json')
            || $xhr === 'xmlhttprequest'
            || str_contains($script, '/api/');
    }

    public static function requireAuthenticatedApi(): void
    {
        \Auth::requireLogin();
    }

    /** Admin console — HTML pages (via admin_layout.php). */
    public static function requireAdminPortal(): void
    {
        \Auth::requireLogin();

        $role = self::currentRoleSlug();
        if (!self::isAdminPortalRole($role)) {
            self::logPermissionDenied($role, 'admin_portal');
            self::denyHtml(403, 'Admin console access denied for your role.');
        }
    }

    /** Admin APIs — JSON 401/403. */
    public static function requireAdminPortalApi(): void
    {
        self::requireAuthenticatedApi();

        $role = self::currentRoleSlug();
        if (!self::isAdminPortalRole($role)) {
            self::logPermissionDenied($role, 'admin_portal_api');
            self::jsonError(403, 'forbidden');
        }
    }

    public static function jsonError(int $status, string $error): never
    {
        ErrorRenderer::render($status, $error);
    }

    public static function denyHtml(int $status, string $message): never
    {
        ErrorRenderer::render($status, $message, \Auth::url('login.php'));
    }

    private static function logPermissionDenied(string $role, string $resource): void
    {
        if (!isset($_SESSION['user_id'])) {
            return;
        }

        try {
            $db = \Database::connect();
            SecurityEventLogger::log($db, 'auth.permission.denied', (int) $_SESSION['user_id'], [
                'role'     => $role,
                'resource' => $resource,
            ]);
        } catch (\Throwable) {
        }
    }
}
