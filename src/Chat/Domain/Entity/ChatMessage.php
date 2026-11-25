<?php

declare(strict_types=1);

namespace App\Chat\Domain\Entity;

final class ChatMessage
{
    public function __construct(
        private readonly ?int $id,
        private readonly string $username,
        private readonly string $message,
        private readonly ?string $createdAt = null
    ) {
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function username(): string
    {
        return $this->username;
    }

    public function message(): string
    {
        return $this->message;
    }

    public function createdAt(): ?string
    {
        return $this->createdAt;
    }
}
