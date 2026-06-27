<?php

declare(strict_types=1);

namespace App\Middleware;

final class AuthenticateMiddleware implements MiddlewareInterface
{
    public function handle(MiddlewareContext $context, callable $next): void
    {
        \Auth::requireLogin();
        $next();
    }
}
