<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Http\ErrorRenderer;
use App\Security\SecurityEventLogger;
use App\Security\SecurityGate;
use App\Services\AgentPortalService;
use App\Services\BranchPortalService;
use App\Services\CashierPortalService;
use App\Services\Communication\CommPermission;
use App\Services\WarehousePortalService;

final class PortalAuthorizeMiddleware implements MiddlewareInterface
{
    public function __construct(
        private string $portal,
    ) {}

    public function handle(MiddlewareContext $context, callable $next): void
    {
        match ($this->portal) {
            'admin'         => $this->requireAdmin($context),
            'driver'        => $this->requireDriver(),
            'agent'         => $this->requireAgent(),
            'cashier'       => $this->requireCashier(),
            'branch'        => $this->requireBranch(),
            'warehouse'     => $this->requireWarehouse(),
            'communication' => $this->requireCommunication(),
            default         => ErrorRenderer::render(403, 'Unknown portal.'),
        };

        $next();
    }

    private function roleSlug(): string
    {
        return SecurityGate::currentRoleSlug();
    }

    private function requireAdmin(MiddlewareContext $context): void
    {
        $role = $this->roleSlug();
        if (SecurityGate::isAdminPortalRole($role)) {
            return;
        }

        $this->logDenied($role, 'admin_portal');

        if ($context->isApi()) {
            ErrorRenderer::render(403, 'forbidden');
        }

        ErrorRenderer::render(403, 'Admin console access denied for your role.');
    }

    private function requireDriver(): void
    {
        if (in_array($this->roleSlug(), ['chauffeur', 'driver'], true)) {
            return;
        }

        ErrorRenderer::render(403, 'Driver portal access denied.');
    }

    private function requireAgent(): void
    {
        if (AgentPortalService::canAccessPortal($this->roleSlug())) {
            return;
        }

        ErrorRenderer::render(403, 'Agent portal access denied.');
    }

    private function requireCashier(): void
    {
        if (CashierPortalService::canAccessPortal($this->roleSlug())) {
            return;
        }

        ErrorRenderer::render(403, 'Cashier portal access denied.');
    }

    private function requireBranch(): void
    {
        if (BranchPortalService::canAccessPortal($this->roleSlug())) {
            return;
        }

        ErrorRenderer::render(403, 'Branch portal access denied.');
    }

    private function requireWarehouse(): void
    {
        if (WarehousePortalService::canAccessPortal($this->roleSlug())) {
            return;
        }

        ErrorRenderer::render(403, 'Warehouse portal access denied.');
    }

    private function requireCommunication(): void
    {
        $db = \Database::connect();
        $userId = (int) ($_SESSION['user_id'] ?? 0);
        if (CommPermission::canAccess($db, $userId, $this->roleSlug())) {
            return;
        }

        ErrorRenderer::render(403, 'Communication access denied.');
    }

    private function logDenied(string $role, string $resource): void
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
