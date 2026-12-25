<?php

declare(strict_types=1);

namespace App\Identity\Domain\Repository;

use App\Identity\Domain\Entity\User;

interface UserRepositoryInterface
{
    public function findById(int $userId): ?User;

    public function findByEmail(string $email): ?User;

    public function create(string $username, string $email, string $passwordHash, string $status = 'verified'): ?int;

    public function resetPassword(string $email, string $passwordHash): bool;

    public function updateProfile(int $userId, string $username, string $email): bool;

    public function updateProfileImage(int $userId, string $filename): bool;
}
