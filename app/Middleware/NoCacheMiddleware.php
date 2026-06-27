<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Session\SessionManager;

final class NoCacheMiddleware implements MiddlewareInterface
{
    public function handle(MiddlewareContext $context, callable $next): void
    {
        SessionManager::sendNoCacheHeaders();
        $next();
    }
}
