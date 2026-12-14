<?php

declare(strict_types=1);

namespace App\Directory\Application\Command;

final class SaveHospitalCommand
{
    public function __construct(
        public readonly ?int $id,
        public readonly string $name,
        public readonly string $location,
        public readonly ?string $specialty,
        public readonly ?string $contact,
        public readonly ?float $rating,
        public readonly int $emergencyServices,
        public readonly ?string $tmpImagePath = null,
        public readonly ?string $originalImageName = null
    ) {
    }
}
