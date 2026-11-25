<?php

declare(strict_types=1);

namespace App\Appointment\Application\Query;

use App\Appointment\Application\DTO\AppointmentItemDto;
use App\Appointment\Domain\Repository\AppointmentRepositoryInterface;
use App\Directory\Application\DTO\DoctorSummaryDto;
use App\Directory\Application\Query\GetDoctorByIdQuery;
use App\Shared\Application\Bus\QueryBusInterface;

final class ListDoctorAppointmentsForHospitalAdminHandler
{
    public function __construct(
        private readonly AppointmentRepositoryInterface $appointments,
        private readonly QueryBusInterface $queries
    ) {
    }

    /** @return list<AppointmentItemDto> */
    public function __invoke(ListDoctorAppointmentsForHospitalAdminQuery $query): array
    {
        $rows = $this->appointments->findByDoctorIdOrdered($query->doctorId);
        if ($rows === []) {
            return [];
        }

        /** @var DoctorSummaryDto|null $doctor */
        $doctor = $this->queries->ask(new GetDoctorByIdQuery($query->doctorId));
        $doctorName = $doctor !== null ? $doctor->name : '';

        $items = [];
        foreach ($rows as $a) {
            $items[] = new AppointmentItemDto(
                $a->id() ?? 0,
                $a->doctorId(),
                $doctorName,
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
