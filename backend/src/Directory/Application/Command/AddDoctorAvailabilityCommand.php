<?php

declare(strict_types=1);

namespace App\Directory\Application\Command;

final class AddDoctorAvailabilityCommand
{
    /**
     * @param list<string> $availableDays
     * @param list<string> $availableTimes
     */
    public function __construct(
        public readonly int $doctorId,
        public readonly int $hospitalId,
        public readonly array $availableDays,
        public readonly array $availableTimes
    ) {
    }
}
