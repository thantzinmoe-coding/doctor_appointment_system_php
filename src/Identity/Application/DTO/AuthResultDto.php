<?php

declare(strict_types=1);

namespace App\Identity\Application\DTO;

final class AuthResultDto
{
    public function __construct(
        public readonly string $status,
        public readonly string $message,
        public readonly ?int $actorId = null,
        public readonly ?string $email = null,
        public readonly ?string $role = null,
        public readonly ?int $hospitalId = null
    ) {
    }
}
