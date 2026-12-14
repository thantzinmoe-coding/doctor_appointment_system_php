<?php

declare(strict_types=1);

namespace App\Directory\Application\Query;

use App\Directory\Domain\Repository\HospitalRepositoryInterface;

final class IsEmergencyHospitalHandler
{
    public function __construct(
        private readonly HospitalRepositoryInterface $hospitals
    ) {
    }

    public function __invoke(IsEmergencyHospitalQuery $query): bool
    {
        return $this->hospitals->isEmergencyHospital($query->hospitalId);
    }
}
