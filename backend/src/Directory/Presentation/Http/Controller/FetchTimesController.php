<?php

declare(strict_types=1);

namespace App\Directory\Presentation\Http\Controller;

use App\Directory\Application\Query\GetAvailableTimesForDayQuery;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Infrastructure\Http\JsonRequest;
use App\Shared\Infrastructure\Http\JsonResponse;

final class FetchTimesController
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
        $day = strtoupper(trim($this->request->queryString('day')));

        if ($hospitalId <= 0 || $doctorId <= 0 || $day === '') {
            JsonResponse::send([]);
            return;
        }

        /** @var list<string> $times */
        $times = $this->queries->ask(new GetAvailableTimesForDayQuery($hospitalId, $doctorId, $day));
        JsonResponse::send(array_values($times));
    }
}
