<?php

declare(strict_types=1);

namespace App\Directory\Application\Command;

use App\Directory\Domain\Repository\AvailabilityRepositoryInterface;
use App\Directory\Domain\Repository\DoctorRepositoryInterface;

final class UpdateDoctorWithAvailabilityHandler
{
    public function __construct(
        private readonly DoctorRepositoryInterface $doctors,
        private readonly AvailabilityRepositoryInterface $availability
    ) {
    }

    public function __invoke(UpdateDoctorWithAvailabilityCommand $command): bool
    {
        if ($command->name === '' || $command->jobType === '') {
            return false;
        }

        $this->doctors->updateNameAndJobType($command->doctorId, $command->name, $command->jobType);

        foreach ($command->availableDays as $index => $day) {
            $time = trim($command->availableTimes[$index] ?? '');
            if ($time !== '') {
                $this->availability->upsertSlot($command->doctorId, $command->hospitalId, $day, $time);
            }
        }

        return true;
    }
}
