<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Http\Controller;

use App\Identity\Application\Command\UploadProfileImageCommand;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Infrastructure\Http\JsonResponse;
use App\Shared\Infrastructure\Http\JwtAuthContext;

final class UploadProfileImageController
{
    public function __construct(
        private readonly CommandBusInterface $commands,
        private readonly JwtAuthContext $auth
    ) {
    }

    public function __invoke(): void
    {
        $actor = $this->auth->requireRole('user');
        if ($actor === null) {
            return;
        }

        if (!isset($_FILES['profile_image']) || $_FILES['profile_image']['error'] !== UPLOAD_ERR_OK) {
            JsonResponse::error('Invalid file upload.', 400);
            return;
        }

        /** @var array{status:string, imagePath?:string, message?:string} $res */
        $res = $this->commands->dispatch(new UploadProfileImageCommand(
            $actor['actorId'],
            (string) $_FILES['profile_image']['tmp_name'],
            (string) $_FILES['profile_image']['name']
        ));

        $code = ($res['status'] ?? 'error') === 'success' ? 200 : 400;
        JsonResponse::send($res, $code);
    }
}
