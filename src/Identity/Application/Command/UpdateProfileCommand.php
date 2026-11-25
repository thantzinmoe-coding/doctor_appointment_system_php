<?php

declare(strict_types=1);

namespace App\Identity\Application\Command;

final class UpdateProfileCommand
{
    public function __construct(
        public readonly int $userId,
        public readonly string $username,
        public readonly string $email
    ) {
    }
}
