<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Http\Controller;

use App\Identity\Application\Command\ResetPasswordCommand;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Infrastructure\Http\JsonRequest;
use App\Shared\Infrastructure\Http\JsonResponse;

final class ResetPasswordController
{
    public function __construct(
        private readonly CommandBusInterface $commands,
        private readonly JsonRequest $request
    ) {
    }

    public function __invoke(): void
    {
        /** @var array{status:string, message:string} $res */
        $res = $this->commands->dispatch(new ResetPasswordCommand(
            $this->request->trimmed('email'),
            $this->request->string('password')
        ));

        $code = ($res['status'] ?? 'error') === 'success' ? 200 : 400;
        JsonResponse::send($res, $code);
    }
}
