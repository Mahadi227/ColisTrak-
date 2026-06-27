<?php

declare(strict_types=1);

namespace App\Auth\Guards;

use App\Auth\AuthenticatedUser;
use App\Session\SessionManager;
use App\Session\SessionValidator;

final class SessionGuard implements GuardInterface
{
    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function user(): ?AuthenticatedUser
    {
        SessionManager::start();

        if (SessionValidator::validate() !== null) {
            return null;
        }

        if (!isset($_SESSION['user_id'])) {
            return null;
        }

        SessionManager::touch();

        return AuthenticatedUser::fromSession($_SESSION);
    }
}
