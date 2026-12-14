<?php

declare(strict_types=1);

namespace App\Appointment\Presentation\Http\Controller;

use App\Appointment\Application\DTO\AppointmentItemDto;
use App\Appointment\Application\Query\ListPatientAppointmentsQuery;
use App\Appointment\Presentation\Http\Support\AppointmentJsonMapper;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Infrastructure\Http\JsonResponse;
use App\Shared\Infrastructure\Http\JwtAuthContext;

final class MyAppointmentsPageController
{
    public function __construct(
        private readonly QueryBusInterface $queries,
        private readonly JwtAuthContext $auth
    ) {
    }

    public function __invoke(): void
    {
        $actor = $this->auth->requireRole('user');
        if ($actor === null) {
            return;
        }

        /** @var list<AppointmentItemDto> $appointments */
        $appointments = $this->queries->ask(new ListPatientAppointmentsQuery($actor['email']));

        JsonResponse::send([
            'status' => 'success',
            'appointments' => array_map([AppointmentJsonMapper::class, 'item'], $appointments),
        ]);
    }
}
