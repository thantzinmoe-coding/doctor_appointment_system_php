<?php

declare(strict_types=1);

namespace App\Directory\Presentation\Http\Controller;

use App\Directory\Application\Command\UploadDoctorProfileImageCommand;
use App\Directory\Presentation\Http\Support\ProfileImageUploadResponder;
use App\Shared\Infrastructure\Http\SessionAuthContext;

/**
 * Authenticated endpoint for a logged-in doctor to upload their profile photo.
 */
final class UploadDoctorProfileImageController
{
    public function __construct(
        private readonly SessionAuthContext $auth,
        private readonly ProfileImageUploadResponder $responder
    ) {
    }

    public function __invoke(): void
    {
        $this->responder->handle(
            $this->auth->doctorId(),
            'Doctor session required to upload a profile image.',
            static fn (int $doctorId, string $tmpPath, string $origName, int $uploadError) =>
                new UploadDoctorProfileImageCommand($doctorId, $tmpPath, $origName, $uploadError)
        );
    }
}
