<?php

declare(strict_types=1);

namespace App\Directory\Presentation\Http\Controller;

use App\Directory\Application\Command\UploadHospitalProfileImageCommand;
use App\Directory\Presentation\Http\Support\ProfileImageUploadResponder;
use App\Shared\Infrastructure\Http\SessionAuthContext;

/**
 * Authenticated endpoint for a hospital admin to upload their hospital's profile photo.
 */
final class UploadHospitalProfileImageController
{
    public function __construct(
        private readonly SessionAuthContext $auth,
        private readonly ProfileImageUploadResponder $responder
    ) {
    }

    public function __invoke(): void
    {
        $this->responder->handle(
            $this->auth->hospitalId(),
            'Hospital admin session required to upload a hospital profile image.',
            static fn (int $hospitalId, string $tmpPath, string $origName, int $uploadError) =>
                new UploadHospitalProfileImageCommand($hospitalId, $tmpPath, $origName, $uploadError)
        );
    }
}
