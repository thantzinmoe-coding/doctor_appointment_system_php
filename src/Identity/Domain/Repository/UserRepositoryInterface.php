<?php

declare(strict_types=1);

namespace App\Identity\Domain\Repository;

use App\Identity\Domain\Entity\User;

interface UserRepositoryInterface
{
    public function findById(int $userId): ?User;

    public function findByEmail(string $email): ?User;

    public function create(string $username, string $email, string $passwordHash, int $otp, string $status): ?int;

    public function markVerified(string $email): bool;

    public function updateOtp(string $email, int $otp): bool;

    public function setForgetPasswordOtp(string $email, int $otp): bool;

    public function resetPassword(string $email, string $passwordHash): bool;

    public function updateProfile(int $userId, string $username, string $email): bool;

    public function updateProfileImage(int $userId, string $filename): bool;
}
