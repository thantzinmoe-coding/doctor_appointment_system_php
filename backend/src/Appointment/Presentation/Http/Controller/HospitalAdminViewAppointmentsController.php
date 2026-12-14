<?php

declare(strict_types=1);

namespace App\Appointment\Presentation\Http\Controller;

use App\Appointment\Application\DTO\AppointmentItemDto;
use App\Appointment\Application\Query\ListDoctorAppointmentsForHospitalAdminQuery;
use App\Appointment\Presentation\Http\Support\AppointmentJsonMapper;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Infrastructure\Http\JsonResponse;
use App\Shared\Infrastructure\Http\JwtAuthContext;

final class HospitalAdminViewAppointmentsController
{
    public function __construct(
        private readonly QueryBusInterface $queries,
        private readonly JwtAuthContext $auth
    ) {
    }

    /** @param array<string, string> $params */
    public function __invoke(array $params = []): void
    {
        $actor = $this->auth->requireRole('hospital');
        if ($actor === null) {
            return;
        }

        $doctorId = isset($params['id']) ? (int) $params['id'] : 0;
        if ($doctorId <= 0) {
            JsonResponse::error('Doctor ID is required.', 400);
            return;
        }

        $hospitalId = $actor['hospitalId'];

        /** @var list<AppointmentItemDto> $appointments */
        $appointments = $this->queries->ask(new ListDoctorAppointmentsForHospitalAdminQuery($doctorId));
        if ($hospitalId !== null && $hospitalId > 0) {
            $appointments = array_values(array_filter(
                $appointments,
                static fn (AppointmentItemDto $a): bool => $a->hospitalId === $hospitalId
            ));
        }

        JsonResponse::send([
            'status' => 'success',
            'appointments' => array_map([AppointmentJsonMapper::class, 'item'], $appointments),
        ]);
    }
}
