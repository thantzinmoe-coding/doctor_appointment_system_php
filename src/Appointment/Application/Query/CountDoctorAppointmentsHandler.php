<?php

declare(strict_types=1);

namespace App\Appointment\Application\Query;

use App\Appointment\Domain\Repository\AppointmentRepositoryInterface;

final class CountDoctorAppointmentsHandler
{
    public function __construct(
        private readonly AppointmentRepositoryInterface $appointments
    ) {
    }

    public function __invoke(CountDoctorAppointmentsQuery $query): int
    {
        return $this->appointments->countByDoctorId($query->doctorId);
    }
}
