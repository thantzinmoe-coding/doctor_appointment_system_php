<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Persistence;

use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Repository\UserRepositoryInterface;
use PDO;

final class PdoUserRepository implements UserRepositoryInterface
{
    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    public function findById(int $userId): ?User
    {
        $stmt = $this->pdo->prepare('SELECT userid, username, email, password, otp, status, date, profile_image FROM users WHERE userid = :id LIMIT 1');
        $stmt->bindValue(':id', $userId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row !== false ? $this->hydrate($row) : null;
    }

    public function findByEmail(string $email): ?User
    {
        $stmt = $this->pdo->prepare('SELECT userid, username, email, password, otp, status, date, profile_image FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 1');
        $stmt->bindValue(':email', $email, PDO::PARAM_STR);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row !== false ? $this->hydrate($row) : null;
    }

    public function create(string $username, string $email, string $passwordHash, int $otp, string $status): ?int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO users (username, email, password, otp, status) VALUES (:username, :email, :password, :otp, :status) RETURNING userid'
        );
        $ok = $stmt->execute([
            ':username' => $username,
            ':email' => $email,
            ':password' => $passwordHash,
            ':otp' => $otp,
            ':status' => $status,
        ]);

        if (!$ok) {
            return null;
        }

        $newId = $stmt->fetchColumn();
        return $newId !== false ? (int) $newId : null;
    }

    public function markVerified(string $email): bool
    {
        $stmt = $this->pdo->prepare("UPDATE users SET otp = 0, status = 'verified' WHERE LOWER(email) = LOWER(:email)");
        return $stmt->execute([':email' => $email]);
    }

    public function updateOtp(string $email, int $otp): bool
    {
        $stmt = $this->pdo->prepare('UPDATE users SET otp = :otp WHERE LOWER(email) = LOWER(:email)');
        $stmt->execute([':otp' => $otp, ':email' => $email]);
        return $stmt->rowCount() > 0;
    }

    public function setForgetPasswordOtp(string $email, int $otp): bool
    {
        $stmt = $this->pdo->prepare("UPDATE users SET otp = :otp, status = 'unverified' WHERE LOWER(email) = LOWER(:email)");
        $stmt->execute([':otp' => $otp, ':email' => $email]);
        return $stmt->rowCount() > 0;
    }

    public function resetPassword(string $email, string $passwordHash): bool
    {
        $stmt = $this->pdo->prepare("UPDATE users SET password = :password, otp = 0, status = 'verified' WHERE LOWER(email) = LOWER(:email)");
        $stmt->execute([':password' => $passwordHash, ':email' => $email]);
        return $stmt->rowCount() > 0;
    }

    public function updateProfile(int $userId, string $username, string $email): bool
    {
        $stmt = $this->pdo->prepare('UPDATE users SET username = :username, email = :email WHERE userid = :id');
        return $stmt->execute([
            ':username' => $username,
            ':email' => $email,
            ':id' => $userId,
        ]);
    }

    public function updateProfileImage(int $userId, string $filename): bool
    {
        $stmt = $this->pdo->prepare('UPDATE users SET profile_image = :img WHERE userid = :id');
        return $stmt->execute([
            ':img' => $filename,
            ':id' => $userId,
        ]);
    }

    /** @param array<string, mixed> $row */
    private function hydrate(array $row): User
    {
        $id = $row['userid'] ?? $row['userID'] ?? null;

        return new User(
            $id !== null ? (int) $id : null,
            (string) ($row['username'] ?? ''),
            (string) ($row['email'] ?? ''),
            (string) ($row['password'] ?? ''),
            (int) ($row['otp'] ?? 0),
            (string) ($row['status'] ?? ''),
            isset($row['date']) ? (string) $row['date'] : null,
            isset($row['profile_image']) ? (string) $row['profile_image'] : null
        );
    }
}
