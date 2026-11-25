<?php

declare(strict_types=1);

namespace App\Appointment\Application\Command;

use App\Appointment\Domain\Entity\CompletedAppointment;
use App\Appointment\Domain\Repository\AppointmentHistoryRepositoryInterface;
use App\Appointment\Domain\Repository\AppointmentRepositoryInterface;

final class CompleteAppointmentHandler
{
    public function __construct(
        private readonly AppointmentRepositoryInterface $appointments,
        private readonly AppointmentHistoryRepositoryInterface $history
    ) {
    }

    /** @return array{status:string, message:string} */
    public function __invoke(CompleteAppointmentCommand $command): array
    {
        $booking = $this->appointments->findById($command->bookingId);
        if ($booking === null) {
            return ['status' => 'error', 'message' => 'Appointment not found'];
        }

        $this->history->save(new CompletedAppointment(
            null,
            $booking->doctorId(),
            $booking->hospitalId(),
            $booking->userEmail(),
            $booking->appointmentDate(),
            $booking->startTime(),
            $booking->endTime(),
            $booking->patientName(),
            $booking->symptoms()
        ));

        if ($this->appointments->deleteById($command->bookingId)) {
            return ['status' => 'success', 'message' => 'Appointment deleted successfully'];
        }

        return ['status' => 'error', 'message' => 'Failed to delete appointment'];
    }
}
