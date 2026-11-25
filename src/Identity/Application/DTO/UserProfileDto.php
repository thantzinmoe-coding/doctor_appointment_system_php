<?php

declare(strict_types=1);

namespace App\Identity\Application\DTO;

final class UserProfileDto
{
    public function __construct(
        public readonly int $userId,
        public readonly string $username,
        public readonly string $email,
        public readonly string $status,
        public readonly ?string $date,
        public readonly ?string $profileImage
    ) {
    }
}
