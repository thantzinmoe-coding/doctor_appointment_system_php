<?php

declare(strict_types=1);

namespace App\Directory\Application\Query;

use App\Directory\Domain\Repository\AvailabilityRepositoryInterface;

final class GetAvailableTimesForDayHandler
{
    public function __construct(
        private readonly AvailabilityRepositoryInterface $availability
    ) {
    }

    /** @return list<string> */
    public function __invoke(GetAvailableTimesForDayQuery $query): array
    {
        return $this->availability->findTimesByDoctorHospitalAndDay(
            $query->doctorId,
            $query->hospitalId,
            strtoupper($query->day)
        );
    }
}
