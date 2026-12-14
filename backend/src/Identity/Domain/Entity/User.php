<?php

declare(strict_types=1);

namespace App\Identity\Domain\Entity;

final class User
{
    public function __construct(
        private readonly ?int $userId,
        private readonly string $username,
        private readonly string $email,
        private readonly string $passwordHash,
        private readonly int $otp,
        private readonly string $status,
        private readonly ?string $date = null,
        private readonly ?string $profileImage = null
    ) {
    }

    public function userId(): ?int
    {
        return $this->userId;
    }

    public function username(): string
    {
        return $this->username;
    }

    public function email(): string
    {
        return $this->email;
    }

    public function passwordHash(): string
    {
        return $this->passwordHash;
    }

    public function otp(): int
    {
        return $this->otp;
    }

    public function status(): string
    {
        return $this->status;
    }

    public function date(): ?string
    {
        return $this->date;
    }

    public function profileImage(): ?string
    {
        return $this->profileImage;
    }

    public function isVerified(): bool
    {
        return $this->status === 'verified';
    }
}
