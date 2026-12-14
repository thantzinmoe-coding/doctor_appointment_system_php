<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Bus;

use App\Shared\Application\Bus\CommandBusInterface;
use RuntimeException;

final class InMemoryCommandBus implements CommandBusInterface
{
    /** @var array<string, callable> */
    private array $handlers = [];

    public function register(string $commandClass, callable $handler): void
    {
        $this->handlers[$commandClass] = $handler;
    }

    public function dispatch(object $command): mixed
    {
        $class = $command::class;
        if (!isset($this->handlers[$class])) {
            throw new RuntimeException("No command handler registered for {$class}");
        }

        return ($this->handlers[$class])($command);
    }
}
