<?php

declare(strict_types=1);

namespace App\Directory\Application\Command;

use App\Directory\Domain\Entity\Doctor;
use App\Directory\Domain\Repository\DoctorRepositoryInterface;

final class SaveDoctorHandler
{
    public function __construct(
        private readonly DoctorRepositoryInterface $doctors
    ) {
    }

    public function __invoke(SaveDoctorCommand $command): bool
    {
        $passwordHash = password_hash($command->rawPassword, PASSWORD_DEFAULT);

        $doctor = new Doctor(
            $command->doctorId,
            $command->name,
            $command->email,
            $passwordHash,
            $command->jobType,
            $command->credential,
            $command->gender,
            $command->consultationFee,
            $command->profile,
            $command->profileImage,
            $command->experience
        );

        if ($command->doctorId !== null && $command->doctorId > 0) {
            return $this->doctors->update($doctor);
        }

        return $this->doctors->create($doctor);
    }
}
