<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Http\Controller;

use App\Identity\Application\Command\ResetPasswordCommand;
use App\Shared\Application\Bus\CommandBusInterface;

final class ResetPasswordController
{
    public function __construct(
        private readonly CommandBusInterface $commands
    ) {
    }

    public function __invoke(): void
    {
        header('Content-Type: application/json');
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            echo json_encode(['status' => 'error', 'message' => 'Internal server error!']);
            return;
        }

        $res = $this->commands->dispatch(new ResetPasswordCommand(
            (string) ($_POST['email'] ?? ''),
            (string) ($_POST['password'] ?? '')
        ));

        echo json_encode($res);
    }
}
