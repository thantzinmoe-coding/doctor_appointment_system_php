<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Http\Controller;

use App\Identity\Application\Command\UploadProfileImageCommand;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Infrastructure\Http\SessionAuthContext;

final class UploadProfileImageController
{
    public function __construct(
        private readonly CommandBusInterface $commands,
        private readonly SessionAuthContext $auth
    ) {
    }

    public function __invoke(): void
    {
        if (!$this->auth->isLoggedIn()) {
            echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
            return;
        }

        $userId = $this->auth->userId() ?? 0;
        if (!isset($_FILES['profile_image']) || $_FILES['profile_image']['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid file upload.']);
            return;
        }

        $res = $this->commands->dispatch(new UploadProfileImageCommand(
            $userId,
            (string) $_FILES['profile_image']['tmp_name'],
            (string) $_FILES['profile_image']['name']
        ));

        echo json_encode($res);
    }
}
