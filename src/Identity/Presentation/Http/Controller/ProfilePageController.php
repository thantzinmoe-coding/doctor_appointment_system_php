<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Http\Controller;

use App\Identity\Application\DTO\UserProfileDto;
use App\Identity\Application\Query\GetUserProfileQuery;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Application\Support\MediaUrl;
use App\Shared\Infrastructure\Http\SessionAuthContext;

final class ProfilePageController
{
    public function __construct(
        private readonly QueryBusInterface $queries,
        private readonly SessionAuthContext $auth
    ) {
    }

    public function __invoke(): void
    {
        if (!$this->auth->isLoggedIn()) {
            header('Location: /DAS/login');
            exit();
        }

        $user_id = $this->auth->userId() ?? 0;
        /** @var UserProfileDto|null $user */
        $user = $this->queries->ask(new GetUserProfileQuery($user_id));
        if ($user === null) {
            echo 'No user found.';
            exit();
        }

        $profileImage = MediaUrl::resolve($user->profileImage, '/DAS/uploads/bx-user-circle.svg');

        require __DIR__ . '/../View/user_profile.php';
    }
}
