<?php

declare(strict_types=1);

namespace App\Backoffice\Application\Query;

final class GetHospitalDashboardOverviewQuery
{
    public function __construct(
        public readonly int $hospitalId
    ) {
    }
}
