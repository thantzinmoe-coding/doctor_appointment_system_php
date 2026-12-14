<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Http\Controller;

use App\Identity\Application\Command\RequestPasswordResetCommand;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Infrastructure\Http\JsonRequest;
use App\Shared\Infrastructure\Http\JsonResponse;

final class RequestPasswordResetController
{
    public function __construct(
        private readonly CommandBusInterface $commands,
        private readonly JsonRequest $request
    ) {
    }

    public function __invoke(): void
    {
        $email = $this->request->trimmed('email');

        /** @var array{valid:bool, message:string, email_sent?:bool} $res */
        $res = $this->commands->dispatch(new RequestPasswordResetCommand($email));

        $ok = (bool) ($res['valid'] ?? false);
        JsonResponse::send([
            'status' => $ok ? 'success' : 'error',
            'valid' => $ok,
            'message' => $res['message'],
        ], $ok ? 200 : 400);
    }
}
