<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Http\Controller;

use App\Identity\Application\Command\RequestPasswordResetCommand;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Infrastructure\Http\SessionAuthContext;

final class RequestPasswordResetController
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

        $this->auth->setOtpContentMode('forget');
        $res = $this->commands->dispatch(new RequestPasswordResetCommand(
            (string) ($_POST['email'] ?? '')
        ));

        if (($res['email_sent'] ?? false) === true) {
            $this->auth->markLoggedInFlag();
        }

        echo json_encode(['valid' => $res['valid'], 'message' => $res['message']]);
    }
}
