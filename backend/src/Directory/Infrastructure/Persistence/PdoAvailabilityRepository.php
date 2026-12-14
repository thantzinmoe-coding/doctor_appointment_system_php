<?php

declare(strict_types=1);

namespace App\Directory\Infrastructure\Persistence;

use App\Directory\Domain\Entity\AvailabilitySlot;
use App\Directory\Domain\Repository\AvailabilityRepositoryInterface;
use PDO;

final class PdoAvailabilityRepository implements AvailabilityRepositoryInterface
{
    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    public function findByDoctorId(int $doctorId): array
    {
        $stmt = $this->pdo->prepare('SELECT id, doctor_id, hospital_id, available_day, available_time FROM doctor_hospital WHERE doctor_id = :id');
        $stmt->bindValue(':id', $doctorId, PDO::PARAM_INT);
        $stmt->execute();
        return $this->hydrateMany($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function findByHospitalId(int $hospitalId): array
    {
        $stmt = $this->pdo->prepare('SELECT id, doctor_id, hospital_id, available_day, available_time FROM doctor_hospital WHERE hospital_id = :id');
        $stmt->bindValue(':id', $hospitalId, PDO::PARAM_INT);
        $stmt->execute();
        return $this->hydrateMany($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function findDaysByDoctorAndHospital(int $doctorId, int $hospitalId): array
    {
        $stmt = $this->pdo->prepare('SELECT available_day FROM doctor_hospital WHERE doctor_id = :doctor_id AND hospital_id = :hospital_id');
        $stmt->bindValue(':doctor_id', $doctorId, PDO::PARAM_INT);
        $stmt->bindValue(':hospital_id', $hospitalId, PDO::PARAM_INT);
        $stmt->execute();

        $days = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if (isset($row['available_day'])) {
                $days[] = (string) $row['available_day'];
            }
        }
        return $days;
    }

    public function findTimesByDoctorHospitalAndDay(int $doctorId, int $hospitalId, string $day): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT available_time FROM doctor_hospital
             WHERE hospital_id = :hospital_id AND doctor_id = :doctor_id AND available_day = :day'
        );
        $stmt->bindValue(':hospital_id', $hospitalId, PDO::PARAM_INT);
        $stmt->bindValue(':doctor_id', $doctorId, PDO::PARAM_INT);
        $stmt->bindValue(':day', $day, PDO::PARAM_STR);
        $stmt->execute();

        $times = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if (isset($row['available_time'])) {
                $times[] = (string) $row['available_time'];
            }
        }
        return $times;
    }

    public function countDistinctDoctorsAtHospital(int $hospitalId): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(DISTINCT doctor_id) AS total_doctors FROM doctor_hospital WHERE hospital_id = :hospital_id');
        $stmt->bindValue(':hospital_id', $hospitalId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int) ($row['total_doctors'] ?? 0);
    }

    public function addSlot(int $doctorId, int $hospitalId, string $day, string $time): bool
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO doctor_hospital (doctor_id, hospital_id, available_day, available_time)
             VALUES (:doctor_id, :hospital_id, :day, :time)'
        );
        return $stmt->execute([
            ':doctor_id' => $doctorId,
            ':hospital_id' => $hospitalId,
            ':day' => $day,
            ':time' => $time,
        ]);
    }

    public function upsertSlot(int $doctorId, int $hospitalId, string $day, string $time): void
    {
        $check = $this->pdo->prepare(
            'SELECT available_time FROM doctor_hospital WHERE doctor_id = :doctor_id AND hospital_id = :hospital_id AND available_day = :day LIMIT 1'
        );
        $check->execute([
            ':doctor_id' => $doctorId,
            ':hospital_id' => $hospitalId,
            ':day' => $day,
        ]);
        $existing = $check->fetch(PDO::FETCH_ASSOC);

        if ($existing === false) {
            $this->addSlot($doctorId, $hospitalId, $day, $time);
        } elseif ((string) $existing['available_time'] !== $time) {
            $update = $this->pdo->prepare(
                'UPDATE doctor_hospital SET available_time = :time WHERE doctor_id = :doctor_id AND hospital_id = :hospital_id AND available_day = :day'
            );
            $update->execute([
                ':time' => $time,
                ':doctor_id' => $doctorId,
                ':hospital_id' => $hospitalId,
                ':day' => $day,
            ]);
        }
    }

    public function deleteById(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM doctor_hospital WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function deleteByDoctorId(int $doctorId): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM doctor_hospital WHERE doctor_id = :doctor_id');
        $stmt->bindValue(':doctor_id', $doctorId, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /** @param list<array<string, mixed>> $rows
     *  @return list<AvailabilitySlot> */
    private function hydrateMany(array $rows): array
    {
        $items = [];
        foreach ($rows as $row) {
            $items[] = new AvailabilitySlot(
                isset($row['id']) ? (int) $row['id'] : null,
                (int) ($row['doctor_id'] ?? 0),
                (int) ($row['hospital_id'] ?? 0),
                (string) ($row['available_day'] ?? ''),
                (string) ($row['available_time'] ?? '')
            );
        }
        return $items;
    }
}
