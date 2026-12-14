<?php

declare(strict_types=1);

namespace App\Directory\Application\Command;

use App\Directory\Domain\Repository\DoctorRepositoryInterface;

final class UpdateDoctorBasicHandler
{
    public function __construct(
        private readonly DoctorRepositoryInterface $doctors
    ) {
    }

    public function __invoke(UpdateDoctorBasicCommand $command): bool
    {
        return $this->doctors->updateProfile(
            $command->doctorId,
            $command->name,
            $command->jobType,
            $command->gender,
            $command->experience,
            $command->consultationFee
        );
    }
}
