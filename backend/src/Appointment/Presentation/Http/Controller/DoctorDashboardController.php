<?php

declare(strict_types=1);

namespace App\Appointment\Presentation\Http\Controller;

use App\Appointment\Application\DTO\AppointmentItemDto;
use App\Appointment\Application\Query\GetDoctorDashboardDataQuery;
use App\Appointment\Presentation\Http\Support\AppointmentJsonMapper;
use App\Directory\Application\DTO\DoctorSummaryDto;
use App\Directory\Application\Query\GetDoctorByIdQuery;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Application\Support\MediaUrl;
use App\Shared\Infrastructure\Http\JsonResponse;
use App\Shared\Infrastructure\Http\JwtAuthContext;

final class DoctorDashboardController
{
    public function __construct(
        private readonly QueryBusInterface $queries,
        private readonly JwtAuthContext $auth
    ) {
    }

    public function __invoke(): void
    {
        $actor = $this->auth->requireRole('doctor');
        if ($actor === null) {
            return;
        }

        $doctorId = $actor['actorId'];
        /** @var array{hospitals:list<array{hospital_id:int, name:string}>, appointments:list<AppointmentItemDto>} $data */
        $data = $this->queries->ask(new GetDoctorDashboardDataQuery($doctorId));

        /** @var DoctorSummaryDto|null $doctorDto */
        $doctorDto = $this->queries->ask(new GetDoctorByIdQuery($doctorId));

        $hospitalsById = [];
        foreach ($data['hospitals'] ?? [] as $row) {
            $hid = (int) ($row['hospital_id'] ?? 0);
            if ($hid > 0 && !isset($hospitalsById[$hid])) {
                $hospitalsById[$hid] = [
                    'hospital_id' => $hid,
                    'name' => (string) ($row['name'] ?? ''),
                ];
            }
        }

        $appointments = array_map(static function (AppointmentItemDto $a) use ($hospitalsById): array {
            $mapped = AppointmentJsonMapper::item($a);
            if ($mapped['hospital_name'] === '' && isset($hospitalsById[$a->hospitalId])) {
                $mapped['hospital_name'] = $hospitalsById[$a->hospitalId]['name'];
            }
            return $mapped;
        }, $data['appointments'] ?? []);

        JsonResponse::send([
            'status' => 'success',
            'doctor' => [
                'doctor_id' => $doctorId,
                'name' => $doctorDto?->name ?? 'DAS Doctor',
                'job_type' => $doctorDto?->jobType ?? 'Specialist',
                'email' => $doctorDto?->email ?? $actor['email'],
                'profile_image' => MediaUrl::resolve($doctorDto?->profileImage),
            ],
            'hospitals' => array_values($hospitalsById),
            'appointments' => $appointments,
        ]);
    }
}
