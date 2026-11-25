<?php

declare(strict_types=1);

namespace App\Identity\Application\Command;

final class CreateAdminCommand
{
    public function __construct(
        public readonly string $name,
        public readonly string $email,
        public readonly string $password,
        public readonly ?int $hospitalId,
        public readonly string $role
    ) {
    }
}
