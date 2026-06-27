<?php

declare(strict_types=1);

namespace App\Policies;

use App\Authorization\AuthorizationService;
use App\Authorization\PermissionRegistry;

final class CashierPolicy implements PolicyInterface
{
    /** @var list<string> */
    private const ACCESS_ROLES = ['cashier', 'caissier'];

    public function __construct(
        private AuthorizationService $authz,
    ) {}

    public function allows(string $action): bool
    {
        return match ($action) {
            'portal.access'    => $this->canAccessPortal(),
            'receive_payment'  => $this->canReceivePayment(),
            'view_reports'     => $this->canViewReports(),
            default            => $this->authz->can($action),
        };
    }

    public function canAccessPortal(): bool
    {
        $user = $this->authz->user();

        return $user !== null && in_array($user->roleSlug, self::ACCESS_ROLES, true);
    }

    public function canReceivePayment(): bool
    {
        return $this->canAccessPortal()
            && $this->authz->can(PermissionRegistry::RECEIVE_PAYMENT);
    }

    public function canViewReports(): bool
    {
        return $this->canAccessPortal()
            && (
                $this->authz->can(PermissionRegistry::VIEW_PAYMENT_REPORTS)
                || $this->authz->can(PermissionRegistry::VIEW_REPORTS)
            );
    }
}
