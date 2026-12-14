<?php

declare(strict_types=1);

namespace App\Directory\Application\Query;

final class GetAvailableDaysForDoctorHospitalQuery
{
    public function __construct(
        public readonly int $doctorId,
        public readonly int $hospitalId
    ) {
    }
}
