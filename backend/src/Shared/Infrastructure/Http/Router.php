<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http;

/**
 * HTTP method-aware router supporting static routes and {param} path placeholders.
 */
final class Router
{
    /** @var array<string, array<string, callable>> */
    private array $exactRoutes = [];

    /** @var list<array{method:string, pattern:string, regex:string, handler:callable}> */
    private array $patternRoutes = [];

    public function get(string $path, callable $handler): void
    {
        $this->addRoute('GET', $path, $handler);
    }

    public function post(string $path, callable $handler): void
    {
        $this->addRoute('POST', $path, $handler);
    }

    public function put(string $path, callable $handler): void
    {
        $this->addRoute('PUT', $path, $handler);
    }

    public function patch(string $path, callable $handler): void
    {
        $this->addRoute('PATCH', $path, $handler);
    }

    public function delete(string $path, callable $handler): void
    {
        $this->addRoute('DELETE', $path, $handler);
    }

    public function addRoute(string $method, string $path, callable $handler): void
    {
        $method = strtoupper($method);
        if (str_contains($path, '{')) {
            $regex = preg_replace('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', '(?P<$1>[^/]+)', $path);
            $this->patternRoutes[] = [
                'method' => $method,
                'pattern' => $path,
                'regex' => '#^' . $regex . '$#',
                'handler' => $handler,
            ];
            return;
        }

        $this->exactRoutes[$path][$method] = $handler;
    }

    public function has(string $path, string $method = 'GET'): bool
    {
        $method = strtoupper($method);
        if (isset($this->exactRoutes[$path][$method])) {
            return true;
        }

        foreach ($this->patternRoutes as $route) {
            if ($route['method'] === $method && preg_match($route['regex'], $path) === 1) {
                return true;
            }
        }

        return false;
    }

    public function dispatch(string $method, string $path): bool
    {
        $method = strtoupper($method);
        if ($method === 'HEAD') {
            $method = 'GET';
        }

        if (isset($this->exactRoutes[$path])) {
            if (isset($this->exactRoutes[$path][$method])) {
                ($this->exactRoutes[$path][$method])([]);
                return true;
            }

            JsonResponse::error('Method not allowed.', 405);
            return true;
        }

        $pathMatchedOtherMethod = false;
        foreach ($this->patternRoutes as $route) {
            if (preg_match($route['regex'], $path, $matches) === 1) {
                if ($route['method'] !== $method) {
                    $pathMatchedOtherMethod = true;
                    continue;
                }

                $params = [];
                foreach ($matches as $key => $value) {
                    if (is_string($key)) {
                        $params[$key] = $value;
                    }
                }
                ($route['handler'])($params);
                return true;
            }
        }

        if ($pathMatchedOtherMethod) {
            JsonResponse::error('Method not allowed.', 405);
            return true;
        }

        return false;
    }
}
