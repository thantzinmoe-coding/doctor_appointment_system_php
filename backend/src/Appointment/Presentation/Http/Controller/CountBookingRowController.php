<?php

declare(strict_types=1);

namespace App\Appointment\Presentation\Http\Controller;

use App\Appointment\Application\Query\CountAppointmentsQuery;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Infrastructure\Http\JsonRequest;
use App\Shared\Infrastructure\Http\JsonResponse;

final class CountBookingRowController
{
    public function __construct(
        private readonly QueryBusInterface $queries,
        private readonly JsonRequest $request
    ) {
    }

    public function __invoke(): void
    {
        $doctorId = $this->request->queryInt('doctor_id');
        $hospitalId = $this->request->queryInt('hospital_id');

        if ($doctorId <= 0 || $hospitalId <= 0) {
            JsonResponse::error('Missing doctor_id or hospital_id.', 400);
            return;
        }

        $total = (int) $this->queries->ask(new CountAppointmentsQuery($doctorId, $hospitalId));
        JsonResponse::send(['total' => $total]);
    }
}
