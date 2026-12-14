<?php

declare(strict_types=1);

namespace App\Directory\Presentation\Http\Controller;

use App\Directory\Application\DTO\DoctorSummaryDto;
use App\Directory\Application\Query\FilterDoctorsQuery;
use App\Directory\Application\Query\ListDistinctJobTypesQuery;
use App\Directory\Application\Query\ListDoctorsPaginatedQuery;
use App\Directory\Application\Query\SearchDoctorsQuery;
use App\Directory\Presentation\Http\Support\DirectoryJsonMapper;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Infrastructure\Http\JsonRequest;
use App\Shared\Infrastructure\Http\JsonResponse;

final class GetDoctorsController
{
    public function __construct(
        private readonly QueryBusInterface $queries,
        private readonly JsonRequest $request
    ) {
    }

    public function __invoke(): void
    {
        $limit = max(1, min(100, $this->request->queryInt('limit', 20)));
        $offset = max(0, $this->request->queryInt('offset', 0));
        $search = trim($this->request->queryString('search', ''));
        $jobType = trim($this->request->queryString('job_type', 'All'));
        $gender = trim($this->request->queryString('gender', 'All'));

        $hasMore = false;
        if ($search !== '') {
            /** @var list<DoctorSummaryDto> $doctors */
            $doctors = $this->queries->ask(new SearchDoctorsQuery($search, $jobType, $gender));
        } elseif ($jobType !== 'All' || $gender !== 'All') {
            /** @var list<DoctorSummaryDto> $doctors */
            $doctors = $this->queries->ask(new FilterDoctorsQuery($jobType, $gender));
        } else {
            /** @var list<DoctorSummaryDto> $fetched */
            $fetched = $this->queries->ask(new ListDoctorsPaginatedQuery($limit + 1, $offset));
            $hasMore = count($fetched) > $limit;
            $doctors = $hasMore ? array_slice($fetched, 0, $limit) : $fetched;
        }

        /** @var list<string> $jobTypes */
        $jobTypes = $this->queries->ask(new ListDistinctJobTypesQuery());

        JsonResponse::send([
            'status' => 'success',
            'doctors' => array_map([DirectoryJsonMapper::class, 'doctor'], $doctors),
            'jobTypes' => array_values($jobTypes),
            'hasMore' => $hasMore,
        ]);
    }
}
