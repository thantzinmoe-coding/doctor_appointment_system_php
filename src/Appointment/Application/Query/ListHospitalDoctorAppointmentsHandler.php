<?php

declare(strict_types=1);

namespace App\Appointment\Application\Query;

use App\Appointment\Application\DTO\AppointmentItemDto;
use App\Appointment\Domain\Repository\AppointmentRepositoryInterface;

final class ListHospitalDoctorAppointmentsHandler
{
    public function __construct(
        private readonly AppointmentRepositoryInterface $appointments
    ) {
    }

    /** @return list<AppointmentItemDto> */
    public function __invoke(ListHospitalDoctorAppointmentsQuery $query): array
    {
        $items = [];
        foreach ($this->appointments->findByHospitalAndDoctor($query->hospitalId, $query->doctorId) as $a) {
            $items[] = new AppointmentItemDto(
                $a->id() ?? 0,
                $a->doctorId(),
                '',
                $a->hospitalId(),
                '',
                $a->userEmail(),
                $a->appointmentDate(),
                $a->startTime(),
                $a->endTime(),
                $a->patientName(),
                $a->symptoms(),
                $a->tokenNumber()
            );
        }
        return $items;
    }
}
