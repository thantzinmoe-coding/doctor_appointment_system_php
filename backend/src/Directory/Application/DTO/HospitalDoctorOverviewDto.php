<?php

declare(strict_types=1);

namespace App\Directory\Application\DTO;

final class HospitalDoctorOverviewDto
{
    public function __construct(
        public readonly int $availabilityId,
        public readonly int $doctorId,
        public readonly string $doctorName,
        public readonly string $jobType,
        public readonly string $availableDay,
        public readonly string $availableTime
    ) {
    }
}
