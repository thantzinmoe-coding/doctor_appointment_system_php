<?php

declare(strict_types=1);

namespace App\Directory\Presentation\Http\Controller;

use App\Directory\Application\Query\ListDistinctJobTypesQuery;
use App\Directory\Application\Query\ListDoctorsPaginatedQuery;
use App\Identity\Application\Query\GetUserProfileImageQuery;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Application\Support\MediaUrl;
use App\Shared\Infrastructure\Http\SessionAuthContext;

final class FindDoctorPageController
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

        $jobTypes = $this->queries->ask(new ListDistinctJobTypesQuery());
        $initialDoctors = $this->queries->ask(new ListDoctorsPaginatedQuery(20, 0));

        require __DIR__ . '/../View/find_doctor.php';
    }
}
