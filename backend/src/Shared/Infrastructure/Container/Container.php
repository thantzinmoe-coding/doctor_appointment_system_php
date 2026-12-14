<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Container;

use RuntimeException;

final class Container
{
    /** @var array<string, callable> */
    private array $bindings = [];

    /** @var array<string, bool> */
    private array $singletons = [];

    /** @var array<string, mixed> */
    private array $instances = [];

    public function bind(string $id, callable $factory): void
    {
        $this->bindings[$id] = $factory;
        unset($this->singletons[$id], $this->instances[$id]);
    }

    public function singleton(string $id, callable $factory): void
    {
        $this->bindings[$id] = $factory;
        $this->singletons[$id] = true;
        unset($this->instances[$id]);
    }

    public function instance(string $id, mixed $object): void
    {
        $this->instances[$id] = $object;
        $this->singletons[$id] = true;
    }

    public function has(string $id): bool
    {
        return array_key_exists($id, $this->instances) || isset($this->bindings[$id]);
    }

    public function get(string $id): mixed
    {
        if (array_key_exists($id, $this->instances)) {
            return $this->instances[$id];
        }

        if (!isset($this->bindings[$id])) {
            throw new RuntimeException("Service not bound in container: {$id}");
        }

        $resolved = ($this->bindings[$id])($this);

        if (isset($this->singletons[$id])) {
            $this->instances[$id] = $resolved;
        }

        return $resolved;
    }
}
