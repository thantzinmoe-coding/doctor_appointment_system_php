<?php

declare(strict_types=1);

namespace App\Shared\Application\Bus;

interface QueryBusInterface
{
    public function register(string $queryClass, callable $handler): void;

    public function ask(object $query): mixed;
}
