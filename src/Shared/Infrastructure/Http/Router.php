<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http;

final class Router
{
    /** @var array<string, callable> */
    private array $routes = [];

    public function register(string $path, callable $handler): void
    {
        $this->routes[$path] = $handler;
    }

    public function has(string $path): bool
    {
        return isset($this->routes[$path]);
    }

    public function dispatch(string $path): bool
    {
        if (!isset($this->routes[$path])) {
            return false;
        }

        ($this->routes[$path])();
        return true;
    }
}
