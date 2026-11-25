<?php

declare(strict_types=1);

namespace App\Appointment\Application\DTO;

final class AppointmentItemDto
{
    public function __construct(
        public readonly int $id,
        public readonly int $doctorId,
        public readonly string $doctorName,
        public readonly int $hospitalId,
        public readonly string $hospitalName,
        public readonly string $userEmail,
        public readonly string $appointmentDate,
        public readonly string $startTime,
        public readonly string $endTime,
        public readonly string $patientName,
        public readonly string $symptoms,
        public readonly int $tokenNumber
    ) {
    }
}
