<?php

declare(strict_types=1);

namespace App\Emergency\Infrastructure\Persistence;

use App\Emergency\Domain\Entity\EmergencyRequest;
use App\Emergency\Domain\Repository\EmergencyRequestRepositoryInterface;
use PDO;

final class PdoEmergencyRequestRepository implements EmergencyRequestRepositoryInterface
{
    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    public function save(EmergencyRequest $request): bool
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO emergency_requests (patient_name, symptoms, hospital_id, division, township, street, latitude, longitude)
             VALUES (:patient_name, :symptoms, :hospital_id, :division, :township, :street, :latitude, :longitude)'
        );
        return $stmt->execute([
            ':patient_name' => $request->patientName(),
            ':symptoms' => $request->symptoms(),
            ':hospital_id' => $request->hospitalId(),
            ':division' => $request->division(),
            ':township' => $request->township(),
            ':street' => $request->street(),
            ':latitude' => $request->latitude(),
            ':longitude' => $request->longitude(),
        ]);
    }

    public function findAll(): array
    {
        $stmt = $this->pdo->query('SELECT * FROM emergency_requests ORDER BY id DESC');
        return $this->hydrateMany($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function findByHospitalId(int $hospitalId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM emergency_requests WHERE hospital_id = :hospital_id ORDER BY id DESC');
        $stmt->bindValue(':hospital_id', $hospitalId, PDO::PARAM_INT);
        $stmt->execute();
        return $this->hydrateMany($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function countAll(): int
    {
        $row = $this->pdo->query('SELECT COUNT(*) AS total FROM emergency_requests')->fetch(PDO::FETCH_ASSOC);
        return (int) ($row['total'] ?? 0);
    }

    public function countByHospitalId(int $hospitalId): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) AS total FROM emergency_requests WHERE hospital_id = :hospital_id');
        $stmt->bindValue(':hospital_id', $hospitalId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int) ($row['total'] ?? 0);
    }

    /** @param list<array<string, mixed>> $rows
     *  @return list<EmergencyRequest> */
    private function hydrateMany(array $rows): array
    {
        $items = [];
        foreach ($rows as $row) {
            $items[] = new EmergencyRequest(
                isset($row['id']) ? (int) $row['id'] : null,
                (string) ($row['patient_name'] ?? ''),
                (string) ($row['symptoms'] ?? ''),
                (int) ($row['hospital_id'] ?? 0),
                (string) ($row['division'] ?? ''),
                (string) ($row['township'] ?? ''),
                (string) ($row['street'] ?? ''),
                isset($row['latitude']) && $row['latitude'] !== '' ? (float) $row['latitude'] : null,
                isset($row['longitude']) && $row['longitude'] !== '' ? (float) $row['longitude'] : null,
                isset($row['submitted_at']) ? (string) $row['submitted_at'] : null
            );
        }
        return $items;
    }
}
