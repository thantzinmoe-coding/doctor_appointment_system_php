<?php

declare(strict_types=1);

namespace App\Identity\Application\Command;

final class RequestPasswordResetCommand
{
    public function __construct(
        public readonly string $email
    ) {
    }
}
