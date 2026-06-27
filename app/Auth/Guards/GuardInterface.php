<?php

declare(strict_types=1);

namespace App\Auth\Guards;

use App\Auth\AuthenticatedUser;

interface GuardInterface
{
    public function check(): bool;

    public function user(): ?AuthenticatedUser;
}
