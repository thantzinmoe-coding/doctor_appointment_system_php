<?php

declare(strict_types=1);

namespace App\Appointment\Application\DTO;

final class CompletedAppointmentItemDto
{
    public function __construct(
        public readonly int $id,
        public readonly int $doctorId,
        public readonly int $hospitalId,
        public readonly string $hospitalName,
        public readonly string $patientName,
        public readonly string $appointmentDate,
        public readonly string $startTime,
        public readonly string $endTime,
        public readonly string $symptoms
    ) {
    }
}
