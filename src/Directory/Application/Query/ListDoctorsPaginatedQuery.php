<?php

declare(strict_types=1);

namespace App\Directory\Application\Query;

final class ListDoctorsPaginatedQuery
{
    public function __construct(
        public readonly int $limit = 20,
        public readonly int $offset = 0
    ) {
    }
}
