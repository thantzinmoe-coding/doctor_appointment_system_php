<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Http\Controller;

use App\Identity\Application\Command\VerifyEmailChangeOtpCommand;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Infrastructure\Http\SessionAuthContext;

/**
 * Verifies the 6-digit OTP stored in Redis for a user's proposed new email address.
 */
final class VerifyEmailChangeOtpController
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

        $email = trim((string) ($_POST['email'] ?? ''));
        $otp = trim((string) ($_POST['otp'] ?? ''));

        $res = $this->commands->dispatch(new VerifyEmailChangeOtpCommand($userId, $email, $otp));
        echo json_encode($res);
    }
}
