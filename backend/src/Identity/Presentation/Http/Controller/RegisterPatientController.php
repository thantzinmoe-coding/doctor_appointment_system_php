<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Http\Controller;

use App\Identity\Application\Command\RegisterPatientCommand;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Infrastructure\Http\JsonRequest;
use App\Shared\Infrastructure\Http\JsonResponse;

final class RegisterPatientController
{
    public function __construct(
        private readonly CommandBusInterface $commands,
        private readonly JsonRequest $request
    ) {
    }

    public function __invoke(): void
    {
        $username = $this->request->trimmed('username');
        $email = $this->request->trimmed('email');
        $password = $this->request->string('password');

        /** @var array{status:string, message:string, user_id?:int, email?:string, email_sent?:bool} $res */
        $res = $this->commands->dispatch(new RegisterPatientCommand(
            $username,
            $email,
            $password,
            random_int(100000, 999999)
        ));

        $statusCode = ($res['status'] ?? 'error') === 'success' ? 201 : 400;
        JsonResponse::send([
            'status' => $res['status'],
            'message' => $res['message'],
            'email' => $res['email'] ?? $email,
        ], $statusCode);
    }
}
