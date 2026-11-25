<?php

declare(strict_types=1);

namespace App\Directory\Presentation\Http\Controller;

use App\Identity\Application\Query\GetUserProfileImageQuery;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Application\Support\MediaUrl;
use App\Shared\Infrastructure\Http\SessionAuthContext;

final class FindHospitalPageController
{
    public function __construct(
        private readonly QueryBusInterface $queries,
        private readonly SessionAuthContext $auth
    ) {
    }

    public function __invoke(): void
    {
        $isLoggedIn = $this->auth->isLoggedIn();
        $userEmail = $this->auth->email() ?? '';
        $profileImage = '/DAS/uploads/bx-user-circle.svg';

        if ($isLoggedIn) {
            $userId = $this->auth->userId();
            if ($userId !== null) {
                $img = $this->queries->ask(new GetUserProfileImageQuery($userId));
                if (is_string($img) && $img !== '') {
                    $profileImage = MediaUrl::resolve($img);
                }
            }
        }

        require __DIR__ . '/../View/find_hospital.php';
    }
}
