<?php

declare(strict_types=1);

namespace App\Appointment\Presentation\Http\Controller;

use App\Appointment\Application\Query\GetIssuedTokensQuery;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Infrastructure\Http\JsonRequest;
use App\Shared\Infrastructure\Http\JsonResponse;

final class GetTokenNumberController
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

        /** @var list<int> $tokens */
        $tokens = $this->queries->ask(new GetIssuedTokensQuery($doctorId, $hospitalId));
        JsonResponse::send(array_values($tokens));
    }
}
