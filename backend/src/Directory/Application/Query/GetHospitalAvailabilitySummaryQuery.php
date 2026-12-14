<?php

declare(strict_types=1);

namespace App\Directory\Application\Query;

final class GetHospitalAvailabilitySummaryQuery
{
    public function __construct(
        public readonly int $hospitalId
    ) {
    }
}
