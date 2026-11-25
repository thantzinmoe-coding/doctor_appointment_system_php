<?php

declare(strict_types=1);

namespace App\Directory\Application\Query;

final class IsEmergencyHospitalQuery
{
    public function __construct(
        public readonly int $hospitalId
    ) {
    }
}
