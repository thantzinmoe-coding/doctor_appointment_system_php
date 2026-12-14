<?php

declare(strict_types=1);

namespace App\Appointment\Application\Command;

final class RescheduleAppointmentCommand
{
    public function __construct(
        public readonly int $bookingId,
        public readonly string $newDate,
        public readonly string $newTime
    ) {
    }
}
