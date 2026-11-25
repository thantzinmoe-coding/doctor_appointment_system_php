<?php

declare(strict_types=1);

namespace App\Chat\Application\DTO;

final class ChatMessageDto
{
    public function __construct(
        public readonly int $id,
        public readonly string $username,
        public readonly string $message,
        public readonly ?string $createdAt = null
    ) {
    }
}
