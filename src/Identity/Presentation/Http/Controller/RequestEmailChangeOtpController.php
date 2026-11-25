<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Http\Controller;

use App\Identity\Application\Command\RequestEmailChangeOtpCommand;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Infrastructure\Http\SessionAuthContext;

/**
 * Generates and emails a 6-digit OTP stored in Redis to verify a user's proposed new profile email.
 */
final class RequestEmailChangeOtpController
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

        $newEmail = trim((string) ($_POST['email'] ?? ''));
        $otp = random_int(100000, 999999);

        /** @var array{status:string, message:string, email?:string} $res */
        $res = $this->commands->dispatch(new RequestEmailChangeOtpCommand($userId, $newEmail, $otp));

        echo json_encode([
            'status' => $res['status'] ?? 'error',
            'message' => $res['message'] ?? 'Unable to send verification code.',
        ]);
    }
}
