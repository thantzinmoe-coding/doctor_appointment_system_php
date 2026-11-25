<?php

declare(strict_types=1);

namespace App\Directory\Application\Query;

final class GetDoctorByIdQuery
{
    public function __construct(
        public readonly int $doctorId
    ) {
    }
}
