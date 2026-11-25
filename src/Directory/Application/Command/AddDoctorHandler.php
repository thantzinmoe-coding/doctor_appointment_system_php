<?php

declare(strict_types=1);

namespace App\Directory\Application\Command;

use App\Directory\Domain\Entity\Doctor;
use App\Directory\Domain\Repository\DoctorRepositoryInterface;
use App\Directory\Domain\Service\ProfileImageStorageInterface;

final class AddDoctorHandler
{
    public function __construct(
        private readonly DoctorRepositoryInterface $doctors,
        private readonly ProfileImageStorageInterface $storage
    ) {
    }

    /** @return array{status:string, message:string} */
    public function __invoke(AddDoctorCommand $command): array
    {
        if (
            $command->name === '' || $command->jobType === '' || $command->email === '' ||
            $command->rawPassword === '' || $command->credential === '' || $command->gender === '' ||
            $command->consultationFee == 0.0 || $command->profile === '' || $command->experience === ''
        ) {
            return ['status' => 'error', 'message' => 'All fields are required.'];
        }

        if ($command->tmpImagePath === '') {
            return ['status' => 'error', 'message' => 'Profile image is required.'];
        }

        $storedPath = $this->storage->storeUploadedImage(
            $command->tmpImagePath,
            $command->originalImageName,
            $command->prefixDasPath,
            'doctors'
        );

        if ($storedPath === null) {
            return ['status' => 'error', 'message' => 'Failed to upload profile image.'];
        }

        $hashedPassword = password_hash($command->rawPassword, PASSWORD_DEFAULT);

        $ok = $this->doctors->create(new Doctor(
            null,
            $command->name,
            $command->email,
            $hashedPassword,
            $command->jobType,
            $command->credential,
            $command->gender,
            $command->consultationFee,
            $command->profile,
            $storedPath,
            $command->experience
        ));

        return $ok
            ? ['status' => 'success', 'message' => 'Doctor added successfully!']
            : ['status' => 'error', 'message' => 'Failed to add doctor.'];
    }
}
