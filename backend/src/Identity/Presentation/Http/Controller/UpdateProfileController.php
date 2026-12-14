<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Http\Controller;

use App\Identity\Application\Command\UpdateProfileCommand;
use App\Identity\Presentation\Http\Support\AuthResponseBuilder;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Infrastructure\Http\JsonRequest;
use App\Shared\Infrastructure\Http\JsonResponse;
use App\Shared\Infrastructure\Http\JwtAuthContext;
use App\Shared\Infrastructure\Http\JwtService;

final class UpdateProfileController
{
    public function __construct(
        private readonly CommandBusInterface $commands,
        private readonly JwtAuthContext $auth,
        private readonly JsonRequest $request,
        private readonly JwtService $jwt,
        private readonly AuthResponseBuilder $authResponse
    ) {
    }

    public function __invoke(): void
    {
        $actor = $this->auth->requireRole('user');
        if ($actor === null) {
            return;
        }

        $username = $this->request->trimmed('username');
        $email = $this->request->trimmed('email');

        /** @var array{status:string, message?:string, email?:string, emailChanged?:bool} $res */
        $res = $this->commands->dispatch(new UpdateProfileCommand(
            $actor['actorId'],
            $username,
            $email
        ));

        if (($res['status'] ?? 'error') !== 'success') {
            JsonResponse::error($res['message'] ?? 'Failed to update profile.', 400);
            return;
        }

        $profile = $this->authResponse->resolveActorProfile(
            'user',
            $actor['actorId'],
            (string) ($res['email'] ?? $email)
        );

        $payload = [
            'status' => 'success',
            'message' => $res['message'] ?? 'Profile updated.',
            'emailChanged' => !empty($res['emailChanged']),
            'user' => $profile,
        ];

        if (!empty($res['emailChanged']) && $profile !== null) {
            $payload['accessToken'] = $this->jwt->issueAccessToken([
                'actorId' => $profile['actorId'],
                'role' => $profile['role'],
                'email' => $profile['email'],
                'hospitalId' => null,
            ]);
        }

        JsonResponse::send($payload);
    }
}
