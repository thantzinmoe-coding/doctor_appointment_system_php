<?php

declare(strict_types=1);

namespace App\Directory\Application\Command;

use App\Directory\Domain\Entity\Hospital;
use App\Directory\Domain\Repository\HospitalRepositoryInterface;
use App\Directory\Domain\Service\ProfileImageStorageInterface;

final class SaveHospitalHandler
{
    public function __construct(
        private readonly HospitalRepositoryInterface $hospitals,
        private readonly ProfileImageStorageInterface $storage
    ) {
    }

    public function __invoke(SaveHospitalCommand $command): bool
    {
        $filename = '';
        if ($command->tmpImagePath !== null && $command->tmpImagePath !== '' && $command->originalImageName !== null) {
            $stored = $this->storage->storeUploadedImage($command->tmpImagePath, $command->originalImageName, false, 'hospitals');
            if ($stored === null) {
                return false;
            }
            $filename = $stored;
        }

        $hospital = new Hospital(
            $command->id,
            $command->name,
            $command->location,
            $command->specialty,
            $command->contact,
            $command->rating,
            $command->emergencyServices,
            $filename
        );

        if ($command->id !== null && $command->id > 0) {
            return $this->hospitals->update($hospital);
        }

        return $this->hospitals->create($hospital);
    }
}
