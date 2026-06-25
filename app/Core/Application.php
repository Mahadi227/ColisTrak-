<?php

declare(strict_types=1);

namespace App\Core;

use App\Infrastructure\Database;

/**
 * Minimal application kernel — routes wired in Étape 13.
 */
final class Application
{
    private Router $router;

    public function __construct(private array $config)
    {
        $this->router = new Router();
        $this->loadRoutes();
    }

    private function loadRoutes(): void
    {
        $router = $this->router;
        require ROOT_PATH . '/routes/web.php';
        require ROOT_PATH . '/routes/api.php';
    }

    public function run(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $uri    = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

        // Strip base path when app is in subdirectory (XAMPP)
        $basePath = parse_url($this->config['app']['url'], PHP_URL_PATH) ?: '';
        if ($basePath && str_starts_with($uri, $basePath)) {
            $uri = substr($uri, strlen($basePath)) ?: '/';
        }

        $response = $this->router->dispatch($method, $uri);

        if (is_string($response)) {
            echo $response;
        }
    }

    public function config(string $key, mixed $default = null): mixed
    {
        return $this->config[$key] ?? $default;
    }

    public function router(): Router
    {
        return $this->router;
    }
}
