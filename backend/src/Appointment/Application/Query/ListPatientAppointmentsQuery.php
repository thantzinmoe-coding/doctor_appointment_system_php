<?php

declare(strict_types=1);

namespace App\Appointment\Application\Query;

final class ListPatientAppointmentsQuery
{
    public function __construct(
        public readonly string $userEmail
    ) {
    }
}
