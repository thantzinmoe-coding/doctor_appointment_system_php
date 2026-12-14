<?php

declare(strict_types=1);

namespace App\Emergency\Application\Query;

final class ListHospitalEmergencyRequestsQuery
{
    public function __construct(
        public readonly int $hospitalId
    ) {
    }
}
