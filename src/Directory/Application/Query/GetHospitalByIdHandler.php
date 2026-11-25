<?php

declare(strict_types=1);

namespace App\Directory\Application\Query;

use App\Directory\Application\DTO\DirectoryDtoMapper;
use App\Directory\Application\DTO\HospitalSummaryDto;
use App\Directory\Domain\Repository\HospitalRepositoryInterface;

final class GetHospitalByIdHandler
{
    public function __construct(
        private readonly HospitalRepositoryInterface $hospitals
    ) {
    }

    public function __invoke(GetHospitalByIdQuery $query): ?HospitalSummaryDto
    {
        $hospital = $this->hospitals->findById($query->hospitalId);
        return $hospital !== null ? DirectoryDtoMapper::hospitalToSummary($hospital) : null;
    }
}
