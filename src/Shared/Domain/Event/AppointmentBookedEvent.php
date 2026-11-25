<?php

declare(strict_types=1);

namespace App\Shared\Domain\Event;

final class AppointmentBookedEvent implements DomainEventInterface
{
    public bool $emailSent = false;

    public function __construct(
        public readonly string $patientName,
        public readonly string $patientEmail,
        public readonly string $doctorName,
        public readonly string $hospitalName,
        public readonly string $hospitalLocation,
        public readonly string $symptoms,
        public readonly string $appointmentDate,
        public readonly string $appointmentTime,
        public readonly int $tokenNumber
    ) {
    }
}
