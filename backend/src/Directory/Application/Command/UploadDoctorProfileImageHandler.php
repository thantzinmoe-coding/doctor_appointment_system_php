<?php

declare(strict_types=1);

namespace App\Directory\Application\Command;

use App\Directory\Application\Service\ProfileImageUploadService;
use App\Directory\Domain\Repository\DoctorRepositoryInterface;

/**
 * Handles uploading and persisting a doctor's profile photo.
 */
final class UploadDoctorProfileImageHandler
{
    public function __construct(
        private readonly DoctorRepositoryInterface $doctors,
        private readonly ProfileImageUploadService $uploader
    ) {
    }

    /** @return array{status:string, message:string, imagePath?:string} */
    public function __invoke(UploadDoctorProfileImageCommand $command): array
    {
        return $this->uploader->upload(
            $command->doctorId,
            $command->tmpFilePath,
            $command->originalFileName,
            $command->uploadError,
            fn (int $id, string $filename): bool => $this->doctors->updateProfileImage($id, $filename),
            'doctors'
        );
    }
}
