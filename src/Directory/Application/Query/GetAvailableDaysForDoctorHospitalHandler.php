<?php

declare(strict_types=1);

namespace App\Directory\Application\Query;

use App\Directory\Domain\Repository\AvailabilityRepositoryInterface;

final class GetAvailableDaysForDoctorHospitalHandler
{
    public function __construct(
        private readonly AvailabilityRepositoryInterface $availability
    ) {
    }

    /** @return list<string> */
    public function __invoke(GetAvailableDaysForDoctorHospitalQuery $query): array
    {
        return $this->availability->findDaysByDoctorAndHospital($query->doctorId, $query->hospitalId);
    }
}
