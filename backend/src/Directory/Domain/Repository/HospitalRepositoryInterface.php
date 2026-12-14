<?php

declare(strict_types=1);

namespace App\Directory\Domain\Repository;

use App\Directory\Domain\Entity\Hospital;

interface HospitalRepositoryInterface
{
    /** @return list<Hospital> */
    public function findAll(): array;

    public function findById(int $hospitalId): ?Hospital;

    /**
     * @param list<int> $hospitalIds
     * @return list<Hospital>
     */
    public function findByIdsOrdered(array $hospitalIds): array;

    /** @return list<Hospital> */
    public function findEmergencyEnabled(): array;

    public function isEmergencyHospital(int $hospitalId): bool;

    /** @return list<Hospital> */
    public function search(string $search, string $location, string $specialty, int $emergency): array;

    public function countAll(): int;

    public function create(Hospital $hospital): bool;

    public function update(Hospital $hospital): bool;

    public function updateProfileImage(int $hospitalId, string $profileImage): bool;

    public function delete(int $hospitalId): bool;
}
