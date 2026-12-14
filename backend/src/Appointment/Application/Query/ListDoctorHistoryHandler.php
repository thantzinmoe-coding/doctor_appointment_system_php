<?php

declare(strict_types=1);

namespace App\Appointment\Application\Query;

use App\Appointment\Application\DTO\CompletedAppointmentItemDto;
use App\Appointment\Domain\Repository\AppointmentHistoryRepositoryInterface;
use App\Directory\Application\DTO\HospitalSummaryDto;
use App\Directory\Application\Query\GetHospitalsByIdsQuery;
use App\Shared\Application\Bus\QueryBusInterface;

final class ListDoctorHistoryHandler
{
    public function __construct(
        private readonly AppointmentHistoryRepositoryInterface $history,
        private readonly QueryBusInterface $queries
    ) {
    }

    /** @return list<CompletedAppointmentItemDto> */
    public function __invoke(ListDoctorHistoryQuery $query): array
    {
        $rows = $this->history->findByDoctorId($query->doctorId);
        if ($rows === []) {
            return [];
        }

        $hospitalIds = array_values(array_unique(array_map(static fn ($r) => $r->hospitalId(), $rows)));
        /** @var list<HospitalSummaryDto> $hospitals */
        $hospitals = $this->queries->ask(new GetHospitalsByIdsQuery($hospitalIds));

        $hospitalNames = [];
        foreach ($hospitals as $h) {
            $hospitalNames[$h->hospitalId] = $h->name;
        }

        $items = [];
        foreach ($rows as $row) {
            $items[] = new CompletedAppointmentItemDto(
                $row->id() ?? 0,
                $row->doctorId(),
                $row->hospitalId(),
                $hospitalNames[$row->hospitalId()] ?? '',
                $row->patientName(),
                $row->appointmentDate(),
                $row->startTime(),
                $row->endTime(),
                $row->symptoms()
            );
        }
        return $items;
    }
}
