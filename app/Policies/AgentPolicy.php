<?php

declare(strict_types=1);

namespace App\Policies;

use App\Authorization\AuthorizationService;
use App\Authorization\PermissionRegistry;

final class AgentPolicy implements PolicyInterface
{
    /** @var list<string> */
    private const ACCESS_ROLES = ['agent', 'receptionist'];

    public function __construct(
        private AuthorizationService $authz,
    ) {}

    public function allows(string $action): bool
    {
        return match ($action) {
            'portal.access'      => $this->canAccessPortal(),
            'create_parcel'      => $this->authz->can(PermissionRegistry::CREATE_PARCEL),
            'update_parcel_status' => $this->authz->can(PermissionRegistry::UPDATE_PARCEL_STATUS),
            default              => $this->authz->can($action),
        };
    }

    public function canAccessPortal(): bool
    {
        $user = $this->authz->user();

        return $user !== null && in_array($user->roleSlug, self::ACCESS_ROLES, true);
    }
}
