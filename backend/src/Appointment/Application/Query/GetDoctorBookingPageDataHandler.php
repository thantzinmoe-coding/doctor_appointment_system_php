<?php

declare(strict_types=1);

namespace App\Appointment\Application\Query;

use App\Directory\Application\DTO\AvailabilitySlotDto;
use App\Directory\Application\DTO\DoctorSummaryDto;
use App\Directory\Application\DTO\HospitalSummaryDto;
use App\Directory\Application\Query\GetDoctorAvailabilityQuery;
use App\Directory\Application\Query\GetDoctorByIdQuery;
use App\Directory\Application\Query\GetHospitalsByIdsQuery;
use App\Shared\Application\Bus\QueryBusInterface;

final class GetDoctorBookingPageDataHandler
{
    public function __construct(
        private readonly QueryBusInterface $queries
    ) {
    }

    /**
     * @return array{
     *   doctor: ?DoctorSummaryDto,
     *   availableDays: array<string, list<string>>,
     *   hospitalIds: list<int>,
     *   hospitalNames: list<string>
     * }
     */
    public function __invoke(GetDoctorBookingPageDataQuery $query): array
    {
        /** @var DoctorSummaryDto|null $doctor */
        $doctor = $this->queries->ask(new GetDoctorByIdQuery($query->doctorId));

        /** @var list<AvailabilitySlotDto> $slots */
        $slots = $this->queries->ask(new GetDoctorAvailabilityQuery(doctorId: $query->doctorId));

        $availableDays = [];
        $hospitalIds = [];
        foreach ($slots as $slot) {
            $day = strtoupper($slot->availableDay);
            $availableDays[$day][] = $slot->availableTime;
            $hospitalIds[] = $slot->hospitalId;
        }

        $hospitalNames = [];
        if ($hospitalIds !== []) {
            /** @var list<HospitalSummaryDto> $hospitals */
            $hospitals = $this->queries->ask(new GetHospitalsByIdsQuery($hospitalIds));
            $nameById = [];
            foreach ($hospitals as $h) {
                $nameById[$h->hospitalId] = $h->name;
            }
            // Match legacy ordered lookup (unique hospital IDs in insertion order)
            $seen = [];
            $uniqueNames = [];
            foreach ($hospitalIds as $hid) {
                if (!isset($seen[$hid]) && isset($nameById[$hid])) {
                    $seen[$hid] = true;
                    $uniqueNames[] = $nameById[$hid];
                }
            }
            $hospitalNames = $uniqueNames;
        }

        return [
            'doctor' => $doctor,
            'availableDays' => $availableDays,
            'hospitalIds' => $hospitalIds,
            'hospitalNames' => $hospitalNames,
        ];
    }
}
