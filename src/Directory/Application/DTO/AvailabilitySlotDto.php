<?php

declare(strict_types=1);

namespace App\Directory\Application\DTO;

final class AvailabilitySlotDto
{
    public function __construct(
        public readonly int $id,
        public readonly int $doctorId,
        public readonly int $hospitalId,
        public readonly string $availableDay,
        public readonly string $availableTime
    ) {
    }
}
