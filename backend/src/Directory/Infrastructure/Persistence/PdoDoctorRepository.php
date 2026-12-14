<?php

declare(strict_types=1);

namespace App\Directory\Infrastructure\Persistence;

use App\Directory\Domain\Entity\Doctor;
use App\Directory\Domain\Repository\DoctorRepositoryInterface;
use PDO;

final class PdoDoctorRepository implements DoctorRepositoryInterface
{
    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    public function findById(int $doctorId): ?Doctor
    {
        $stmt = $this->pdo->prepare('SELECT * FROM doctors WHERE doctor_id = :id LIMIT 1');
        $stmt->bindValue(':id', $doctorId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row !== false ? $this->hydrate($row) : null;
    }

    public function findByIdsOrdered(array $doctorIds): array
    {
        $ids = array_values(array_map('intval', $doctorIds));
        if ($ids === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $caseParts = [];
        foreach ($ids as $index => $id) {
            $caseParts[] = 'WHEN ' . $id . ' THEN ' . $index;
        }
        $orderExpr = 'CASE doctor_id ' . implode(' ', $caseParts) . ' ELSE ' . count($ids) . ' END';
        $sql = "SELECT * FROM doctors WHERE doctor_id IN ({$placeholders}) ORDER BY {$orderExpr}";
        $stmt = $this->pdo->prepare($sql);
        foreach ($ids as $index => $id) {
            $stmt->bindValue($index + 1, $id, PDO::PARAM_INT);
        }
        $stmt->execute();
        return $this->hydrateMany($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function findByEmail(string $email): ?Doctor
    {
        $stmt = $this->pdo->prepare('SELECT * FROM doctors WHERE LOWER(email) = LOWER(:email) LIMIT 1');
        $stmt->bindValue(':email', $email, PDO::PARAM_STR);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row !== false ? $this->hydrate($row) : null;
    }

    public function findAll(): array
    {
        $stmt = $this->pdo->query('SELECT * FROM doctors ORDER BY doctor_id ASC');
        return $this->hydrateMany($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function findPaginated(int $limit, int $offset): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM doctors ORDER BY doctor_id ASC LIMIT :limit OFFSET :offset');
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $this->hydrateMany($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function findDistinctJobTypes(): array
    {
        $stmt = $this->pdo->query('SELECT DISTINCT job_type FROM doctors');
        $types = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if (isset($row['job_type'])) {
                $types[] = (string) $row['job_type'];
            }
        }
        return $types;
    }

    public function search(string $search): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM doctors
             WHERE LOWER(name) LIKE LOWER(:q1)
                OR LOWER(job_type) LIKE LOWER(:q2)
                OR LOWER(credential) LIKE LOWER(:q3)'
        );
        $like = '%' . $search . '%';
        $stmt->bindValue(':q1', $like, PDO::PARAM_STR);
        $stmt->bindValue(':q2', $like, PDO::PARAM_STR);
        $stmt->bindValue(':q3', $like, PDO::PARAM_STR);
        $stmt->execute();
        return $this->hydrateMany($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function filter(string $jobType, string $gender): array
    {
        $sql = 'SELECT * FROM doctors WHERE 1=1';
        $params = [];
        if ($jobType !== 'All') {
            $sql .= ' AND job_type = :job_type';
            $params[':job_type'] = $jobType;
        }
        if ($gender !== 'All') {
            $sql .= ' AND gender = :gender';
            $params[':gender'] = $gender;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $this->hydrateMany($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function create(Doctor $doctor): bool
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO doctors (name, job_type, email, password, credential, gender, consultation_fee, profile, experience, profile_image)
             VALUES (:name, :job_type, :email, :password, :credential, :gender, :fee, :profile, :experience, :profile_image)'
        );
        return $stmt->execute([
            ':name' => $doctor->name(),
            ':job_type' => $doctor->jobType(),
            ':email' => $doctor->email(),
            ':password' => $doctor->passwordHash(),
            ':credential' => $doctor->credential(),
            ':gender' => $doctor->gender(),
            ':fee' => $doctor->consultationFee(),
            ':profile' => $doctor->profile(),
            ':experience' => $doctor->experience(),
            ':profile_image' => $doctor->profileImage(),
        ]);
    }

    public function update(Doctor $doctor): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE doctors
             SET name = :name, email = :email, password = :password, job_type = :job_type,
                 credential = :credential, gender = :gender, consultation_fee = :fee,
                 profile = :profile, profile_image = :profile_image, experience = :experience
             WHERE doctor_id = :id'
        );
        return $stmt->execute([
            ':name' => $doctor->name(),
            ':email' => $doctor->email(),
            ':password' => $doctor->passwordHash(),
            ':job_type' => $doctor->jobType(),
            ':credential' => $doctor->credential(),
            ':gender' => $doctor->gender(),
            ':fee' => $doctor->consultationFee(),
            ':profile' => $doctor->profile(),
            ':profile_image' => $doctor->profileImage(),
            ':experience' => $doctor->experience(),
            ':id' => $doctor->doctorId(),
        ]);
    }

    public function updateNameAndJobType(int $doctorId, string $name, string $jobType): bool
    {
        $stmt = $this->pdo->prepare('UPDATE doctors SET name = :name, job_type = :job_type WHERE doctor_id = :id');
        return $stmt->execute([
            ':name' => $name,
            ':job_type' => $jobType,
            ':id' => $doctorId,
        ]);
    }

    public function updateProfile(
        int $doctorId,
        string $name,
        string $jobType,
        string $gender,
        string $experience,
        float $consultationFee
    ): bool {
        $stmt = $this->pdo->prepare(
            'UPDATE doctors SET name = :name, job_type = :job_type, gender = :gender, experience = :experience, consultation_fee = :fee
             WHERE doctor_id = :id'
        );
        return $stmt->execute([
            ':name' => $name,
            ':job_type' => $jobType,
            ':gender' => $gender,
            ':experience' => $experience,
            ':fee' => $consultationFee,
            ':id' => $doctorId,
        ]);
    }

    public function updateProfileImage(int $doctorId, string $profileImage): bool
    {
        $stmt = $this->pdo->prepare('UPDATE doctors SET profile_image = :profile_image WHERE doctor_id = :id');
        return $stmt->execute([
            ':profile_image' => $profileImage,
            ':id' => $doctorId,
        ]);
    }

    public function delete(int $doctorId): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM doctors WHERE doctor_id = :id');
        $stmt->bindValue(':id', $doctorId, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /** @param list<array<string, mixed>> $rows
     *  @return list<Doctor> */
    private function hydrateMany(array $rows): array
    {
        $items = [];
        foreach ($rows as $row) {
            $items[] = $this->hydrate($row);
        }
        return $items;
    }

    /** @param array<string, mixed> $row */
    private function hydrate(array $row): Doctor
    {
        return new Doctor(
            isset($row['doctor_id']) ? (int) $row['doctor_id'] : null,
            (string) ($row['name'] ?? ''),
            (string) ($row['email'] ?? ''),
            (string) ($row['password'] ?? ''),
            (string) ($row['job_type'] ?? ''),
            (string) ($row['credential'] ?? ''),
            (string) ($row['gender'] ?? ''),
            (float) ($row['consultation_fee'] ?? 0.0),
            (string) ($row['profile'] ?? ''),
            (string) ($row['profile_image'] ?? ''),
            (string) ($row['experience'] ?? '')
        );
    }
}
