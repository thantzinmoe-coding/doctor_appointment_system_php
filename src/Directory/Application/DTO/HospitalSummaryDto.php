<?php

declare(strict_types=1);

namespace App\Directory\Application\DTO;

final class HospitalSummaryDto
{
    public function __construct(
        public readonly int $hospitalId,
        public readonly string $name,
        public readonly string $location,
        public readonly ?string $specialty,
        public readonly ?string $contact,
        public readonly ?float $rating,
        public readonly ?int $emergencyServices,
        public readonly string $profileImage
    ) {
    }
}
