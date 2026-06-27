<?php

declare(strict_types=1);

namespace App\Authorization;

use App\Auth\AuthenticatedUser;
use App\Auth\Guards\SessionGuard;
use App\Authorization\Exceptions\ForbiddenException;
use App\Authorization\Exceptions\UnauthorizedException;
use App\Policies\AdminPolicy;
use App\Policies\AgentPolicy;
use App\Policies\BranchPolicy;
use App\Policies\CashierPolicy;
use App\Policies\CommunicationPolicy;
use App\Policies\DriverPolicy;
use App\Policies\WarehousePolicy;
use PDO;

final class AuthorizationService
{
    /** @var array<string, bool> */
    private array $permissionCache = [];

    private PDO $db;
    private SessionGuard $sessionGuard;

    public function __construct(PDO $db, ?SessionGuard $sessionGuard = null)
    {
        $this->db = $db;
        $this->sessionGuard = $sessionGuard ?? new SessionGuard();
    }

    public static function make(?PDO $db = null): self
    {
        if ($db === null) {
            require_once dirname(__DIR__, 2) . '/config/database.php';

            $db = \Database::connect();
        }

        return new self($db);
    }

    public function user(): ?AuthenticatedUser
    {
        return $this->sessionGuard->user();
    }

    public function requireAuthenticated(): AuthenticatedUser
    {
        $user = $this->user();
        if ($user === null) {
            throw new UnauthorizedException();
        }

        return $user;
    }

    public function can(string $permissionName): bool
    {
        $user = $this->user();
        if ($user === null) {
            return false;
        }

        return $this->hasPermission($user, $permissionName);
    }

    public function authorize(string $permissionName): AuthenticatedUser
    {
        return $this->requirePermission($permissionName);
    }

    public function hasPermission(AuthenticatedUser $user, string $permissionName): bool
    {
        $cacheKey = $user->id . ':' . $permissionName;
        if (array_key_exists($cacheKey, $this->permissionCache)) {
            return $this->permissionCache[$cacheKey];
        }

        if ($user->roleSlug === 'super_admin') {
            return $this->permissionCache[$cacheKey] = true;
        }

        if ($user->roleId <= 0) {
            return $this->permissionCache[$cacheKey] = false;
        }

        $stmt = $this->db->prepare('
            SELECT 1 FROM role_permissions rp
            JOIN permissions p ON rp.permission_id = p.id
            WHERE rp.role_id = ? AND p.name = ?
            LIMIT 1
        ');
        $stmt->execute([$user->roleId, $permissionName]);

        return $this->permissionCache[$cacheKey] = (bool) $stmt->fetchColumn();
    }

    public function requirePermission(string $permissionName): AuthenticatedUser
    {
        $user = $this->requireAuthenticated();

        if (!$this->hasPermission($user, $permissionName)) {
            throw new ForbiddenException(
                "Missing permission: {$permissionName}",
                $permissionName
            );
        }

        return $user;
    }

    public function admin(): AdminPolicy
    {
        return new AdminPolicy($this);
    }

    public function agent(): AgentPolicy
    {
        return new AgentPolicy($this);
    }

    public function branch(): BranchPolicy
    {
        return new BranchPolicy($this);
    }

    public function cashier(): CashierPolicy
    {
        return new CashierPolicy($this);
    }

    public function communication(): CommunicationPolicy
    {
        return new CommunicationPolicy($this);
    }

    public function driver(): DriverPolicy
    {
        return new DriverPolicy($this);
    }

    public function warehouse(): WarehousePolicy
    {
        return new WarehousePolicy($this);
    }
}
