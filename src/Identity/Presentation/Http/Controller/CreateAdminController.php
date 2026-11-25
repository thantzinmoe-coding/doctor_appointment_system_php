<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Http\Controller;

use App\Identity\Application\Command\CreateAdminCommand;
use App\Shared\Application\Bus\CommandBusInterface;

final class CreateAdminController
{
    public function __construct(
        private readonly CommandBusInterface $commands
    ) {
    }

    public function __invoke(): void
    {
        header('Content-Type: application/json');
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
            return;
        }

        $res = $this->commands->dispatch(new CreateAdminCommand(
            htmlspecialchars((string) ($_POST['name'] ?? '')),
            (string) ($_POST['email'] ?? ''),
            htmlspecialchars((string) ($_POST['password'] ?? '')),
            isset($_POST['hospitalID']) ? (int) $_POST['hospitalID'] : null,
            htmlspecialchars((string) ($_POST['role'] ?? ''))
        ));

        echo json_encode($res);
    }
}
