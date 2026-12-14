<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Http\Controller;

use App\Identity\Application\Command\AuthenticateCommand;
use App\Identity\Application\DTO\AuthResultDto;
use App\Identity\Presentation\Http\Support\AuthResponseBuilder;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Infrastructure\Http\JsonRequest;
use App\Shared\Infrastructure\Http\JsonResponse;

final class LoginController
{
    public function __construct(
        private readonly CommandBusInterface $commands,
        private readonly JsonRequest $request,
        private readonly AuthResponseBuilder $authResponse
    ) {
    }

    public function __invoke(): void
    {
        $email = $this->request->trimmed('email');
        $password = $this->request->string('password');

        /** @var AuthResultDto $result */
        $result = $this->commands->dispatch(new AuthenticateCommand($email, $password));

        if ($result->status === 'verify') {
            JsonResponse::send([
                'status' => 'verify',
                'message' => $result->message,
                'email' => $email,
            ], 403);
            return;
        }

        if ($result->status === 'error' || $result->role === null || $result->actorId === null || $result->email === null) {
            JsonResponse::error($result->message !== '' ? $result->message : 'Invalid credentials.', 401);
            return;
        }

        $profile = $this->authResponse->resolveActorProfile(
            $result->role,
            $result->actorId,
            $result->email,
            $result->hospitalId
        );

        if ($profile === null) {
            JsonResponse::error('Account profile could not be loaded.', 500);
            return;
        }

        $this->authResponse->respondWithTokens($profile);
    }
}
