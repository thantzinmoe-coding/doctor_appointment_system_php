<?php

declare(strict_types=1);

namespace App\Appointment\Application\Query;

use App\Appointment\Application\DTO\AppointmentItemDto;
use App\Appointment\Domain\Repository\AppointmentRepositoryInterface;
use App\Directory\Application\DTO\DoctorSummaryDto;
use App\Directory\Application\DTO\HospitalSummaryDto;
use App\Directory\Application\Query\GetDoctorsByIdsQuery;
use App\Directory\Application\Query\GetHospitalsByIdsQuery;
use App\Shared\Application\Bus\QueryBusInterface;

final class ListPatientAppointmentsHandler
{
    public function __construct(
        private readonly AppointmentRepositoryInterface $appointments,
        private readonly QueryBusInterface $queries
    ) {
    }

    /** @return list<AppointmentItemDto> */
    public function __invoke(ListPatientAppointmentsQuery $query): array
    {
        $rows = $this->appointments->findByUserEmailDesc($query->userEmail);
        if ($rows === []) {
            return [];
        }

        $doctorIds = array_values(array_unique(array_map(static fn ($a) => $a->doctorId(), $rows)));
        $hospitalIds = array_values(array_unique(array_map(static fn ($a) => $a->hospitalId(), $rows)));

        /** @var list<DoctorSummaryDto> $doctors */
        $doctors = $this->queries->ask(new GetDoctorsByIdsQuery($doctorIds));
        /** @var list<HospitalSummaryDto> $hospitals */
        $hospitals = $this->queries->ask(new GetHospitalsByIdsQuery($hospitalIds));

        $doctorNames = [];
        foreach ($doctors as $d) {
            $doctorNames[$d->doctorId] = $d->name;
        }
        $hospitalNames = [];
        foreach ($hospitals as $h) {
            $hospitalNames[$h->hospitalId] = $h->name;
        }

        $items = [];
        foreach ($rows as $a) {
            $items[] = new AppointmentItemDto(
                $a->id() ?? 0,
                $a->doctorId(),
                $doctorNames[$a->doctorId()] ?? '',
                $a->hospitalId(),
                $hospitalNames[$a->hospitalId()] ?? '',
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
