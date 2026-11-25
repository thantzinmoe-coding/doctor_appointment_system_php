<?php

declare(strict_types=1);

namespace App\Directory\Application\Query;

final class SearchHospitalsQuery
{
    public function __construct(
        public readonly string $search = '',
        public readonly string $location = '',
        public readonly string $specialty = '',
        public readonly int $emergency = -1
    ) {
    }
}
