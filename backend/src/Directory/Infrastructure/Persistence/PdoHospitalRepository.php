<?php

declare(strict_types=1);

namespace App\Directory\Infrastructure\Persistence;

use App\Directory\Domain\Entity\Hospital;
use App\Directory\Domain\Repository\HospitalRepositoryInterface;
use PDO;

final class PdoHospitalRepository implements HospitalRepositoryInterface
{
    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    public function findAll(): array
    {
        $stmt = $this->pdo->query('SELECT * FROM hospitals ORDER BY hospital_id ASC');
        return $this->hydrateMany($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function findById(int $hospitalId): ?Hospital
    {
        $stmt = $this->pdo->prepare('SELECT * FROM hospitals WHERE hospital_id = :id LIMIT 1');
        $stmt->bindValue(':id', $hospitalId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row !== false ? $this->hydrate($row) : null;
    }

    public function findByIdsOrdered(array $hospitalIds): array
    {
        $ids = array_values(array_map('intval', $hospitalIds));
        if ($ids === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $caseParts = [];
        foreach ($ids as $index => $id) {
            $caseParts[] = 'WHEN ' . $id . ' THEN ' . $index;
        }
        $orderExpr = 'CASE hospital_id ' . implode(' ', $caseParts) . ' ELSE ' . count($ids) . ' END';
        $sql = "SELECT * FROM hospitals WHERE hospital_id IN ({$placeholders}) ORDER BY {$orderExpr}";
        $stmt = $this->pdo->prepare($sql);
        foreach ($ids as $index => $id) {
            $stmt->bindValue($index + 1, $id, PDO::PARAM_INT);
        }
        $stmt->execute();
        return $this->hydrateMany($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function findEmergencyEnabled(): array
    {
        $stmt = $this->pdo->query('SELECT * FROM hospitals WHERE emergency_services = 1');
        return $this->hydrateMany($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function isEmergencyHospital(int $hospitalId): bool
    {
        $stmt = $this->pdo->prepare('SELECT hospital_id FROM hospitals WHERE hospital_id = :id AND emergency_services = 1 LIMIT 1');
        $stmt->bindValue(':id', $hospitalId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC) !== false;
    }

    public function search(string $search, string $location, string $specialty, int $emergency): array
    {
        $conditions = ['1=1'];
        if ($search !== '') {
            $conditions[] = "(LOWER(name) LIKE LOWER(:search) OR LOWER(COALESCE(specialty, '')) LIKE LOWER(:searchSpec))";
        }
        if ($location !== '') {
            $conditions[] = 'LOWER(location) LIKE LOWER(:location)';
        }
        if ($specialty !== '') {
            $conditions[] = 'specialty = :specialty';
        }
        if ($emergency !== -1) {
            $conditions[] = 'emergency_services = :emergency';
        }

        $sql = 'SELECT * FROM hospitals WHERE ' . implode(' AND ', $conditions) . ' ORDER BY hospital_id ASC';
        $stmt = $this->pdo->prepare($sql);

        if ($search !== '') {
            $stmt->bindValue(':search', '%' . $search . '%', PDO::PARAM_STR);
            $stmt->bindValue(':searchSpec', '%' . $search . '%', PDO::PARAM_STR);
        }
        if ($location !== '') {
            $stmt->bindValue(':location', '%' . $location . '%', PDO::PARAM_STR);
        }
        if ($specialty !== '') {
            $stmt->bindValue(':specialty', $specialty, PDO::PARAM_STR);
        }
        if ($emergency !== -1) {
            $stmt->bindValue(':emergency', $emergency, PDO::PARAM_INT);
        }
        $stmt->execute();

        return $this->hydrateMany($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function countAll(): int
    {
        $row = $this->pdo->query('SELECT COUNT(*) AS total FROM hospitals')->fetch(PDO::FETCH_ASSOC);
        return (int) ($row['total'] ?? 0);
    }

    public function create(Hospital $hospital): bool
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO hospitals (name, location, specialty, contact, rating, emergency_services, profile_image)
             VALUES (:name, :location, :specialty, :contact, :rating, :emergency, :profile_image)'
        );
        return $stmt->execute([
            ':name' => $hospital->name(),
            ':location' => $hospital->location(),
            ':specialty' => $hospital->specialty(),
            ':contact' => $hospital->contact(),
            ':rating' => $hospital->rating(),
            ':emergency' => $hospital->emergencyServices(),
            ':profile_image' => $hospital->profileImage(),
        ]);
    }

    public function update(Hospital $hospital): bool
    {
        if ($hospital->profileImage() !== '') {
            $stmt = $this->pdo->prepare(
                'UPDATE hospitals
                 SET name = :name, location = :location, specialty = :specialty,
                     contact = :contact, rating = :rating, emergency_services = :emergency,
                     profile_image = :profile_image
                 WHERE hospital_id = :id'
            );
            return $stmt->execute([
                ':name' => $hospital->name(),
                ':location' => $hospital->location(),
                ':specialty' => $hospital->specialty(),
                ':contact' => $hospital->contact(),
                ':rating' => $hospital->rating(),
                ':emergency' => $hospital->emergencyServices(),
                ':profile_image' => $hospital->profileImage(),
                ':id' => $hospital->hospitalId(),
            ]);
        }

        $stmt = $this->pdo->prepare(
            'UPDATE hospitals
             SET name = :name, location = :location, specialty = :specialty,
                 contact = :contact, rating = :rating, emergency_services = :emergency
             WHERE hospital_id = :id'
        );
        return $stmt->execute([
            ':name' => $hospital->name(),
            ':location' => $hospital->location(),
            ':specialty' => $hospital->specialty(),
            ':contact' => $hospital->contact(),
            ':rating' => $hospital->rating(),
            ':emergency' => $hospital->emergencyServices(),
            ':id' => $hospital->hospitalId(),
        ]);
    }

    public function updateProfileImage(int $hospitalId, string $profileImage): bool
    {
        $stmt = $this->pdo->prepare('UPDATE hospitals SET profile_image = :profile_image WHERE hospital_id = :id');
        return $stmt->execute([
            ':profile_image' => $profileImage,
            ':id' => $hospitalId,
        ]);
    }

    public function delete(int $hospitalId): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM hospitals WHERE hospital_id = :id');
        $stmt->bindValue(':id', $hospitalId, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /** @param list<array<string, mixed>> $rows
     *  @return list<Hospital> */
    private function hydrateMany(array $rows): array
    {
        $items = [];
        foreach ($rows as $row) {
            $items[] = $this->hydrate($row);
        }
        return $items;
    }

    /** @param array<string, mixed> $row */
    private function hydrate(array $row): Hospital
    {
        return new Hospital(
            isset($row['hospital_id']) ? (int) $row['hospital_id'] : null,
            (string) ($row['name'] ?? ''),
            (string) ($row['location'] ?? ''),
            isset($row['specialty']) ? (string) $row['specialty'] : null,
            isset($row['contact']) ? (string) $row['contact'] : null,
            isset($row['rating']) && $row['rating'] !== '' ? (float) $row['rating'] : null,
            isset($row['emergency_services']) && $row['emergency_services'] !== '' ? (int) $row['emergency_services'] : null,
            (string) ($row['profile_image'] ?? '')
        );
    }
}
