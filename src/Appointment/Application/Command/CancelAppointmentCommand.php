<?php

declare(strict_types=1);

namespace App\Appointment\Application\Command;

final class CancelAppointmentCommand
{
    public function __construct(
        public readonly int $bookingId,
        public readonly string $userEmail
    ) {
    }
}
