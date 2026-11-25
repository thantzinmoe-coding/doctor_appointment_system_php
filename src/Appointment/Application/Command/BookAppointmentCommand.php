<?php

declare(strict_types=1);

namespace App\Appointment\Application\Command;

final class BookAppointmentCommand
{
    public function __construct(
        public readonly int $doctorId,
        public readonly int $hospitalId,
        public readonly string $userEmail,
        public readonly string $date,
        public readonly string $timeRange,
        public readonly string $patientName,
        public readonly string $symptoms,
        public readonly int $tokenNumber
    ) {
    }
}
