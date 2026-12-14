<?php

declare(strict_types=1);

namespace App\Directory\Application\Query;

final class SearchDoctorsQuery
{
    public function __construct(
        public readonly string $search,
        public readonly string $jobType = 'All',
        public readonly string $gender = 'All'
    ) {
    }
}
