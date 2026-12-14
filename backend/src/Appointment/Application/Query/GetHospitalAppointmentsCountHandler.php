<?php

declare(strict_types=1);

namespace App\Appointment\Application\Query;

use App\Appointment\Domain\Repository\AppointmentRepositoryInterface;

final class GetHospitalAppointmentsCountHandler
{
    public function __construct(
        private readonly AppointmentRepositoryInterface $appointments
    ) {
    }

    public function __invoke(GetHospitalAppointmentsCountQuery $query): int
    {
        return $this->appointments->countByHospitalId($query->hospitalId);
    }
}
