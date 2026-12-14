<?php

declare(strict_types=1);

namespace App\Directory\Application\Query;

use App\Directory\Application\DTO\DirectoryDtoMapper;
use App\Directory\Application\DTO\HospitalSummaryDto;
use App\Directory\Domain\Repository\HospitalRepositoryInterface;

final class SearchHospitalsHandler
{
    public function __construct(
        private readonly HospitalRepositoryInterface $hospitals
    ) {
    }

    /** @return list<HospitalSummaryDto> */
    public function __invoke(SearchHospitalsQuery $query): array
    {
        $result = [];
        foreach ($this->hospitals->search($query->search, $query->location, $query->specialty, $query->emergency) as $hospital) {
            $result[] = DirectoryDtoMapper::hospitalToSummary($hospital);
        }
        return $result;
    }
}
