<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Http\Controller;

use App\Identity\Application\Command\ResendOtpCommand;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Infrastructure\Http\SessionAuthContext;

final class ResendOtpController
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

        $data = json_decode((string) file_get_contents('php://input'), true);
        if (!is_array($data)) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid JSON data received']);
            return;
        }

        $res = $this->commands->dispatch(new ResendOtpCommand(
            (string) ($data['email'] ?? ''),
            random_int(100000, 999999)
        ));

        if (($res['email_sent'] ?? false) === true) {
            $this->auth->markLoggedInFlag();
        }

        echo json_encode(['status' => $res['status'], 'message' => $res['message']]);
    }
}
