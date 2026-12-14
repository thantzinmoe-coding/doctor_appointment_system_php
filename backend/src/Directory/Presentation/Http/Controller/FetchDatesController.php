<?php

declare(strict_types=1);

namespace App\Directory\Presentation\Http\Controller;

use App\Directory\Application\Query\GetAvailableDaysForDoctorHospitalQuery;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Infrastructure\Http\JsonRequest;
use App\Shared\Infrastructure\Http\JsonResponse;

final class FetchDatesController
{
    public function __construct(
        private readonly QueryBusInterface $queries,
        private readonly JsonRequest $request
    ) {
    }

    public function __invoke(): void
    {
        $hospitalId = $this->request->queryInt('hospital_id');
        $doctorId = $this->request->queryInt('doctor_id');

        /** @var list<string> $dates */
        $dates = $this->queries->ask(new GetAvailableDaysForDoctorHospitalQuery($doctorId, $hospitalId));
        JsonResponse::send(array_values($dates));
    }
}
