<?php

declare(strict_types=1);

namespace App\Policies;

use App\Authorization\AuthorizationService;
use App\Authorization\PermissionRegistry;

final class BranchPolicy implements PolicyInterface
{
    /** @var list<string> */
    private const ACCESS_ROLES = ['branch_manager', 'chef_agence'];

    public function __construct(
        private AuthorizationService $authz,
    ) {}

    public function allows(string $action): bool
    {
        return match ($action) {
            'portal.access' => $this->canAccessPortal(),
            default         => $this->authz->can($action),
        };
    }

    public function canAccessPortal(): bool
    {
        $user = $this->authz->user();

        return $user !== null && in_array($user->roleSlug, self::ACCESS_ROLES, true);
    }

    public function canManageBranchOperations(): bool
    {
        return $this->canAccessPortal()
            && (
                $this->authz->can(PermissionRegistry::CREATE_PARCEL)
                || $this->authz->can(PermissionRegistry::UPDATE_PARCEL_STATUS)
            );
    }
}
