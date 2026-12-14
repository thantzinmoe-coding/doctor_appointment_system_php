<?php

declare(strict_types=1);

namespace App\Directory\Application\Query;

final class GetDoctorAvailabilityQuery
{
    public function __construct(
        public readonly ?int $doctorId = null,
        public readonly ?int $hospitalId = null
    ) {
    }
}
