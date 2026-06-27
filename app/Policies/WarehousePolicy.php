<?php

declare(strict_types=1);

namespace App\Policies;

use App\Authorization\AuthorizationService;
use App\Authorization\PermissionRegistry;

final class WarehousePolicy implements PolicyInterface
{
    /** @var list<string> */
    private const ACCESS_ROLES = ['magasinier'];

    public function __construct(
        private AuthorizationService $authz,
    ) {}

    public function allows(string $action): bool
    {
        return match ($action) {
            'portal.access'      => $this->canAccessPortal(),
            'manage_warehouses'  => $this->canManageWarehouse(),
            'load_manifest'      => $this->authz->can(PermissionRegistry::LOAD_MANIFEST),
            default              => $this->authz->can($action),
        };
    }

    public function canAccessPortal(): bool
    {
        $user = $this->authz->user();

        if ($user !== null && in_array($user->roleSlug, self::ACCESS_ROLES, true)) {
            return true;
        }

        return $this->authz->can(PermissionRegistry::MANAGE_WAREHOUSES);
    }

    public function canManageWarehouse(): bool
    {
        return $this->canAccessPortal()
            && $this->authz->can(PermissionRegistry::MANAGE_WAREHOUSES);
    }
}
