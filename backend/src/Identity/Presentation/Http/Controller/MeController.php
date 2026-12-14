<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Http\Controller;

use App\Identity\Presentation\Http\Support\AuthResponseBuilder;
use App\Shared\Infrastructure\Http\JsonResponse;
use App\Shared\Infrastructure\Http\JwtAuthContext;

final class MeController
{
    public function __construct(
        private readonly JwtAuthContext $auth,
        private readonly AuthResponseBuilder $authResponse
    ) {
    }

    public function __invoke(): void
    {
        $actor = $this->auth->requireAuthenticated();
        if ($actor === null) {
            return;
        }

        $profile = $this->authResponse->resolveActorProfile(
            $actor['role'],
            $actor['actorId'],
            $actor['email'],
            $actor['hospitalId']
        );

        if ($profile === null) {
            JsonResponse::error('Actor profile not found.', 404);
            return;
        }

        JsonResponse::send([
            'status' => 'success',
            'user' => $profile,
        ]);
    }
}
