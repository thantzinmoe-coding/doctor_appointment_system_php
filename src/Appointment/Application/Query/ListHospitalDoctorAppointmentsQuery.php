<?php

declare(strict_types=1);

namespace App\Appointment\Application\Query;

final class ListHospitalDoctorAppointmentsQuery
{
    public function __construct(
        public readonly int $hospitalId,
        public readonly int $doctorId
    ) {
    }
}
