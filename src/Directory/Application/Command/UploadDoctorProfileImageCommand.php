<?php

declare(strict_types=1);

namespace App\Directory\Application\Command;

/**
 * Command to upload and persist a doctor's profile image.
 */
final class UploadDoctorProfileImageCommand
{
    public function __construct(
        public readonly int $doctorId,
        public readonly string $tmpFilePath,
        public readonly string $originalFileName,
        public readonly int $uploadError = UPLOAD_ERR_OK
    ) {
    }
}
