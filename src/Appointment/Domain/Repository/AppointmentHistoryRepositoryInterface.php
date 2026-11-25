<?php

declare(strict_types=1);

namespace App\Appointment\Domain\Repository;

use App\Appointment\Domain\Entity\CompletedAppointment;

interface AppointmentHistoryRepositoryInterface
{
    public function save(CompletedAppointment $record): bool;

    /** @return list<CompletedAppointment> */
    public function findByDoctorId(int $doctorId): array;

    public function updateUserEmail(string $oldEmail, string $newEmail): void;
}
