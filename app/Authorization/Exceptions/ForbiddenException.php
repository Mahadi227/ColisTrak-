<?php

declare(strict_types=1);

namespace App\Authorization\Exceptions;

use RuntimeException;

final class ForbiddenException extends RuntimeException
{
    public function __construct(
        string $message = 'Forbidden',
        public ?string $permission = null,
    ) {
        parent::__construct($message, 403);
    }
}
