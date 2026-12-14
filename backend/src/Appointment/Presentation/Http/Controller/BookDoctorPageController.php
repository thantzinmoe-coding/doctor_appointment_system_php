<?php

declare(strict_types=1);

namespace App\Appointment\Presentation\Http\Controller;

use App\Appointment\Application\Query\GetDoctorBookingPageDataQuery;
use App\Directory\Application\DTO\DoctorSummaryDto;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Application\Support\MediaUrl;
use App\Shared\Infrastructure\Http\JsonResponse;
use App\Shared\Infrastructure\Http\JwtAuthContext;

final class BookDoctorPageController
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

        $doctorId = isset($params['id']) ? (int) $params['id'] : 0;
        if ($doctorId <= 0) {
            JsonResponse::error('Invalid doctor ID.', 400);
            return;
        }

        $data = $this->queries->ask(new GetDoctorBookingPageDataQuery($doctorId));
        /** @var DoctorSummaryDto|null $doctor */
        $doctor = $data['doctor'];
        if ($doctor === null) {
            JsonResponse::error('Doctor not found.', 404);
            return;
        }

        $uniqueIds = array_values(array_unique($data['hospitalIds']));
        $names = $data['hospitalNames'];
        $hospitals = [];
        foreach ($names as $index => $name) {
            if (isset($uniqueIds[$index])) {
                $hospitals[] = [
                    'hospital_id' => (int) $uniqueIds[$index],
                    'name' => (string) $name,
                ];
            }
        }

        JsonResponse::send([
            'status' => 'success',
            'doctor' => [
                'doctor_id' => $doctor->doctorId,
                'name' => $doctor->name,
                'job_type' => $doctor->jobType,
                'credential' => $doctor->credential,
                'gender' => $doctor->gender,
                'consultation_fee' => $doctor->consultationFee,
                'profile' => $doctor->profile,
                'experience' => $doctor->experience,
                'profile_image' => MediaUrl::resolve($doctor->profileImage),
            ],
            'hospitals' => $hospitals,
        ]);
    }
}
