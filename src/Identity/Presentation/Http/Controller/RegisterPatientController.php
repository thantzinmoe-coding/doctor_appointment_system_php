<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Http\Controller;

use App\Identity\Application\Command\RegisterPatientCommand;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Infrastructure\Http\SessionAuthContext;

final class RegisterPatientController
{
    public function __construct(
        private readonly CommandBusInterface $commands,
        private readonly SessionAuthContext $auth
    ) {
    }

    public function __invoke(): void
    {
        header('Content-Type: application/json');
        $this->auth->ensureStarted();

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return;
        }

        $res = $this->commands->dispatch(new RegisterPatientCommand(
            htmlspecialchars((string) ($_POST['username'] ?? '')),
            (string) ($_POST['email'] ?? ''),
            htmlspecialchars((string) ($_POST['password'] ?? '')),
            random_int(100000, 999999)
        ));

        if ($res['status'] === 'success') {
            $this->auth->setPendingRegistration((int) $res['user_id'], (string) $res['email']);
            $this->auth->markLoggedInFlag();
        }

        echo json_encode(['status' => $res['status'], 'message' => $res['message']]);
    }
}
