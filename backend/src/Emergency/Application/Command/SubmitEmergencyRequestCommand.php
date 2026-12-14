<?php

declare(strict_types=1);

namespace App\Emergency\Application\Command;

final class SubmitEmergencyRequestCommand
{
    public function __construct(
        public readonly string $patientName,
        public readonly string $symptoms,
        public readonly ?int $hospitalId,
        public readonly string $division,
        public readonly string $township,
        public readonly string $street,
        public readonly ?float $latitude,
        public readonly ?float $longitude
    ) {
    }
}
