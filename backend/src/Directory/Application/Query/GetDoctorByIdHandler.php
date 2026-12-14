<?php

declare(strict_types=1);

namespace App\Directory\Application\Query;

use App\Directory\Application\DTO\DirectoryDtoMapper;
use App\Directory\Application\DTO\DoctorSummaryDto;
use App\Directory\Domain\Repository\DoctorRepositoryInterface;

final class GetDoctorByIdHandler
{
    public function __construct(
        private readonly DoctorRepositoryInterface $doctors
    ) {
    }

    public function __invoke(GetDoctorByIdQuery $query): ?DoctorSummaryDto
    {
        $doctor = $this->doctors->findById($query->doctorId);
        return $doctor !== null ? DirectoryDtoMapper::doctorToSummary($doctor) : null;
    }
}
