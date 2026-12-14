<?php

declare(strict_types=1);

namespace App\Directory\Application\Query;

use App\Directory\Application\DTO\DirectoryDtoMapper;
use App\Directory\Application\DTO\DoctorSummaryDto;
use App\Directory\Domain\Repository\DoctorRepositoryInterface;

final class FilterDoctorsHandler
{
    public function __construct(
        private readonly DoctorRepositoryInterface $doctors
    ) {
    }

    /** @return list<DoctorSummaryDto> */
    public function __invoke(FilterDoctorsQuery $query): array
    {
        $result = [];
        foreach ($this->doctors->filter($query->jobType, $query->gender) as $doctor) {
            $result[] = DirectoryDtoMapper::doctorToSummary($doctor);
        }
        return $result;
    }
}
