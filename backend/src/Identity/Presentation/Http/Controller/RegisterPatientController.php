<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Http\Controller;

use App\Identity\Application\Command\RegisterPatientCommand;
use App\Identity\Presentation\Http\Support\AuthResponseBuilder;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Infrastructure\Http\JsonRequest;
use App\Shared\Infrastructure\Http\JsonResponse;

final class RegisterPatientController
{
    public function __construct(
        private readonly CommandBusInterface $commands,
        private readonly JsonRequest $request,
        private readonly AuthResponseBuilder $authResponse
    ) {
    }

    public function __invoke(): void
    {
        $username = $this->request->trimmed('username');
        $email = $this->request->trimmed('email');
        $password = $this->request->string('password');

        /** @var array{status:string, message:string, user_id?:int, email?:string} $res */
        $res = $this->commands->dispatch(new RegisterPatientCommand(
            $username,
            $email,
            $password
        ));

        if (($res['status'] ?? 'error') !== 'success' || !isset($res['user_id'])) {
            JsonResponse::error($res['message'] ?? 'Error creating account.', 400);
            return;
        }

        $profile = $this->authResponse->resolveActorProfile(
            'user',
            (int) $res['user_id'],
            (string) ($res['email'] ?? $email)
        );

        if ($profile === null) {
            JsonResponse::error('Account profile could not be loaded.', 500);
            return;
        }

        $this->authResponse->respondWithTokens($profile, 201);
    }
}
