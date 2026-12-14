<?php

declare(strict_types=1);

namespace App\Directory\Application\Command;

/**
 * Command to upload and persist a hospital's profile image.
 */
final class UploadHospitalProfileImageCommand
{
    public function __construct(
        public readonly int $hospitalId,
        public readonly string $tmpFilePath,
        public readonly string $originalFileName,
        public readonly int $uploadError = UPLOAD_ERR_OK
    ) {
    }
}
