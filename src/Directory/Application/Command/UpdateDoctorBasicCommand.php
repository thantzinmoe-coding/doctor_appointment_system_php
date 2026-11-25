<?php

declare(strict_types=1);

namespace App\Directory\Application\Command;

final class UpdateDoctorBasicCommand
{
    public function __construct(
        public readonly int $doctorId,
        public readonly string $name,
        public readonly string $jobType,
        public readonly string $gender,
        public readonly string $experience,
        public readonly float $consultationFee
    ) {
    }
}
