<?php

declare(strict_types=1);

namespace App\Middleware;

final class Pipeline
{
    /** @var list<MiddlewareInterface> */
    private array $middleware = [];

    /** @param list<MiddlewareInterface> $middleware */
    public function through(array $middleware): self
    {
        foreach ($middleware as $item) {
            $this->middleware[] = $item;
        }

        return $this;
    }

    public function then(callable $destination, MiddlewareContext $context): void
    {
        $next = $destination;

        foreach (array_reverse($this->middleware) as $middleware) {
            $next = static function () use ($middleware, $context, $next): void {
                $middleware->handle($context, $next);
            };
        }

        $next();
    }
}
