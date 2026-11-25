<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Http\Controller;

use App\Identity\Application\Command\VerifyOtpCommand;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Infrastructure\Http\SessionAuthContext;

final class VerifyOtpController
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
        if (!is_array($data) || ($data['source'] ?? '') !== 'verify') {
            echo json_encode(['status' => 'error', 'message' => 'Invalid source!']);
            return;
        }

        $email = (string) ($data['email'] ?? '');
        $otp = (int) ($data['otp'] ?? 0);
        $content = (string) ($data['content'] ?? '');

        $res = $this->commands->dispatch(new VerifyOtpCommand($email, $otp, $content));
        if ($res['status'] === 'success') {
            $this->auth->markLoggedInFlag();
            $this->auth->setEmail($email);
        }

        echo json_encode($res);
    }
}
