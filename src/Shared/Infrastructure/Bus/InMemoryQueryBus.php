<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Bus;

use App\Shared\Application\Bus\QueryBusInterface;
use RuntimeException;

final class InMemoryQueryBus implements QueryBusInterface
{
    /** @var array<string, callable> */
    private array $handlers = [];

    public function register(string $queryClass, callable $handler): void
    {
        $this->handlers[$queryClass] = $handler;
    }

    public function ask(object $query): mixed
    {
        $class = $query::class;
        if (!isset($this->handlers[$class])) {
            throw new RuntimeException("No query handler registered for {$class}");
        }

        return ($this->handlers[$class])($query);
    }
}
