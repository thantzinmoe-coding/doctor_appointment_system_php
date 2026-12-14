<?php

declare(strict_types=1);

namespace App\Appointment\Application\Query;

use App\Directory\Application\DTO\AvailabilitySlotDto;
use App\Directory\Application\DTO\DoctorSummaryDto;
use App\Directory\Application\DTO\HospitalSummaryDto;
use App\Directory\Application\Query\GetDoctorAvailabilityQuery;
use App\Directory\Application\Query\GetDoctorsByIdsQuery;
use App\Directory\Application\Query\GetHospitalByIdQuery;
use App\Shared\Application\Bus\QueryBusInterface;

final class GetHospitalBookingPageDataHandler
{
    public function __construct(
        private readonly QueryBusInterface $queries
    ) {
    }

    /**
     * @return array{
     *   hospital: ?HospitalSummaryDto,
     *   availableDays: array<string, list<string>>,
     *   doctorIds: list<int>,
     *   doctorNames: list<string>
     * }
     */
    public function __invoke(GetHospitalBookingPageDataQuery $query): array
    {
        /** @var HospitalSummaryDto|null $hospital */
        $hospital = $this->queries->ask(new GetHospitalByIdQuery($query->hospitalId));

        /** @var list<AvailabilitySlotDto> $slots */
        $slots = $this->queries->ask(new GetDoctorAvailabilityQuery(hospitalId: $query->hospitalId));

        $availableDays = [];
        $doctorIds = [];
        foreach ($slots as $slot) {
            $day = strtoupper($slot->availableDay);
            $availableDays[$day][] = $slot->availableTime;
            $doctorIds[] = $slot->doctorId;
        }

        $doctorNames = [];
        if ($doctorIds !== []) {
            /** @var list<DoctorSummaryDto> $doctors */
            $doctors = $this->queries->ask(new GetDoctorsByIdsQuery($doctorIds));
            $nameById = [];
            foreach ($doctors as $d) {
                $nameById[$d->doctorId] = $d->name;
            }
            $seen = [];
            $uniqueNames = [];
            foreach ($doctorIds as $did) {
                if (!isset($seen[$did]) && isset($nameById[$did])) {
                    $seen[$did] = true;
                    $uniqueNames[] = $nameById[$did];
                }
            }
            $doctorNames = $uniqueNames;
        }

        return [
            'hospital' => $hospital,
            'availableDays' => $availableDays,
            'doctorIds' => $doctorIds,
            'doctorNames' => $doctorNames,
        ];
    }
}
