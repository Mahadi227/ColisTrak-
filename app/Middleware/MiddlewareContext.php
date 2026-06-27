<?php

declare(strict_types=1);

namespace App\Middleware;

final class MiddlewareContext
{
    /** @param array<string, mixed> $options */
    public function __construct(
        public array $options = [],
    ) {}

    public function option(string $key, mixed $default = null): mixed
    {
        return $this->options[$key] ?? $default;
    }

    public function isApi(): bool
    {
        return (bool) $this->option('api', false);
    }
}
