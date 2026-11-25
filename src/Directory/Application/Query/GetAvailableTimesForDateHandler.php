<?php

declare(strict_types=1);

namespace App\Directory\Application\Query;

use App\Directory\Domain\Repository\AvailabilityRepositoryInterface;

final class GetAvailableTimesForDateHandler
{
    public function __construct(
        private readonly AvailabilityRepositoryInterface $availability
    ) {
    }

    /** @return list<string> */
    public function __invoke(GetAvailableTimesForDateQuery $query): array
    {
        $selectedDay = strtoupper(date('D', strtotime($query->date)));
        return $this->availability->findTimesByDoctorHospitalAndDay($query->doctorId, $query->hospitalId, $selectedDay);
    }
}
