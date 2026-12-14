<?php

declare(strict_types=1);

namespace App\Directory\Presentation\Http\Controller;

use App\Directory\Application\Query\GetAvailableTimesForDateQuery;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Infrastructure\Http\JsonRequest;
use App\Shared\Infrastructure\Http\JsonResponse;

final class FetchAvailableTimesController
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
        $date = trim($this->request->queryString('date')) ?: $this->request->trimmed('date');

        if ($hospitalId <= 0 || $doctorId <= 0 || $date === '') {
            JsonResponse::error('hospital_id, doctor_id, and date are required.', 400);
            return;
        }

        /** @var list<mixed> $times */
        $times = $this->queries->ask(new GetAvailableTimesForDateQuery($hospitalId, $doctorId, $date));
        JsonResponse::send($times);
    }
}
