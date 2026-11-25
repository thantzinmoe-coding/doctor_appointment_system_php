<?php

declare(strict_types=1);

namespace App\Directory\Application\Command;

use App\Directory\Domain\Repository\AvailabilityRepositoryInterface;

final class AddDoctorAvailabilityHandler
{
    public function __construct(
        private readonly AvailabilityRepositoryInterface $availability
    ) {
    }

    public function __invoke(AddDoctorAvailabilityCommand $command): bool
    {
        if ($command->doctorId <= 0 || $command->availableDays === [] || $command->availableTimes === []) {
            return false;
        }

        foreach ($command->availableDays as $index => $day) {
            $time = $command->availableTimes[$index] ?? '';
            if ($day !== '' && $time !== '') {
                $this->availability->addSlot($command->doctorId, $command->hospitalId, $day, $time);
            }
        }

        return true;
    }
}
