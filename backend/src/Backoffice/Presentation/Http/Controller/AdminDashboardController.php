<?php

declare(strict_types=1);

namespace App\Backoffice\Presentation\Http\Controller;

use App\Backoffice\Application\DTO\SystemDashboardOverviewDto;
use App\Backoffice\Application\Query\GetSystemDashboardOverviewQuery;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Application\Support\MediaUrl;
use App\Shared\Infrastructure\Http\JsonResponse;
use App\Shared\Infrastructure\Http\JwtAuthContext;

final class AdminDashboardController
{
    public function __construct(
        private readonly QueryBusInterface $queries,
        private readonly JwtAuthContext $auth
    ) {
    }

    public function __invoke(): void
    {
        $actor = $this->auth->requireRole('system');
        if ($actor === null) {
            return;
        }

        /** @var SystemDashboardOverviewDto $overview */
        $overview = $this->queries->ask(new GetSystemDashboardOverviewQuery());

        $hospitals = array_map(static function (array $h): array {
            $h['profile_image'] = MediaUrl::resolve($h['profile_image'] ?? null, '/uploads/hospital1.jpg');
            return $h;
        }, $overview->hospitals);

        $doctors = array_map(static function (array $d): array {
            $d['profile_image'] = MediaUrl::resolve($d['profile_image'] ?? null);
            return $d;
        }, $overview->doctors);

        JsonResponse::send([
            'status' => 'success',
            'totalHospitals' => $overview->totalHospitals,
            'totalDoctors' => $overview->totalDoctors,
            'totalEmergencyRequests' => $overview->totalEmergencyRequests,
            'hospitals' => $hospitals,
            'doctors' => $doctors,
            'emergencyRequests' => $overview->emergencyRequests,
        ]);
    }
}
