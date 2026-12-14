<?php

declare(strict_types=1);

namespace App\Directory\Presentation\Http\Controller;

use App\Directory\Application\Query\GetUpcomingAvailableDatesQuery;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Infrastructure\Http\JsonRequest;
use App\Shared\Infrastructure\Http\JsonResponse;

final class FetchAvailableDatesController
{
    public function __construct(
        private readonly QueryBusInterface $queries,
        private readonly JsonRequest $request
    ) {
    }

    public function __invoke(): void
    {
        $hospitalId = $this->request->queryInt('hospital_id') ?: $this->request->int('hospital_id');
        $doctorId = $this->request->queryInt('doctor_id') ?: $this->request->int('doctor_id');

        if ($hospitalId <= 0 || $doctorId <= 0) {
            JsonResponse::error('hospital_id and doctor_id are required.', 400);
            return;
        }

        /** @var list<mixed> $dates */
        $dates = $this->queries->ask(new GetUpcomingAvailableDatesQuery($hospitalId, $doctorId));
        JsonResponse::send($dates);
    }
}
