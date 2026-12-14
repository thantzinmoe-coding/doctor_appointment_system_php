<?php

declare(strict_types=1);

namespace App\Identity\Domain\Repository;

use App\Identity\Domain\Entity\Admin;

interface AdminRepositoryInterface
{
    public function findByEmail(string $email): ?Admin;

    public function create(string $adminName, string $email, string $passwordHash, ?int $hospitalId, string $role): bool;
}
