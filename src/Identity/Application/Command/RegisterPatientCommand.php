<?php

declare(strict_types=1);

namespace App\Identity\Application\Command;

final class RegisterPatientCommand
{
    public function __construct(
        public readonly string $username,
        public readonly string $email,
        public readonly string $password,
        public readonly int $otp
    ) {
    }
}
