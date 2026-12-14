<?php

declare(strict_types=1);

namespace App\Appointment\Presentation\Http\Controller;

use App\Appointment\Application\DTO\AppointmentItemDto;
use App\Appointment\Application\Query\ListHospitalDoctorAppointmentsQuery;
use App\Appointment\Presentation\Http\Support\AppointmentJsonMapper;
use App\Directory\Application\DTO\HospitalSummaryDto;
use App\Directory\Application\Query\GetHospitalByIdQuery;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Infrastructure\Http\JsonRequest;
use App\Shared\Infrastructure\Http\JsonResponse;
use App\Shared\Infrastructure\Http\JwtAuthContext;

final class FetchAppointmentsController
{
    public function __construct(
        private readonly QueryBusInterface $queries,
        private readonly JwtAuthContext $auth,
        private readonly JsonRequest $request
    ) {
    }

    public function __invoke(): void
    {
        $actor = $this->auth->requireRole('doctor');
        if ($actor === null) {
            return;
        }

        $hospitalId = $this->request->queryInt('hospital_id');
        if ($hospitalId <= 0) {
            JsonResponse::error('hospital_id is required.', 400);
            return;
        }

        /** @var HospitalSummaryDto|null $hospitalDto */
        $hospitalDto = $this->queries->ask(new GetHospitalByIdQuery($hospitalId));
        $hospitalName = $hospitalDto?->name ?? '';

        /** @var list<AppointmentItemDto> $appointments */
        $appointments = $this->queries->ask(new ListHospitalDoctorAppointmentsQuery($hospitalId, $actor['actorId']));

        $payload = array_map(static function (AppointmentItemDto $a) use ($hospitalName): array {
            $mapped = AppointmentJsonMapper::item($a);
            if ($mapped['hospital_name'] === '' && $hospitalName !== '') {
                $mapped['hospital_name'] = $hospitalName;
            }
            return $mapped;
        }, $appointments);

        JsonResponse::send([
            'status' => 'success',
            'appointments' => $payload,
        ]);
    }
}
