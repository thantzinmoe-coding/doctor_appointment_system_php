<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Http\Controller;

use App\Identity\Application\Command\AuthenticateCommand;
use App\Identity\Application\DTO\AuthResultDto;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Infrastructure\Http\SessionAuthContext;

final class LoginController
{
    public function __construct(
        private readonly CommandBusInterface $commands,
        private readonly SessionAuthContext $auth
    ) {
    }

    public function __invoke(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return;
        }

        $email = (string) ($_POST['email'] ?? '');
        $password = htmlspecialchars((string) ($_POST['password'] ?? ''));

        /** @var AuthResultDto $result */
        $result = $this->commands->dispatch(new AuthenticateCommand($email, $password));

        if ($result->role === 'user' && $result->actorId !== null && $result->email !== null) {
            $this->auth->loginPatient($result->actorId, $result->email);
        } elseif ($result->role === 'doctor' && $result->actorId !== null && $result->email !== null) {
            $this->auth->loginDoctor($result->actorId, $result->email);
        } elseif ($result->role !== null && $result->email !== null && in_array($result->role, ['hospital', 'system'], true)) {
            $this->auth->loginAdmin($result->email, $result->role, $result->hospitalId);
        }

        echo json_encode([
            'status' => $result->status,
            'message' => $result->message,
        ]);
    }
}
