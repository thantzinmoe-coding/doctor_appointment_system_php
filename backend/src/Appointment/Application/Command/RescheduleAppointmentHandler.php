<?php

declare(strict_types=1);

namespace App\Appointment\Application\Command;

use App\Appointment\Domain\Repository\AppointmentRepositoryInterface;

final class RescheduleAppointmentHandler
{
    public function __construct(
        private readonly AppointmentRepositoryInterface $appointments
    ) {
    }

    /** @return array{status:string, message:string} */
    public function __invoke(RescheduleAppointmentCommand $command): array
    {
        if ($this->appointments->findById($command->bookingId) === null) {
            return ['status' => 'error', 'message' => 'Booking not found'];
        }

        if ($this->appointments->reschedule($command->bookingId, $command->newDate, $command->newTime)) {
            return ['status' => 'success', 'message' => 'Appointment rescheduled successfully'];
        }

        return ['status' => 'error', 'message' => 'Failed to reschedule appointment'];
    }
}
