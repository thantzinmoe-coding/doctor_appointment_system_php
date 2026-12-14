<?php

declare(strict_types=1);

namespace App\Emergency\Application\DTO;

final class EmergencyRequestDto
{
    public function __construct(
        public readonly int $id,
        public readonly string $patientName,
        public readonly string $symptoms,
        public readonly int $hospitalId,
        public readonly string $division,
        public readonly string $township,
        public readonly string $street,
        public readonly ?string $latitude,
        public readonly ?string $longitude,
        public readonly string $submittedAt
    ) {
    }
}
