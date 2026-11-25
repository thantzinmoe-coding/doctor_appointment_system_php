<?php

declare(strict_types=1);

namespace App\Directory\Application\Query;

final class GetHospitalsByIdsQuery
{
    /** @param list<int> $hospitalIds */
    public function __construct(
        public readonly array $hospitalIds
    ) {
    }
}
