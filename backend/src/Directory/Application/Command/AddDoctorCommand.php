<?php

declare(strict_types=1);

namespace App\Directory\Application\Command;

final class AddDoctorCommand
{
    public function __construct(
        public readonly string $name,
        public readonly string $jobType,
        public readonly string $email,
        public readonly string $rawPassword,
        public readonly string $credential,
        public readonly string $gender,
        public readonly float $consultationFee,
        public readonly string $profile,
        public readonly string $experience,
        public readonly string $tmpImagePath,
        public readonly string $originalImageName,
        public readonly bool $prefixDasPath = true
    ) {
    }
}
