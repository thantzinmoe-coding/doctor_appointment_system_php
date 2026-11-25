<?php

declare(strict_types=1);

namespace App\Directory\Application\Query;

final class GetDoctorEditDetailsQuery
{
    public function __construct(
        public readonly int $doctorId
    ) {
    }
}
