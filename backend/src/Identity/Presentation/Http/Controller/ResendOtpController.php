<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Http\Controller;

use App\Identity\Application\Command\ResendOtpCommand;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Infrastructure\Http\JsonRequest;
use App\Shared\Infrastructure\Http\JsonResponse;

final class ResendOtpController
{
    public function __construct(
        private readonly CommandBusInterface $commands,
        private readonly JsonRequest $request
    ) {
    }

    public function __invoke(): void
    {
        $email = $this->request->trimmed('email');
        if ($email === '') {
            JsonResponse::error('Email address is required.', 400);
            return;
        }

        /** @var array{status:string, message:string, email_sent?:bool} $res */
        $res = $this->commands->dispatch(new ResendOtpCommand(
            $email,
            random_int(100000, 999999)
        ));

        $code = ($res['status'] ?? 'error') === 'success' ? 200 : 400;
        JsonResponse::send([
            'status' => $res['status'],
            'message' => $res['message'],
        ], $code);
    }
}
