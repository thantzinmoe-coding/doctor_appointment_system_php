<?php

declare(strict_types=1);

namespace App\Backoffice\Presentation\Http\Controller;

use App\Directory\Application\DTO\DoctorSummaryDto;
use App\Directory\Application\DTO\HospitalSummaryDto;
use App\Directory\Application\Query\ListAllDoctorsBasicQuery;
use App\Directory\Application\Query\ListAllHospitalsQuery;
use App\Directory\Application\Query\ListDoctorsPaginatedQuery;
use App\Identity\Application\Query\GetUserProfileImageQuery;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Application\Support\MediaUrl;
use App\Shared\Infrastructure\Http\SessionAuthContext;

final class HomePageController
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

        /** @var list<HospitalSummaryDto> $allHospitals */
        $allHospitals = $this->queries->ask(new ListAllHospitalsQuery());
        $featuredHospitals = array_slice($allHospitals, 0, 3);
        $totalHospitals = count($allHospitals);

        /** @var list<DoctorSummaryDto> $featuredDoctors */
        $featuredDoctors = $this->queries->ask(new ListDoctorsPaginatedQuery(3, 0));
        $totalDoctors = count($this->queries->ask(new ListAllDoctorsBasicQuery()));

        require dirname(__DIR__) . '/View/home_page.php';
    }
}
