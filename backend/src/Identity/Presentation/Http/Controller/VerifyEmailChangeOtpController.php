<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Http\Controller;

use App\Identity\Application\Command\VerifyEmailChangeOtpCommand;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Infrastructure\Http\JsonRequest;
use App\Shared\Infrastructure\Http\JsonResponse;
use App\Shared\Infrastructure\Http\JwtAuthContext;

final class VerifyEmailChangeOtpController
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

        $email = $this->request->trimmed('email');
        $otp = $this->request->trimmed('otp');

        /** @var array{status:string, message:string} $res */
        $res = $this->commands->dispatch(new VerifyEmailChangeOtpCommand($actor['actorId'], $email, $otp));
        $code = ($res['status'] ?? 'error') === 'success' ? 200 : 400;

        JsonResponse::send($res, $code);
    }
}
