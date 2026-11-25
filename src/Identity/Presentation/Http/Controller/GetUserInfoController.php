<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Http\Controller;

use App\Identity\Application\DTO\UserProfileDto;
use App\Identity\Application\Query\GetUserProfileQuery;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Infrastructure\Http\SessionAuthContext;

final class GetUserInfoController
{
    public function __construct(
        private readonly QueryBusInterface $queries,
        private readonly SessionAuthContext $auth
    ) {
    }

    public function __invoke(): void
    {
        $userId = $this->auth->userId();
        if ($userId === null) {
            echo json_encode(['status' => 'error', 'message' => 'User ID not found in session']);
            return;
        }

        /** @var UserProfileDto|null $user */
        $user = $this->queries->ask(new GetUserProfileQuery($userId));
        if ($user === null) {
            echo json_encode(['status' => 'error', 'message' => 'User not found']);
            return;
        }

        echo json_encode([
            'status' => 'success',
            'data' => [
                'userID' => $user->userId,
                'username' => $user->username,
                'email' => $user->email,
                'status' => $user->status,
                'date' => $user->date,
            ],
        ]);
    }
}
