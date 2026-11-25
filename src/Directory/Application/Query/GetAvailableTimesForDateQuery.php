<?php

declare(strict_types=1);

namespace App\Directory\Application\Query;

final class GetAvailableTimesForDateQuery
{
    public function __construct(
        public readonly int $hospitalId,
        public readonly int $doctorId,
        public readonly string $date
    ) {
    }
}
