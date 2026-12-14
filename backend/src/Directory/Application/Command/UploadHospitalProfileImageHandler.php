<?php

declare(strict_types=1);

namespace App\Directory\Application\Command;

use App\Directory\Application\Service\ProfileImageUploadService;
use App\Directory\Domain\Repository\HospitalRepositoryInterface;

/**
 * Handles uploading and persisting a hospital's profile photo.
 */
final class UploadHospitalProfileImageHandler
{
    public function __construct(
        private readonly HospitalRepositoryInterface $hospitals,
        private readonly ProfileImageUploadService $uploader
    ) {
    }

    /** @return array{status:string, message:string, imagePath?:string} */
    public function __invoke(UploadHospitalProfileImageCommand $command): array
    {
        return $this->uploader->upload(
            $command->hospitalId,
            $command->tmpFilePath,
            $command->originalFileName,
            $command->uploadError,
            fn (int $id, string $filename): bool => $this->hospitals->updateProfileImage($id, $filename),
            'hospitals'
        );
    }
}
