<?php

declare(strict_types=1);

namespace App\Directory\Application\DTO;

final class DoctorCredentialDto
{
    public function __construct(
        public readonly int $doctorId,
        public readonly string $email,
        public readonly string $passwordHash
    ) {
    }
}
