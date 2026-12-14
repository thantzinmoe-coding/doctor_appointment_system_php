<?php

declare(strict_types=1);

namespace App\Appointment\Application\Command;

use App\Appointment\Domain\Entity\Appointment;
use App\Appointment\Domain\Repository\AppointmentRepositoryInterface;
use App\Directory\Application\DTO\DoctorSummaryDto;
use App\Directory\Application\DTO\HospitalSummaryDto;
use App\Directory\Application\Query\GetDoctorByIdQuery;
use App\Directory\Application\Query\GetHospitalByIdQuery;
use App\Shared\Application\Bus\EventBusInterface;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Domain\Event\AppointmentBookedEvent;

final class BookAppointmentHandler
{
    public function __construct(
        private readonly AppointmentRepositoryInterface $appointments,
        private readonly QueryBusInterface $queries,
        private readonly EventBusInterface $events
    ) {
    }

    /** @return array{message?:string, error?:string} */
    public function __invoke(BookAppointmentCommand $command): array
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $command->date) !== 1 || strtotime($command->date) === false) {
            return ['error' => 'Please provide a valid appointment date (YYYY-MM-DD).'];
        }

        $parts = explode('-', $command->timeRange);
        $startTime = trim($parts[0] ?? '');
        $endTime = trim($parts[1] ?? '');
        if ($startTime === '') {
            return ['error' => 'Please select a valid appointment time slot.'];
        }

        if ($this->appointments->hasOverlappingBooking(
            $command->doctorId,
            $command->hospitalId,
            $command->date,
            $startTime,
            $endTime
        )) {
            return ['error' => 'This time slot is already booked.'];
        }

        $appointmentId = $this->appointments->create(new Appointment(
            null,
            $command->doctorId,
            $command->hospitalId,
            $command->userEmail,
            $command->date,
            $startTime,
            $endTime,
            $command->patientName,
            $command->symptoms,
            $command->tokenNumber
        ));

        if ($appointmentId === null) {
            return ['error' => 'Failed to book appointment.'];
        }

        /** @var DoctorSummaryDto|null $doctor */
        $doctor = $this->queries->ask(new GetDoctorByIdQuery($command->doctorId));
        /** @var HospitalSummaryDto|null $hospital */
        $hospital = $this->queries->ask(new GetHospitalByIdQuery($command->hospitalId));

        $doctorName = $doctor !== null ? $doctor->name : 'Unknown Doctor';
        $hospitalName = $hospital !== null ? $hospital->name : 'Unknown Hospital';
        $location = $hospital !== null ? $hospital->location : 'Unknown Location';

        $this->events->dispatch(new AppointmentBookedEvent(
            $command->patientName,
            $command->userEmail,
            $doctorName,
            $hospitalName,
            $location,
            $command->symptoms,
            date('d M Y', strtotime($command->date)),
            "{$startTime}-{$endTime}",
            $command->tokenNumber
        ));

        return ['message' => "Booking successful! Appointment ID: {$appointmentId} - Confirmation email sent."];
    }
}
