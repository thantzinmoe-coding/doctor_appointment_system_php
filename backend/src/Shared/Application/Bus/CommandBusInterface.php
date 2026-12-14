<?php

declare(strict_types=1);

namespace App\Shared\Application\Bus;

interface CommandBusInterface
{
    public function register(string $commandClass, callable $handler): void;

    public function dispatch(object $command): mixed;
}
