<?php

declare(strict_types=1);

namespace App\Appointment\Application\Query;

use App\Appointment\Application\DTO\AppointmentItemDto;
use App\Appointment\Domain\Repository\AppointmentRepositoryInterface;
use App\Directory\Application\DTO\AvailabilitySlotDto;
use App\Directory\Application\DTO\HospitalSummaryDto;
use App\Directory\Application\Query\GetDoctorAvailabilityQuery;
use App\Directory\Application\Query\GetHospitalsByIdsQuery;
use App\Shared\Application\Bus\QueryBusInterface;

final class GetDoctorDashboardDataHandler
{
    public function __construct(
        private readonly AppointmentRepositoryInterface $appointments,
        private readonly QueryBusInterface $queries
    ) {
    }

    /**
     * @return array{
     *   hospitals: list<array{hospital_id:int, name:string}>,
     *   appointments: list<AppointmentItemDto>
     * }
     */
    public function __invoke(GetDoctorDashboardDataQuery $query): array
    {
        /** @var list<AvailabilitySlotDto> $slots */
        $slots = $this->queries->ask(new GetDoctorAvailabilityQuery(doctorId: $query->doctorId));

        $hospitalRows = [];
        if ($slots !== []) {
            $hospitalIds = array_values(array_unique(array_map(static fn (AvailabilitySlotDto $s) => $s->hospitalId, $slots)));
            /** @var list<HospitalSummaryDto> $hospitals */
            $hospitals = $this->queries->ask(new GetHospitalsByIdsQuery($hospitalIds));
            $hospitalById = [];
            foreach ($hospitals as $h) {
                $hospitalById[$h->hospitalId] = $h->name;
            }
            // Match legacy LEFT JOIN behavior (each slot row for doctor) ordered by hospital name ASC
            foreach ($slots as $slot) {
                if (isset($hospitalById[$slot->hospitalId])) {
                    $hospitalRows[] = [
                        'hospital_id' => $slot->hospitalId,
                        'name' => $hospitalById[$slot->hospitalId],
                    ];
                }
            }
            usort($hospitalRows, static fn (array $a, array $b) => strcmp($a['name'], $b['name']));
        }

        $appts = [];
        foreach ($this->appointments->findByDoctorId($query->doctorId) as $a) {
            $appts[] = new AppointmentItemDto(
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

        return [
            'hospitals' => $hospitalRows,
            'appointments' => $appts,
        ];
    }
}
