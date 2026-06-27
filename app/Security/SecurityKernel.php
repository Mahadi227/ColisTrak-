<?php

declare(strict_types=1);

namespace App\Security;

use App\Middleware\AuthenticateMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\MiddlewareContext;
use App\Middleware\NoCacheMiddleware;
use App\Middleware\Pipeline;
use App\Middleware\PortalAuthorizeMiddleware;
use App\Middleware\RateLimitMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use App\Session\SessionManager;

final class SecurityKernel
{
    /** @param array<string, mixed> $options */
    public static function web(array $options = []): void
    {
        self::boot();
        self::run(self::webStack($options), array_merge($options, ['api' => false]));
    }

    /** @param array<string, mixed> $options */
    public static function api(array $options = []): void
    {
        self::boot();
        self::run(self::apiStack($options), array_merge($options, ['api' => true]));
    }

    /** @param array<string, mixed> $options */
    public static function guest(array $options = []): void
    {
        self::boot();
        self::run(self::guestStack($options), array_merge($options, ['api' => false]));
    }

    private static function boot(): void
    {
        require_once dirname(__DIR__, 2) . '/bootstrap/autoload.php';

        require_once dirname(__DIR__, 2) . '/config/database.php';
        require_once dirname(__DIR__, 2) . '/app/Core/Auth.php';

        SessionManager::start();
    }

    /** @param array<string, mixed> $options @return list<object> */
    private static function webStack(array $options): array
    {
        $stack = [new SecurityHeadersMiddleware()];

        if ($options['rate_limit'] ?? false) {
            $stack[] = new RateLimitMiddleware((string) $options['rate_limit']);
        }

        if ($options['auth'] ?? false) {
            $stack[] = new AuthenticateMiddleware();
        }

        if ($options['portal'] ?? null) {
            $stack[] = new PortalAuthorizeMiddleware((string) $options['portal']);
        } elseif ($options['admin'] ?? false) {
            $stack[] = new PortalAuthorizeMiddleware('admin');
        }

        if ($options['csrf'] ?? ($options['auth'] ?? false)) {
            $stack[] = new CsrfMiddleware();
        }

        if ($options['no_cache'] ?? ($options['auth'] ?? false)) {
            $stack[] = new NoCacheMiddleware();
        }

        return $stack;
    }

    /** @param array<string, mixed> $options @return list<object> */
    private static function apiStack(array $options): array
    {
        $stack = [new SecurityHeadersMiddleware()];

        $stack[] = new RateLimitMiddleware((string) ($options['rate_limit'] ?? 'api'));

        if ($options['auth'] ?? true) {
            $stack[] = new AuthenticateMiddleware();
        }

        if ($options['portal'] ?? null) {
            $stack[] = new PortalAuthorizeMiddleware((string) $options['portal']);
        } elseif ($options['admin'] ?? false) {
            $stack[] = new PortalAuthorizeMiddleware('admin');
        }

        if ($options['csrf'] ?? false) {
            $stack[] = new CsrfMiddleware();
        }

        return $stack;
    }

    /** @param array<string, mixed> $options @return list<object> */
    private static function guestStack(array $options): array
    {
        $stack = [new SecurityHeadersMiddleware()];

        if ($options['rate_limit'] ?? false) {
            $stack[] = new RateLimitMiddleware((string) $options['rate_limit']);
        }

        if ($options['csrf'] ?? true) {
            $stack[] = new CsrfMiddleware();
        }

        return $stack;
    }

    /** @param list<object> $middleware @param array<string, mixed> $options */
    private static function run(array $middleware, array $options): void
    {
        $pipeline = new Pipeline();
        $pipeline->through($middleware);
        $pipeline->then(static function (): void {}, new MiddlewareContext($options));
    }
}
