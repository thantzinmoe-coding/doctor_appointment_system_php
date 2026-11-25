<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Http\Controller;

use App\Identity\Application\Command\UpdateProfileCommand;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Infrastructure\Http\SessionAuthContext;

final class UpdateProfileController
{
    public function __construct(
        private readonly CommandBusInterface $commands,
        private readonly SessionAuthContext $auth
    ) {
    }

    public function __invoke(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
            return;
        }

        if (!$this->auth->isLoggedIn()) {
            echo json_encode(['status' => 'error', 'message' => 'Unauthorized.']);
            return;
        }

        $userId = $this->auth->userId();
        if ($userId === null || $userId <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Unauthorized.']);
            return;
        }

        /** @var array{status:string, message?:string, email?:string, emailChanged?:bool} $res */
        $res = $this->commands->dispatch(new UpdateProfileCommand(
            $userId,
            (string) ($_POST['username'] ?? ''),
            (string) ($_POST['email'] ?? '')
        ));

        if (($res['status'] ?? '') === 'success' && !empty($res['emailChanged']) && !empty($res['email'])) {
            $this->auth->setEmail((string) $res['email']);
        }

        echo json_encode([
            'status' => $res['status'] ?? 'error',
            'message' => $res['message'] ?? '',
        ]);
    }
}
