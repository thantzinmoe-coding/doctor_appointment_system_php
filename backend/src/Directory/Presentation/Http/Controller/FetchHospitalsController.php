<?php

declare(strict_types=1);

namespace App\Directory\Presentation\Http\Controller;

use App\Directory\Application\DTO\HospitalSummaryDto;
use App\Directory\Application\Query\SearchHospitalsQuery;
use App\Directory\Presentation\Http\Support\DirectoryJsonMapper;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Infrastructure\Http\JsonRequest;
use App\Shared\Infrastructure\Http\JsonResponse;

final class FetchHospitalsController
{
    public function __construct(
        private readonly QueryBusInterface $queries,
        private readonly JsonRequest $request
    ) {
    }

    public function __invoke(): void
    {
        $search = $this->request->queryString('search');
        $location = $this->request->queryString('location');
        $specialty = $this->request->queryString('specialty');
        $emgRaw = strtolower(trim($this->request->queryString('emergency')));
        $emergency = ($emgRaw === 'true' || $emgRaw === '1') ? 1 : -1;

        /** @var list<HospitalSummaryDto> $list */
        $list = $this->queries->ask(new SearchHospitalsQuery($search, $location, $specialty, $emergency));

        JsonResponse::send([
            'status' => 'success',
            'hospitals' => array_map([DirectoryJsonMapper::class, 'hospital'], $list),
        ]);
    }
}
