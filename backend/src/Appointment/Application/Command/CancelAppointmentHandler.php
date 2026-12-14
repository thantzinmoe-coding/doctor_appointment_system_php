<?php

declare(strict_types=1);

namespace App\Appointment\Application\Command;

use App\Appointment\Domain\Repository\AppointmentRepositoryInterface;

final class CancelAppointmentHandler
{
    public function __construct(
        private readonly AppointmentRepositoryInterface $appointments
    ) {
    }

    /** @return array{status:string, message:string} */
    public function __invoke(CancelAppointmentCommand $command): array
    {
        if ($this->appointments->deleteOwnedByEmail($command->bookingId, $command->userEmail)) {
            return ['status' => 'success', 'message' => 'Booking successfully canceled.'];
        }

        return ['status' => 'error', 'message' => 'Failed to cancel booking.'];
    }
}
