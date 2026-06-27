<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Security\SecurityHeaders;

final class SecurityHeadersMiddleware implements MiddlewareInterface
{
    public function handle(MiddlewareContext $context, callable $next): void
    {
        SecurityHeaders::apply();
        $next();
    }
}
