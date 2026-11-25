<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Persistence;

use App\Identity\Domain\Entity\Admin;
use App\Identity\Domain\Repository\AdminRepositoryInterface;
use PDO;

final class PdoAdminRepository implements AdminRepositoryInterface
{
    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    public function findByEmail(string $email): ?Admin
    {
        $stmt = $this->pdo->prepare('SELECT adminID, adminName, email, password, hospital_id, role FROM admins WHERE email = :email LIMIT 1');
        $stmt->bindValue(':email', $email, PDO::PARAM_STR);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            return null;
        }

        return new Admin(
            isset($row['adminID']) ? (int) $row['adminID'] : null,
            (string) ($row['adminName'] ?? ''),
            (string) ($row['email'] ?? ''),
            (string) ($row['password'] ?? ''),
            isset($row['hospital_id']) ? (int) $row['hospital_id'] : null,
            (string) ($row['role'] ?? '')
        );
    }

    public function create(string $adminName, string $email, string $passwordHash, ?int $hospitalId, string $role): bool
    {
        $stmt = $this->pdo->prepare('INSERT INTO admins (adminName, email, password, hospital_id, role) VALUES (?, ?, ?, ?, ?)');
        $stmt->bindValue(1, $adminName, PDO::PARAM_STR);
        $stmt->bindValue(2, $email, PDO::PARAM_STR);
        $stmt->bindValue(3, $passwordHash, PDO::PARAM_STR);
        $stmt->bindValue(4, $hospitalId, PDO::PARAM_INT);
        $stmt->bindValue(5, $role, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }
}
