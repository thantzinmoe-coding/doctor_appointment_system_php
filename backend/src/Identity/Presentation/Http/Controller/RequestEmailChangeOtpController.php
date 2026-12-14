<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Http\Controller;

use App\Identity\Application\Command\RequestEmailChangeOtpCommand;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Infrastructure\Http\JsonRequest;
use App\Shared\Infrastructure\Http\JsonResponse;
use App\Shared\Infrastructure\Http\JwtAuthContext;

final class RequestEmailChangeOtpController
{
    public function __construct(
        private readonly CommandBusInterface $commands,
        private readonly JwtAuthContext $auth,
        private readonly JsonRequest $request
    ) {
    }

    public function __invoke(): void
    {
        $actor = $this->auth->requireRole('user');
        if ($actor === null) {
            return;
        }

        $newEmail = $this->request->trimmed('email');
        $otp = random_int(100000, 999999);

        /** @var array{status:string, message:string, email?:string} $res */
        $res = $this->commands->dispatch(new RequestEmailChangeOtpCommand($actor['actorId'], $newEmail, $otp));
        $code = ($res['status'] ?? 'error') === 'success' ? 200 : 400;

        JsonResponse::send([
            'status' => $res['status'] ?? 'error',
            'message' => $res['message'] ?? 'Unable to send verification code.',
        ], $code);
    }
}
