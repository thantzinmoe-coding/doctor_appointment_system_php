<?php

declare(strict_types=1);

namespace App\Appointment\Application\Query;

use App\Appointment\Domain\Repository\AppointmentRepositoryInterface;

final class CountAppointmentsHandler
{
    public function __construct(
        private readonly AppointmentRepositoryInterface $appointments
    ) {
    }

    public function __invoke(CountAppointmentsQuery $query): int
    {
        return $this->appointments->countByDoctorAndHospital($query->doctorId, $query->hospitalId);
    }
}
