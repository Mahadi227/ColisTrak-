<?php

declare(strict_types=1);

namespace App\Policies;

use App\Authorization\AuthorizationService;
use App\Authorization\PermissionRegistry;

final class CommunicationPolicy implements PolicyInterface
{
    public function __construct(
        private AuthorizationService $authz,
    ) {}

    public function allows(string $action): bool
    {
        return match ($action) {
            'portal.access'       => $this->canAccess(),
            'chat.send'           => $this->canSendChat(),
            'chat.view_all'       => $this->canViewAllThreads(),
            'call.initiate'       => $this->canInitiateCall(),
            'call.receive'        => $this->canReceiveCall(),
            'analytics.view'      => $this->canViewAnalytics(),
            'support.tickets'     => $this->authz->can(PermissionRegistry::COMM_SUPPORT_TICKETS),
            'recordings.view'     => $this->authz->can(PermissionRegistry::COMM_RECORDINGS_VIEW),
            default               => $this->authz->can($action),
        };
    }

    public function canAccess(): bool
    {
        return $this->authz->can(PermissionRegistry::COMM_ACCESS);
    }

    public function canSendChat(): bool
    {
        return $this->canAccess()
            && $this->authz->can(PermissionRegistry::COMM_CHAT_SEND);
    }

    public function canViewAllThreads(): bool
    {
        return $this->canAccess()
            && $this->authz->can(PermissionRegistry::COMM_CHAT_VIEW_ALL);
    }

    public function canInitiateCall(): bool
    {
        return $this->canAccess()
            && $this->authz->can(PermissionRegistry::COMM_CALL_INITIATE);
    }

    public function canReceiveCall(): bool
    {
        return $this->canAccess()
            && $this->authz->can(PermissionRegistry::COMM_CALL_RECEIVE);
    }

    public function canViewAnalytics(): bool
    {
        return $this->canAccess()
            && $this->authz->can(PermissionRegistry::COMM_ANALYTICS_VIEW);
    }
}
