<?php

declare(strict_types=1);

namespace App\Directory\Application\Command;

use App\Directory\Domain\Repository\AvailabilityRepositoryInterface;
use App\Directory\Domain\Repository\DoctorRepositoryInterface;

final class DeleteDoctorHandler
{
    public function __construct(
        private readonly AvailabilityRepositoryInterface $availability,
        private readonly DoctorRepositoryInterface $doctors
    ) {
    }

    public function __invoke(DeleteDoctorCommand $command): bool
    {
        $this->availability->deleteByDoctorId($command->doctorId);
        return $this->doctors->delete($command->doctorId);
    }
}
