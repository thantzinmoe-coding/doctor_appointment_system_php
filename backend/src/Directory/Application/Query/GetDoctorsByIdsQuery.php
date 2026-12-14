<?php

declare(strict_types=1);

namespace App\Directory\Application\Query;

final class GetDoctorsByIdsQuery
{
    /** @param list<int> $doctorIds */
    public function __construct(
        public readonly array $doctorIds
    ) {
    }
}
