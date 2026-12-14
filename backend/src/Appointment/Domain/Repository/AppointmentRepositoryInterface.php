<?php

declare(strict_types=1);

namespace App\Appointment\Domain\Repository;

use App\Appointment\Domain\Entity\Appointment;

interface AppointmentRepositoryInterface
{
    public function findById(int $id): ?Appointment;

    public function hasOverlappingBooking(int $doctorId, int $hospitalId, string $date, string $startTime, string $endTime): bool;

    public function create(Appointment $appointment): ?int;

    public function deleteOwnedByEmail(int $bookingId, string $userEmail): bool;

    public function deleteById(int $bookingId): bool;

    public function reschedule(int $bookingId, string $newDate, string $newStartTime): bool;

    /** @return list<int> */
    public function findTokens(int $doctorId, int $hospitalId): array;

    public function countByDoctorAndHospital(int $doctorId, int $hospitalId): int;

    public function countByDoctorId(int $doctorId): int;

    public function countByHospitalId(int $hospitalId): int;

    /** @return list<string> */
    public function findBookedDates(int $doctorId, int $hospitalId): array;

    /** @return list<Appointment> */
    public function findByUserEmailDesc(string $userEmail): array;

    /** @return list<Appointment> */
    public function findByDoctorId(int $doctorId): array;

    /** @return list<Appointment> */
    public function findByDoctorIdOrdered(int $doctorId): array;

    /** @return list<Appointment> */
    public function findByHospitalAndDoctor(int $hospitalId, int $doctorId): array;

    public function updateUserEmail(string $oldEmail, string $newEmail): void;
}
