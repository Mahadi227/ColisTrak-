<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Security\RateLimiter;

final class RateLimitMiddleware implements MiddlewareInterface
{
    public function __construct(
        private string $bucket = 'default',
    ) {}

    public function handle(MiddlewareContext $context, callable $next): void
    {
        $ip = RateLimiter::clientIp();
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

        match ($this->bucket) {
            'login' => $this->enforceLogin($ip, $method),
            'api'   => $this->enforceApi($ip),
            default => RateLimiter::hit("web:{$ip}", 120, 60),
        };

        $next();
    }

    private function enforceLogin(string $ip, string $method): void
    {
        if ($method !== 'POST') {
            return;
        }

        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $emailKey = $email !== '' ? hash('sha256', $email) : 'unknown';

        RateLimiter::hit("login:ip:{$ip}", 20, 900);
        RateLimiter::hit("login:email:{$emailKey}", 5, 900);
    }

    private function enforceApi(string $ip): void
    {
        $userId = $_SESSION['user_id'] ?? null;
        $key = $userId ? "api:user:{$userId}" : "api:ip:{$ip}";

        RateLimiter::hit($key, 180, 60);
    }
}
