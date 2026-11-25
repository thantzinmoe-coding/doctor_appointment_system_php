<?php

declare(strict_types=1);

namespace App\Appointment\Application\Query;

final class CountDoctorAppointmentsQuery
{
    public function __construct(
        public readonly int $doctorId
    ) {
    }
}
