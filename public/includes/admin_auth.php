<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/Core/Auth.php';

use App\Authorization\AuthorizationService;

function admin_authorization(): AuthorizationService
{
    static $authz = null;

    if ($authz === null) {
        $authz = AuthorizationService::make();
    }

    return $authz;
}

function admin_locale(): string
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $locale = $_GET['lang'] ?? $_SESSION['locale'] ?? 'fr';
    if (!in_array($locale, ['fr', 'en'], true)) {
        $locale = 'fr';
    }
    $_SESSION['locale'] = $locale;

    return $locale;
}

function admin_can_manage_agencies(): bool
{
    return admin_authorization()->admin()->canManageAgencies();
}

function admin_can_manage_users(): bool
{
    return admin_authorization()->admin()->canManageUsers();
}

function admin_can_manage_warehouses(): bool
{
    return admin_authorization()->admin()->canManageWarehouses();
}

function admin_can_manage_settings(): bool
{
    return admin_authorization()->admin()->canManageSettings();
}

function admin_can_view_logs(): bool
{
    return admin_authorization()->admin()->canViewLogs();
}

/** @return array{clause: string, params: array<int, mixed>, agency_id: ?int} */
function admin_agency_scope(): array
{
    return admin_authorization()->admin()->agencyScope();
}
