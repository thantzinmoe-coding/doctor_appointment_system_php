<?php

declare(strict_types=1);

namespace App\Directory\Application\Query;

use App\Directory\Domain\Repository\HospitalRepositoryInterface;

final class GetAllHospitalsCountHandler
{
    public function __construct(
        private readonly HospitalRepositoryInterface $hospitals
    ) {
    }

    public function __invoke(GetAllHospitalsCountQuery $query): int
    {
        return $this->hospitals->countAll();
    }
}
