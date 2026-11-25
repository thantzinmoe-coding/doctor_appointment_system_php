<?php

declare(strict_types=1);

namespace App\Directory\Application\Query;

final class GetAvailableTimesForDayQuery
{
    public function __construct(
        public readonly int $hospitalId,
        public readonly int $doctorId,
        public readonly string $day
    ) {
    }
}
