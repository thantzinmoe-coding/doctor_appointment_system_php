<?php

declare(strict_types=1);

namespace App\Appointment\Presentation\Http\Controller;

use App\Appointment\Application\DTO\CompletedAppointmentItemDto;
use App\Appointment\Application\Query\ListDoctorHistoryQuery;
use App\Appointment\Presentation\Http\Support\AppointmentJsonMapper;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Infrastructure\Http\JsonResponse;
use App\Shared\Infrastructure\Http\JwtAuthContext;

final class FetchHistoryController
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

        /** @var list<CompletedAppointmentItemDto> $rows */
        $rows = $this->queries->ask(new ListDoctorHistoryQuery($actor['actorId']));

        JsonResponse::send([
            'status' => 'success',
            'history' => array_map([AppointmentJsonMapper::class, 'completed'], $rows),
        ]);
    }
}
