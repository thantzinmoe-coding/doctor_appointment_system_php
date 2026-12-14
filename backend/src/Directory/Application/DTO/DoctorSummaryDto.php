<?php

declare(strict_types=1);

namespace App\Directory\Application\DTO;

final class DoctorSummaryDto
{
    public function __construct(
        public readonly int $doctorId,
        public readonly string $name,
        public readonly string $jobType,
        public readonly string $credential,
        public readonly string $gender,
        public readonly float $consultationFee,
        public readonly string $profile,
        public readonly string $profileImage,
        public readonly string $experience,
        public readonly string $email = ''
    ) {
    }
}
