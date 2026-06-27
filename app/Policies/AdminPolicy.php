<?php

declare(strict_types=1);

namespace App\Policies;

use App\Authorization\AuthorizationService;
use App\Authorization\PermissionRegistry;
use App\Authorization\RoleRegistry;

final class AdminPolicy implements PolicyInterface
{
    public function __construct(
        private AuthorizationService $authz,
    ) {}

    public function allows(string $action): bool
    {
        return match ($action) {
            'manage_agencies'  => $this->canManageAgencies(),
            'manage_users'     => $this->canManageUsers(),
            'manage_warehouses'=> $this->canManageWarehouses(),
            'manage_settings'  => $this->canManageSettings(),
            'view_logs'        => $this->canViewLogs(),
            'comm.access'      => $this->canAccessCommunication(),
            default            => $this->authz->can($action),
        };
    }

    public function canManageAgencies(): bool
    {
        if ($this->hasRole('super_admin', 'admin')) {
            return true;
        }

        return $this->authz->can(PermissionRegistry::MANAGE_AGENCIES);
    }

    public function canManageUsers(): bool
    {
        if ($this->hasRole('super_admin', 'admin')) {
            return true;
        }

        return $this->authz->can(PermissionRegistry::MANAGE_USERS);
    }

    public function canManageWarehouses(): bool
    {
        if ($this->hasRole('super_admin', 'admin', 'magasinier')) {
            return true;
        }

        return $this->authz->can(PermissionRegistry::MANAGE_WAREHOUSES);
    }

    public function canManageSettings(): bool
    {
        if ($this->hasRole('super_admin', 'admin')) {
            return true;
        }

        return $this->authz->can(PermissionRegistry::MANAGE_SETTINGS);
    }

    public function canViewLogs(): bool
    {
        if ($this->hasRole('super_admin', 'admin')) {
            return true;
        }

        return $this->authz->can(PermissionRegistry::MANAGE_SETTINGS)
            || $this->authz->can(PermissionRegistry::VIEW_REPORTS);
    }

    public function canAccessCommunication(): bool
    {
        return $this->authz->can(PermissionRegistry::COMM_ACCESS);
    }

    /** @return array{clause: string, params: array<int, mixed>, agency_id: ?int} */
    public function agencyScope(): array
    {
        $user = $this->authz->user();
        $role = $user?->roleSlug ?? '';
        $agencyId = $user?->agencyId;

        if (RoleRegistry::hasGlobalScope($role)) {
            return ['clause' => '', 'params' => [], 'agency_id' => null];
        }

        if (!$agencyId) {
            return ['clause' => ' AND 1=0', 'params' => [], 'agency_id' => null];
        }

        return [
            'clause' => ' AND (origin_agency_id = ? OR destination_agency_id = ? OR current_agency_id = ?)',
            'params' => [$agencyId, $agencyId, $agencyId],
            'agency_id' => $agencyId,
        ];
    }

    private function hasRole(string ...$roles): bool
    {
        $user = $this->authz->user();

        return $user !== null && in_array($user->roleSlug, $roles, true);
    }
}
