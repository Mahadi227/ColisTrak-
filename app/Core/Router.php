<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Minimal HTTP router — full implementation in Étape 13.
 */
final class Router
{
    /** @var array<int, array{method: string, path: string, handler: callable|string, middleware: array}> */
    private array $routes = [];

    public function get(string $path, callable|array $handler, array $middleware = []): self
    {
        return $this->add('GET', $path, $handler, $middleware);
    }

    public function post(string $path, callable|array $handler, array $middleware = []): self
    {
        return $this->add('POST', $path, $handler, $middleware);
    }

    public function group(array $options, callable $callback): void
    {
        $callback($this);
    }

    private function add(string $method, string $path, callable|array $handler, array $middleware): self
    {
        $this->routes[] = compact('method', 'path', 'handler', 'middleware');
        return $this;
    }

    public function dispatch(string $method, string $uri): string
    {
        foreach ($this->routes as $route) {
            if ($route['method'] === $method && $route['path'] === $uri) {
                if (is_callable($route['handler'])) {
                    return (string) call_user_func($route['handler']);
                }
            }
        }

        http_response_code(404);
        return $this->renderNotFound();
    }

    private function renderNotFound(): string
    {
        $view = VIEW_PATH . '/errors/404.php';
        if (file_exists($view)) {
            ob_start();
            require $view;
            return ob_get_clean() ?: '';
        }

        return '<!DOCTYPE html><html><head><title>404</title></head>'
            . '<body><h1>404 — Page not found</h1><p>ColisTrak</p></body></html>';
    }
}
