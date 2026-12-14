<?php

declare(strict_types=1);

namespace App\Backoffice\Presentation\Http\Controller;

use App\Backoffice\Application\DTO\HospitalDashboardOverviewDto;
use App\Backoffice\Application\Query\GetHospitalDashboardOverviewQuery;
use App\Directory\Application\DTO\HospitalSummaryDto;
use App\Directory\Application\Query\GetHospitalByIdQuery;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Application\Support\MediaUrl;
use App\Shared\Infrastructure\Http\JsonResponse;
use App\Shared\Infrastructure\Http\JwtAuthContext;

final class HospitalDashboardController
{
    public function __construct(
        private readonly QueryBusInterface $queries,
        private readonly JwtAuthContext $auth
    ) {
    }

    public function __invoke(): void
    {
        $actor = $this->auth->requireRole('hospital');
        if ($actor === null) {
            return;
        }

        $hospitalId = $actor['hospitalId'] ?? 0;

        /** @var HospitalDashboardOverviewDto $overview */
        $overview = $this->queries->ask(new GetHospitalDashboardOverviewQuery($hospitalId));

        $hospitalName = 'Hospital Admin';
        $hospitalLocation = '';
        $hospitalProfileImage = '/uploads/hospital1.jpg';
        if ($hospitalId > 0) {
            /** @var HospitalSummaryDto|null $hospitalDto */
            $hospitalDto = $this->queries->ask(new GetHospitalByIdQuery($hospitalId));
            if ($hospitalDto !== null) {
                $hospitalName = $hospitalDto->name;
                $hospitalLocation = $hospitalDto->location;
                $hospitalProfileImage = MediaUrl::resolve($hospitalDto->profileImage, '/uploads/hospital1.jpg');
            }
        }

        JsonResponse::send([
            'status' => 'success',
            'hospital' => [
                'hospital_id' => $hospitalId,
                'name' => $hospitalName,
                'location' => $hospitalLocation,
                'profile_image' => $hospitalProfileImage,
            ],
            'totalDoctors' => $overview->totalDoctors,
            'totalAppointments' => $overview->totalAppointments,
            'totalEmergencies' => $overview->totalEmergencies,
            'doctors' => $overview->doctors,
            'emergencyRequests' => $overview->emergencyRequests,
        ]);
    }
}
