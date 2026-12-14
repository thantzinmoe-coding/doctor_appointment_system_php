<?php

declare(strict_types=1);

namespace App\Directory\Presentation\Http\Controller;

use App\Directory\Application\Command\UploadHospitalProfileImageCommand;
use App\Directory\Presentation\Http\Support\ProfileImageUploadResponder;
use App\Shared\Infrastructure\Http\JwtAuthContext;

final class UploadHospitalProfileImageController
{
    public function __construct(
        private readonly JwtAuthContext $auth,
        private readonly ProfileImageUploadResponder $responder
    ) {
    }

    public function __invoke(): void
    {
        $this->responder->handle(
            'hospital',
            $this->auth->hospitalId(),
            'Hospital admin account required to upload a hospital profile image.',
            static fn (int $hospitalId, string $tmpPath, string $origName, int $uploadError) =>
                new UploadHospitalProfileImageCommand($hospitalId, $tmpPath, $origName, $uploadError)
        );
    }
}
