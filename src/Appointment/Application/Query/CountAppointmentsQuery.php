<?php

declare(strict_types=1);

namespace App\Appointment\Application\Query;

final class CountAppointmentsQuery
{
    public function __construct(
        public readonly int $doctorId,
        public readonly int $hospitalId
    ) {
    }
}
