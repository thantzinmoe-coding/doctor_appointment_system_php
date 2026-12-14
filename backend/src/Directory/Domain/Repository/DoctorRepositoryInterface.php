<?php

declare(strict_types=1);

namespace App\Directory\Domain\Repository;

use App\Directory\Domain\Entity\Doctor;

interface DoctorRepositoryInterface
{
    public function findById(int $doctorId): ?Doctor;

    /**
     * @param list<int> $doctorIds
     * @return list<Doctor>
     */
    public function findByIdsOrdered(array $doctorIds): array;

    public function findByEmail(string $email): ?Doctor;

    /** @return list<Doctor> */
    public function findAll(): array;

    /** @return list<Doctor> */
    public function findPaginated(int $limit, int $offset): array;

    /** @return list<string> */
    public function findDistinctJobTypes(): array;

    /** @return list<Doctor> */
    public function search(string $search): array;

    /** @return list<Doctor> */
    public function filter(string $jobType, string $gender): array;

    public function create(Doctor $doctor): bool;

    public function update(Doctor $doctor): bool;

    public function updateNameAndJobType(int $doctorId, string $name, string $jobType): bool;

    public function updateProfile(
        int $doctorId,
        string $name,
        string $jobType,
        string $gender,
        string $experience,
        float $consultationFee
    ): bool;

    public function updateProfileImage(int $doctorId, string $profileImage): bool;

    public function delete(int $doctorId): bool;
}
