<?php

declare(strict_types=1);

namespace App\Policies;

interface PolicyInterface
{
    public function allows(string $action): bool;
}
