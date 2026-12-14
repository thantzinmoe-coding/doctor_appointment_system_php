<?php

declare(strict_types=1);

namespace App\Identity\Domain\Entity;

final class Admin
{
    public function __construct(
        private readonly ?int $adminId,
        private readonly string $adminName,
        private readonly string $email,
        private readonly string $passwordHash,
        private readonly ?int $hospitalId,
        private readonly string $role
    ) {
    }

    public function adminId(): ?int
    {
        return $this->adminId;
    }

    public function adminName(): string
    {
        return $this->adminName;
    }

    public function email(): string
    {
        return $this->email;
    }

    public function passwordHash(): string
    {
        return $this->passwordHash;
    }

    public function hospitalId(): ?int
    {
        return $this->hospitalId;
    }

    public function role(): string
    {
        return $this->role;
    }
}
