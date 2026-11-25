<?php

declare(strict_types=1);

namespace App\Directory\Domain\Repository;

use App\Directory\Domain\Entity\AvailabilitySlot;

interface AvailabilityRepositoryInterface
{
    /** @return list<AvailabilitySlot> */
    public function findByDoctorId(int $doctorId): array;

    /** @return list<AvailabilitySlot> */
    public function findByHospitalId(int $hospitalId): array;

    /** @return list<string> */
    public function findDaysByDoctorAndHospital(int $doctorId, int $hospitalId): array;

    /** @return list<string> */
    public function findTimesByDoctorHospitalAndDay(int $doctorId, int $hospitalId, string $day): array;

    public function countDistinctDoctorsAtHospital(int $hospitalId): int;

    public function addSlot(int $doctorId, int $hospitalId, string $day, string $time): bool;

    public function upsertSlot(int $doctorId, int $hospitalId, string $day, string $time): void;

    public function deleteById(int $id): bool;

    public function deleteByDoctorId(int $doctorId): bool;
}
