<?php

declare(strict_types=1);

namespace App\Appointment\Application\Command;

final class CompleteAppointmentCommand
{
    public function __construct(
        public readonly int $bookingId
    ) {
    }
}
