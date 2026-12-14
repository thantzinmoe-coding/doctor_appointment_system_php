<?php

declare(strict_types=1);

namespace App\Directory\Application\Query;

use App\Directory\Application\DTO\DirectoryDtoMapper;
use App\Directory\Application\DTO\HospitalSummaryDto;
use App\Directory\Domain\Repository\HospitalRepositoryInterface;

final class GetHospitalsByIdsHandler
{
    public function __construct(
        private readonly HospitalRepositoryInterface $hospitals
    ) {
    }

    /** @return list<HospitalSummaryDto> */
    public function __invoke(GetHospitalsByIdsQuery $query): array
    {
        if ($query->hospitalIds === []) {
            return [];
        }

        $result = [];
        foreach ($this->hospitals->findByIdsOrdered($query->hospitalIds) as $hospital) {
            $result[] = DirectoryDtoMapper::hospitalToSummary($hospital);
        }
        return $result;
    }
}
