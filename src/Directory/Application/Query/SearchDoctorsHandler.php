<?php

declare(strict_types=1);

namespace App\Directory\Application\Query;

use App\Directory\Application\DTO\DirectoryDtoMapper;
use App\Directory\Application\DTO\DoctorSummaryDto;
use App\Directory\Domain\Repository\DoctorRepositoryInterface;

final class SearchDoctorsHandler
{
    public function __construct(
        private readonly DoctorRepositoryInterface $doctors
    ) {
    }

    /** @return list<DoctorSummaryDto> */
    public function __invoke(SearchDoctorsQuery $query): array
    {
        $trimmedSearch = trim($query->search);
        $source = $trimmedSearch !== ''
            ? $this->doctors->search($trimmedSearch)
            : $this->doctors->filter($query->jobType, $query->gender);

        $result = [];
        foreach ($source as $doctor) {
            if ($query->jobType !== 'All' && $query->jobType !== '' && strcasecmp($doctor->jobType(), $query->jobType) !== 0) {
                continue;
            }
            if ($query->gender !== 'All' && $query->gender !== '' && strcasecmp($doctor->gender(), $query->gender) !== 0) {
                continue;
            }
            $result[] = DirectoryDtoMapper::doctorToSummary($doctor);
        }
        return $result;
    }
}
