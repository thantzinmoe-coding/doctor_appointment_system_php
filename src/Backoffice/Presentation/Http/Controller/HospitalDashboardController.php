<?php

declare(strict_types=1);

namespace App\Backoffice\Presentation\Http\Controller;

use App\Backoffice\Application\DTO\HospitalDashboardOverviewDto;
use App\Backoffice\Application\Query\GetHospitalDashboardOverviewQuery;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Application\Support\MediaUrl;
use App\Shared\Infrastructure\Http\SessionAuthContext;

final class HospitalDashboardController
{
    public function __construct(
        private readonly QueryBusInterface $queries,
        private readonly SessionAuthContext $auth
    ) {
    }

    public function __invoke(): void
    {
        $hospitalId = $this->auth->hospitalId() ?? 0;

        /** @var HospitalDashboardOverviewDto $overview */
        $overview = $this->queries->ask(new GetHospitalDashboardOverviewQuery($hospitalId));

        $totalDoctors = $overview->totalDoctors;
        $totalAppointments = $overview->totalAppointments;
        $totalEmergencies = $overview->totalEmergencies;
        $doctors = $overview->doctors;
        $emergencyRequests = $overview->emergencyRequests;

        $hospitalName = 'Hospital Admin';
        $hospitalLocation = '';
        $hospitalProfileImage = '/DAS/uploads/hospital1.jpg';
        if ($hospitalId > 0) {
            /** @var \App\Directory\Application\DTO\HospitalSummaryDto|null $hospitalDto */
            $hospitalDto = $this->queries->ask(new \App\Directory\Application\Query\GetHospitalByIdQuery($hospitalId));
            if ($hospitalDto !== null) {
                $hospitalName = $hospitalDto->name;
                $hospitalLocation = $hospitalDto->location;
                $rawImg = trim($hospitalDto->profileImage);
                if ($rawImg !== '') {
                    $hospitalProfileImage = MediaUrl::resolve($rawImg, '/DAS/uploads/hospital1.jpg');
                }
            }
        }

        require dirname(__DIR__) . '/View/hospital_dashboard.php';
    }
}
