<?php

declare(strict_types=1);

namespace App\Emergency\Domain\Repository;

use App\Emergency\Domain\Entity\EmergencyRequest;

interface EmergencyRequestRepositoryInterface
{
    public function save(EmergencyRequest $request): bool;

    /** @return list<EmergencyRequest> */
    public function findAll(): array;

    /** @return list<EmergencyRequest> */
    public function findByHospitalId(int $hospitalId): array;

    public function countAll(): int;

    public function countByHospitalId(int $hospitalId): int;
}
