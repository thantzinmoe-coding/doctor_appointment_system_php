<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Http\Controller;

use App\Identity\Application\DTO\UserProfileDto;
use App\Identity\Application\Query\GetUserProfileQuery;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Application\Support\MediaUrl;
use App\Shared\Infrastructure\Http\JsonResponse;
use App\Shared\Infrastructure\Http\JwtAuthContext;

final class GetUserInfoController
{
    public function __construct(
        private readonly QueryBusInterface $queries,
        private readonly JwtAuthContext $auth
    ) {
    }

    public function __invoke(): void
    {
        $actor = $this->auth->requireRole('user');
        if ($actor === null) {
            return;
        }

        /** @var UserProfileDto|null $user */
        $user = $this->queries->ask(new GetUserProfileQuery($actor['actorId']));
        if ($user === null) {
            JsonResponse::error('User not found.', 404);
            return;
        }

        JsonResponse::send([
            'status' => 'success',
            'data' => [
                'userID' => $user->userId,
                'username' => $user->username,
                'email' => $user->email,
                'status' => $user->status,
                'date' => $user->date,
                'profileImage' => MediaUrl::resolve($user->profileImage),
            ],
        ]);
    }
}
