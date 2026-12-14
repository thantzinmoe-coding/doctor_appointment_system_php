<?php

declare(strict_types=1);

namespace App\Directory\Application\Query;

use App\Directory\Application\DTO\HospitalDoctorOverviewDto;
use App\Directory\Domain\Repository\AvailabilityRepositoryInterface;
use App\Directory\Domain\Repository\DoctorRepositoryInterface;

final class GetHospitalAvailabilitySummaryHandler
{
    public function __construct(
        private readonly AvailabilityRepositoryInterface $availability,
        private readonly DoctorRepositoryInterface $doctors
    ) {
    }

    /** @return array{totalDoctors:int, doctors:list<HospitalDoctorOverviewDto>} */
    public function __invoke(GetHospitalAvailabilitySummaryQuery $query): array
    {
        $totalDoctors = $this->availability->countDistinctDoctorsAtHospital($query->hospitalId);
        $slots = $this->availability->findByHospitalId($query->hospitalId);

        if ($slots === []) {
            return ['totalDoctors' => $totalDoctors, 'doctors' => []];
        }

        $doctorIds = array_values(array_unique(array_map(static fn ($s) => $s->doctorId(), $slots)));
        $doctorsById = [];
        foreach ($this->doctors->findByIdsOrdered($doctorIds) as $doctor) {
            $doctorsById[$doctor->doctorId() ?? 0] = $doctor;
        }

        $items = [];
        foreach ($slots as $slot) {
            $doctor = $doctorsById[$slot->doctorId()] ?? null;
            if ($doctor === null) {
                continue;
            }
            $items[] = new HospitalDoctorOverviewDto(
                $slot->id() ?? 0,
                $slot->doctorId(),
                $doctor->name(),
                $doctor->jobType(),
                $slot->availableDay(),
                $slot->availableTime()
            );
        }

        return [
            'totalDoctors' => $totalDoctors,
            'doctors' => $items,
        ];
    }
}
