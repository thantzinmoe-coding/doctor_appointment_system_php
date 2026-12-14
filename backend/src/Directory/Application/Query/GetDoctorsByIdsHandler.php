<?php

declare(strict_types=1);

namespace App\Directory\Application\Query;

use App\Directory\Application\DTO\DirectoryDtoMapper;
use App\Directory\Application\DTO\DoctorSummaryDto;
use App\Directory\Domain\Repository\DoctorRepositoryInterface;

final class GetDoctorsByIdsHandler
{
    public function __construct(
        private readonly DoctorRepositoryInterface $doctors
    ) {
    }

    /** @return list<DoctorSummaryDto> */
    public function __invoke(GetDoctorsByIdsQuery $query): array
    {
        if ($query->doctorIds === []) {
            return [];
        }

        $result = [];
        foreach ($this->doctors->findByIdsOrdered($query->doctorIds) as $doctor) {
            $result[] = DirectoryDtoMapper::doctorToSummary($doctor);
        }
        return $result;
    }
}
