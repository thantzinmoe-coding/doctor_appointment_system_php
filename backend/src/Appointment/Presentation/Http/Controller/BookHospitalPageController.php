<?php

declare(strict_types=1);

namespace App\Appointment\Presentation\Http\Controller;

use App\Appointment\Application\Query\GetHospitalBookingPageDataQuery;
use App\Directory\Application\DTO\HospitalSummaryDto;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Application\Support\MediaUrl;
use App\Shared\Infrastructure\Http\JsonResponse;
use App\Shared\Infrastructure\Http\JwtAuthContext;

final class BookHospitalPageController
{
    public function __construct(
        private readonly QueryBusInterface $queries,
        private readonly JwtAuthContext $auth
    ) {
    }

    /** @param array<string, string> $params */
    public function __invoke(array $params = []): void
    {
        $actor = $this->auth->requireRole('user');
        if ($actor === null) {
            return;
        }

        $hospitalId = isset($params['id']) ? (int) $params['id'] : 0;
        if ($hospitalId <= 0) {
            JsonResponse::error('Invalid hospital ID.', 400);
            return;
        }

        $data = $this->queries->ask(new GetHospitalBookingPageDataQuery($hospitalId));
        /** @var HospitalSummaryDto|null $hospital */
        $hospital = $data['hospital'];
        if ($hospital === null) {
            JsonResponse::error('Hospital not found.', 404);
            return;
        }

        $uniqueIds = array_values(array_unique($data['doctorIds']));
        $names = $data['doctorNames'];
        $doctors = [];
        foreach ($names as $index => $name) {
            if (isset($uniqueIds[$index])) {
                $doctors[] = [
                    'doctor_id' => (int) $uniqueIds[$index],
                    'name' => (string) $name,
                ];
            }
        }

        JsonResponse::send([
            'status' => 'success',
            'hospital' => [
                'hospital_id' => $hospital->hospitalId,
                'name' => $hospital->name,
                'location' => $hospital->location,
                'specialty' => $hospital->specialty,
                'contact' => $hospital->contact,
                'rating' => $hospital->rating,
                'emergency_services' => $hospital->emergencyServices,
                'profile_image' => MediaUrl::resolve($hospital->profileImage, '/uploads/hospital1.jpg'),
            ],
            'doctors' => $doctors,
        ]);
    }
}
