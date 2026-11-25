<?php

declare(strict_types=1);

namespace App\Identity\Application\Command;

final class AuthenticateCommand
{
    public function __construct(
        public readonly string $email,
        public readonly string $password
    ) {
    }
}
